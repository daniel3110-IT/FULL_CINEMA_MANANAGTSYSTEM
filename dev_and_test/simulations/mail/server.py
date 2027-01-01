#!/usr/bin/env python3
"""Mail-Simulator (Rev. 24): Mini-Mailpit — SMTP-Eingang + HTTP-Web-API.

Zwei Dienste in einem Container (nur Python-Stdlib):
  * SMTP-Server auf :2525 (EHLO/AUTH LOGIN werden akzeptiert, nicht geprüft;
    DATA wird erfasst),
  * HTTP-API/Web-Ansicht auf :8084:
      POST /api/send          {"an","von","betreff","text"[,"anlagen":[{name,b64}],
                              "anlage_b64","anlage_name"]}
      GET  /api/mails         Liste (Metadata)
      GET  /api/mails/<id>    komplette Mail
      DELETE /api/mails       Postfach leeren
      GET  /                  einfache HTML-Ansicht der Mails

Ephememer Betrieb: Das Postfach existiert nur solange der Container läuft
(--rm löscht alles beim Stop). Alle Adressen/Daten sind FIKTIV.
"""

from __future__ import annotations

import json
import os
import re
import secrets
import socketserver
import threading
import time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

HTTP_PORT = int(os.environ.get("SIM_MAIL_HTTP", "8084"))
SMTP_PORT = int(os.environ.get("SIM_MAIL_SMTP", "2525"))

# --------------------------------------------------------------------------- Postfach
mails: list[dict] = []
_lock = threading.Lock()


def mail_erfassen(mail_obj: dict) -> str:
    mail_id = secrets.token_hex(8)
    mail_obj["id"] = mail_id
    mail_obj["zeit"] = time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime())
    with _lock:
        mails.append(mail_obj)
    return mail_id


# --------------------------------------------------------------------------- SMTP
class SmtpHandler(socketserver.StreamRequestHandler):
    """Minimaler SMTP-Server: nimmt Nachrichten annahmsicher an (kein Auth-Zwang)."""

    def handle(self):
        def zeile(text: str):
            self.wfile.write((text + "\r\n").encode("utf-8"))

        zeile("220 cinehaus-sim-mail ESMTP Simulator (fiktiv)")
        absender = ""
        empfaenger: list[str] = []
        daten_modus = False
        body: list[bytes] = []
        for roh in self.rfile:
            if daten_modus:
                if roh in (b".\r\n", b".\n"):
                    raw = b"".join(body).decode("utf-8", "replace")
                    kopf, _, rest = raw.partition("\r\n\r\n")
                    betreff = "(ohne Betreff)"
                    for z in kopf.splitlines():
                        if z.lower().startswith("subject:"):
                            betreff = z.split(":", 1)[1].strip()
                            break
                    mail_erfassen({
                        "von": absender, "an": empfaenger, "betreff": betreff,
                        "text": rest.strip(), "quelle": "smtp",
                    })
                    body = []
                    daten_modus = False
                    zeile("250 OK: Nachricht entgegengenommen (simuliert)")
                else:
                    body.append(roh)
                continue
            teiler = roh.decode("utf-8", "replace").strip()
            gross = teiler.upper()
            if gross.startswith("EHLO") or gross.startswith("HELO"):
                zeile("250-cinehaus-sim-mail")
                zeile("250 SIZE 10485760")
            elif gross.startswith("MAIL FROM"):
                absender = re.sub(r"(?i)^MAIL FROM:\s*<?|>?$", "", teiler)
                zeile("250 OK")
            elif gross.startswith("RCPT TO"):
                empfaenger.append(re.sub(r"(?i)^RCPT TO:\s*<?|>?$", "", teiler))
                zeile("250 OK")
            elif gross == "DATA":
                daten_modus = True
                body = []
                zeile("354 Ende mit <CR><LF>.<CR><LF>")
            elif gross == "RSET":
                absender, empfaenger = "", []
                zeile("250 OK")
            elif gross == "QUIT":
                zeile("221 bye")
                break
            elif gross.startswith("AUTH"):
                zeile("235 OK (Simulation: Authentifizierung nicht geprüft)")
            else:
                zeile("250 OK")


class SmtpServer(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True

# --------------------------------------------------------------------------- HTTP
class MailHttpHandler(BaseHTTPRequestHandler):
    SERVER_SIGNATUR = "cinehaus-sim-mail"

    def _json(self, code: int, daten):
        inhalt = json.dumps(daten, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Content-Length", str(len(inhalt)))
        self.end_headers()
        self.wfile.write(inhalt)

    def log_message(self, fmt, *args):
        pass  # still

    def do_GET(self):  # noqa: N802
        pfad = self.path.split("?", 1)[0]
        with _lock:
            snapshot = [dict(m) for m in mails]
        if pfad in ("/health", "/api/health"):  # Rev. 123: /health alias (F-167)
            self._json(200, {"status": "ok", "dienst": "mail"})
        elif pfad == "/api/outbox":  # Rev. 123 (F-173): full outbox JSON for assertions
            self._json(200, {"count": len(snapshot), "mails": snapshot})
        elif pfad == "/api/mails":
            meta = [{k: m.get(k) for k in ("id", "zeit", "von", "an", "betreff")} for m in snapshot]
            self._json(200, {"mails": meta})
        elif pfad.startswith("/api/mails/"):
            mid = pfad.rsplit("/", 1)[-1]
            treffer = [m for m in snapshot if m["id"] == mid]
            if treffer:
                self._json(200, treffer[0])
            else:
                self._json(404, {"fehler": "Mail nicht gefunden", "code": 404})
        elif pfad == "/":
            teile = ["<html><head><meta charset='utf-8'><title>CINEHAUS Mail-Simulator</title></head><body>",
                     "<h1>Postfach (simuliert)</h1><ul>"]
            for m in reversed(snapshot[-50:]):
                an = m.get("an", [])
                an_text = ", ".join(an) if isinstance(an, list) else str(an)
                teile.append(f"<li><b>{m.get('zeit','')}</b> · {m.get('von','?')} → {an_text} · "
                             f"{m.get('betreff','')}</li>")
            teile.append("</ul></body></html>")
            inhalt = "".join(teile).encode("utf-8")
            self.send_response(200)
            self.send_header("Content-Type", "text/html; charset=utf-8")
            self.send_header("Content-Length", str(len(inhalt)))
            self.end_headers()
            self.wfile.write(inhalt)
        else:
            self._json(404, {"fehler": "Unbekannter Pfad", "code": 404})

    def do_POST(self):  # noqa: N802
        if self.path.split("?", 1)[0] != "/api/send":
            self._json(404, {"fehler": "Unbekannter Pfad", "code": 404})
            return
        laenge = int(self.headers.get("Content-Length", "0"))
        try:
            nutzung = json.loads((self.rfile.read(laenge) or b"{}").decode("utf-8"))
        except json.JSONDecodeError:
            self._json(400, {"fehler": "Ungültiges JSON", "code": 400})
            return
        an = nutzung.get("an", [])
        mail_id = mail_erfassen({
            "von": str(nutzung.get("von", "noreply@cinehaus.example")),
            "an": [an] if isinstance(an, str) else list(an),
            "betreff": str(nutzung.get("betreff", "(ohne Betreff)")),
            "text": str(nutzung.get("text", "")),
            "anlage_b64": str(nutzung.get("anlage_b64", "")) or None,
            "anlage_name": str(nutzung.get("anlage_name", "")) or None,
            # Rev. 52 (B-10): Liste ALLER Anhaenge (vorher ging nur einer verloren).
            "anlagen": [
                {"name": str(a.get("name", "anhang.pdf")), "b64": str(a.get("b64", ""))}
                for a in (nutzung.get("anlagen") or [])
                if isinstance(a, dict)
            ],
            "quelle": "http-api",
        })
        self._json(200, {"status": "angenommen", "id": mail_id})

    def do_DELETE(self):  # noqa: N802
        if self.path.split("?", 1)[0] != "/api/mails":
            self._json(404, {"fehler": "Unbekannter Pfad", "code": 404})
            return
        with _lock:
            mails.clear()
        self._json(200, {"status": "Postfach geleert"})

    def do_OPTIONS(self):  # noqa: N802
        self.send_response(204)
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, DELETE, OPTIONS")
        self.send_header("Access-Control-Allow-Headers", "Content-Type")
        self.end_headers()


def main():
    smtp = SmtpServer(("0.0.0.0", SMTP_PORT), SmtpHandler)
    threading.Thread(target=smtp.serve_forever, daemon=True).start()
    print(f"[{MailHttpHandler.SERVER_SIGNATUR}] SMTP :{SMTP_PORT}, HTTP :{HTTP_PORT}", flush=True)
    ThreadingHTTPServer(("0.0.0.0", HTTP_PORT), MailHttpHandler).serve_forever()


if __name__ == "__main__":
    main()