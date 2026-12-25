#!/usr/bin/env python3
"""
Rev. 69 live E2E — POS, PDF, Booking parity, Accounting.

Runs against the Dev stack (default http://localhost:8081) using only the Python
standard library (no php/docker CLI required on the workstation).

Covers:
  A. POS: admin login -> seatmap -> api=preis with snacks -> Barzahlung (tendered)
     -> receipt page -> PDF inline/download -> Belege line items -> Tagesabschluss.
  B. Website guest booking (no login): seats + tariff + snack -> success -> admin
     accounting shows the "Web (Gast)" entry + membership analytics render.
  C. Website member booking: login -> seats + snack -> success -> member "Belege"
     tab -> own PDF via receipt_preview (and anon gets 403).
  D. Security probes: pos_bon_pdf.php and receipt_preview.php reject anonymous.

Usage:
  python3 dev_and_test/tests/e2e_rev69_live.py [base_url]

Exit code 0 when every check passed, 1 otherwise. The report is printed and can
be redirected to a file.
"""

from __future__ import annotations

import http.cookiejar
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8081/").rstrip("/") + "/"
REPORT: list[str] = []
FAILED = 0

ADMIN_EMAIL, ADMIN_PASS = "admin@cinehaus.local", "Admin#2026!"
MEMBER_ACCOUNTS = [
    ("mitglied@example.org", "Kunde#2026x"),
    ("mitglied.monat@example.org", "Kunde#2026x"),
    ("mitglied01@example.org", "Kunde#2026x"),
]
SNACK_IDS = [("26", "1"), ("1", "1")]   # Popcorn salzig klein + Cola 0,25 l


def log(ok: bool, name: str, detail: str = "") -> bool:
    global FAILED
    if not ok:
        FAILED += 1
    REPORT.append("[%s] %s%s" % ("PASS" if ok else "FAIL", name, (" — " + detail) if detail else ""))
    return ok


class Session:
    def __init__(self) -> None:
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))

    def req(self, method: str, path: str, data=None) -> dict:
        url = BASE + path
        body = None
        headers = {}
        if data is not None:
            body = urllib.parse.urlencode(data).encode()
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        rq = urllib.request.Request(url, data=body, headers=headers, method=method)
        try:
            resp = self.opener.open(rq, timeout=30)
            raw = resp.read()
            return {"status": resp.status, "url": resp.geturl(), "headers": dict(resp.headers), "body": raw}
        except urllib.error.HTTPError as exc:
            return {"status": exc.code, "url": exc.geturl(), "headers": dict(exc.headers), "body": exc.read()}

    def get(self, path: str) -> dict:
        return self.req("GET", path)

    def post(self, path: str, data) -> dict:
        return self.req("POST", path, data)


def text(resp: dict) -> str:
    return resp["body"].decode("utf-8", "replace")


def csrf(resp: dict) -> str | None:
    m = re.search(r'name="csrf_token"\s+value="([a-f0-9]{32,})"', text(resp))
    return m.group(1) if m else None


def jget(resp: dict):
    try:
        return json.loads(text(resp))
    except Exception:
        return None


def login(sess: Session, email: str, password: str, rolle: str) -> tuple[bool, str]:
    r = sess.get("index.php?seite=login&rolle=" + rolle)
    tok = csrf(r)
    if not tok:
        return False, "no csrf token on login page (status=%s)" % r["status"]
    r = sess.post("index.php?seite=login", [
        ("csrf_token", tok), ("rolle", rolle), ("email", email), ("passwort", password),
    ])
    body = text(r)
    ok = r["status"] == 200 and ("seite=logout" in body or "Abmelden" in body)
    return ok, "status=%s url=%s" % (r["status"], r["url"])


def pick_screening_via_pos(s: Session, need_free: int = 3) -> tuple[int | None, list[str]]:
    """Iterate showtimes and seatmap (POS API) until a screening has enough free seats."""
    js = jget(s.get("index.php?seite=admin_pos&api=showtimes&datum=alle"))
    if not js or not js.get("ok"):
        return None, []
    candidates = []
    for film in js.get("filme", []):
        for v in film.get("vorstellungen", []):
            if int(v.get("gesamt", 0)) - int(v.get("belegt", 0)) >= need_free:
                candidates.append(int(v["id"]))
    for sid in candidates[:25]:
        sm = jget(s.get("index.php?seite=admin_pos&api=seatmap&screening=%d" % sid))
        if not sm or not sm.get("ok"):
            continue
        free = [x["key"] for x in sm.get("sitze", []) if x.get("status") == "frei"]
        if len(free) >= need_free:
            return sid, free
    return None, []


def run_pos_flow() -> int | None:
    """Suite A — POS sale with snacks + Barzahlung + PDF + Belege + Tagesabschluss."""
    s = Session()
    ok, d = login(s, ADMIN_EMAIL, ADMIN_PASS, "mitarbeiter")
    log(ok, "POS: admin login", d)

    r = s.get("index.php?seite=admin_pos")
    log(r["status"] == 200 and b"ch-pos-shell" in r["body"], "POS: workspace loads", "status=%s" % r["status"])
    if r["status"] != 200:
        return None

    sid, free = pick_screening_via_pos(s)
    if not log(sid is not None, "POS: screening with free seats found", "screening=%s free=%s" % (sid, free[:4])):
        return None
    seats = free[:2]

    # api=preis with snacks (server-side pricing)
    data = [("screening", str(sid))]
    for k in seats:
        data += [("sitze[]", k), ("tarife[%s]" % k, "erwachsen")]
    data += [("snacks[%s]" % i, q) for i, q in SNACK_IDS]
    pj = jget(s.post("index.php?seite=admin_pos&api=preis", data))
    ok = bool(pj and pj.get("ok") and len(pj.get("snackLines", [])) == 2
              and abs(float(pj.get("snackSumme", 0)) - 5.10) < 0.001
              and abs(float(pj.get("summe", 0)) - (float(pj.get("ticketSumme", 0)) + float(pj.get("snackSumme", 0)))) < 0.001)
    log(ok, "POS: api=preis computes tickets+snacks",
        "summe=%s ticket=%s snack=%s" % (pj.get("summe"), pj.get("ticketSumme"), pj.get("snackSumme")) if pj else "no json")
    if not pj or not pj.get("ok"):
        return None
    summe = float(pj["summe"])

    # Barzahlung: tendered = total + 10 EUR
    tok = csrf(r)
    pay = [("csrf_token", tok), ("aktion", "bezahlen"), ("screening", str(sid)),
           ("zahlungsart", "bar"), ("gegeben", "%.2f" % (summe + 10.0))]
    for k in seats:
        pay += [("sitze[]", k), ("tarife[%s]" % k, "erwachsen")]
    pay += [("snacks[%s]" % i, q) for i, q in SNACK_IDS]
    r = s.post("index.php?seite=admin_pos", pay)
    m = re.search(r"zahlung=(\d+)", r["url"])
    zid = int(m.group(1)) if m else None
    log(zid is not None and "Kassenbon" in text(r), "POS: Barzahlung completes (redirect to Bon)",
        "status=%s url=%s" % (r["status"], r["url"]))
    if zid is None:
        return None

    bon = text(r)
    log("change_returned" in bon or "Rückgeld" in bon, "POS: receipt shows tendered/change",
        "gegeben=%.2f" % (summe + 10.0))

    # PDF inline + download
    pdf = s.get("pos_bon_pdf.php?zahlung=%d" % zid)
    ct = pdf["headers"].get("Content-Type", "")
    log(pdf["status"] == 200 and pdf["body"][:5] == b"%PDF-" and "application/pdf" in ct,
        "PDF: inline preview served", "status=%s ct=%s bytes=%d" % (pdf["status"], ct, len(pdf["body"])))
    pdf_dl = s.get("pos_bon_pdf.php?zahlung=%d&dl=1" % zid)
    disp = pdf_dl["headers"].get("Content-Disposition", "")
    log(pdf_dl["status"] == 200 and disp.startswith("attachment") and "Kassensystem_Bon-CINEHAUS" in disp,
        "PDF: download disposition", disp[:90])

    # Belege modal on the POS page contains the transaction + PDF link + snack lines
    r2 = s.get("index.php?seite=admin_pos")
    body = text(r2)
    log(("pos_bon_pdf.php?zahlung=%d" % zid) in body and ("zahlung=%d" % zid) in body,
        "Belege: transaction + PDF link rendered")
    log("Popcorn" in body, "Belege: snack line items rendered")

    # Tagesabschluss (Z-Report) via POS header action
    tok2 = csrf(r2)
    r3 = s.post("index.php?seite=admin_pos", [
        ("csrf_token", tok2), ("aktion", "tagesabschluss"), ("ist_bestand", ""), ("notiz", "E2E Rev69"),
    ])
    log("Tagesabschluss gespeichert" in text(r3), "POS: Tagesabschluss saved / register closed")
    return zid


def fetch_candidate_screenings() -> list[int]:
    s = Session()
    ok, _ = login(s, ADMIN_EMAIL, ADMIN_PASS, "mitarbeiter")
    if not ok:
        return []
    js = jget(s.get("index.php?seite=admin_pos&api=showtimes&datum=alle")) or {}
    out: list[int] = []
    for film in js.get("filme", []):
        for v in film.get("vorstellungen", []):
            if int(v.get("gesamt", 0)) - int(v.get("belegt", 0)) >= 1:
                out.append(int(v["id"]))
    return out


def run_web_booking(guest: bool, candidates: list[int]) -> tuple[bool, str]:
    """Suite B/C — website seat booking as guest (no login) or logged-in member."""
    label = "Guest" if guest else "Member"
    s = Session()
    mail = ""
    if guest:
        mail = "e2e.gast.rev69@example.org"
    else:
        logged = False
        for email, pwd in MEMBER_ACCOUNTS:
            ok, d = login(s, email, pwd, "kunde")
            if ok:
                logged = True
                log(True, "Member: login", email)
                break
        if not logged:
            log(False, "Member: login", "no member account could log in")
            return False, mail

    sid, seat = None, None
    page = ""
    resp = None
    for cand in candidates[:25]:
        r = s.get("index.php?seite=seats&screening=%d" % cand)
        if r["status"] != 200:
            continue
        free = re.findall(r'class="sitz"[^>]*data-sitz="([0-9]+-[0-9]+)"', text(r))
        if free:
            sid, seat, page, resp = cand, free[0], text(r), r
            break
    if not log(sid is not None, "%s: seat page with free seat" % label, "screening=%s" % sid):
        return False, mail

    tok = csrf(resp)
    if guest:
        log("buchen als Gast" in page, "Guest: guest notice shown on seat page")
        name = "E2E Gast Rev69"
        tarif = "kind"
    else:
        m = re.search(r'id="b-name"[^>]*value="([^"]*)"', page)
        name = (m.group(1).strip() if m else "") or "Mitglied E2E"
        m = re.search(r'id="b-mail"[^>]*value="([^"]*)"', page)
        mail = (m.group(1).strip() if m else "") or mail
        tarif = "erwachsen"

    post = [
        ("csrf_token", tok), ("screening", str(sid)), ("seats", seat),
        ("name", name), ("mail", mail),
        ("tarife[%s]" % seat, tarif), ("snack[26]", "1"),
    ]
    r = s.post("index.php?seite=seats&screening=%d" % sid, post)
    body = text(r)
    ok = (r["status"] == 200 and "ok=1" in r["url"] and "Reservierung gespeichert" in body)
    snippet = ""
    m = re.search(r"Reservierung gespeichert[^<]{0,120}", body)
    if m:
        snippet = re.sub(r"\s+", " ", m.group(0))[:150]
    log(ok, "%s: booking completes (seats + tariff + snack)" % label,
        "url=%s %s" % (r["url"][-60:], snippet))

    if not guest and ok:
        rb = s.get("index.php?seite=member&tab=receipts")
        btxt = text(rb)
        log(rb["status"] == 200 and "Meine Belege" in btxt, "Member: Belege tab renders")
        ids = re.findall(r"receipt_preview\.php\?id=(\d+)", btxt)
        if log(bool(ids), "Member: invoice row with PDF link", "ids=%s" % ids[:3]):
            iid = ids[0]
            pdf = s.get("receipt_preview.php?id=%s" % iid)
            log(pdf["status"] == 200 and pdf["body"][:5] == b"%PDF-",
                "Member: own invoice PDF served", "id=%s bytes=%d" % (iid, len(pdf["body"])))
            anon = Session()
            ra = anon.get("receipt_preview.php?id=%s" % iid)
            log(ra["status"] == 403 and ra["body"][:5] != b"%PDF-",
                "Security: invoice PDF anonymous -> 403", "status=%s" % ra["status"])
    return ok, mail


def run_admin_verify(zid: int | None, guest_mail: str, member_booked: bool) -> None:
    s = Session()
    ok, d = login(s, ADMIN_EMAIL, ADMIN_PASS, "mitarbeiter")
    log(ok, "Accounting: admin login", d)
    r = s.get("index.php?seite=admin_accounting")
    body = text(r)
    log(r["status"] == 200 and "CINEHAUS-Mitgliederprogramm" in body,
        "Accounting: membership section renders")
    log("MRR" in body and "ARR" in body, "Accounting: monthly/annual recurring (MRR/ARR) shown")
    log("Alle Buchungen" in body, "Accounting: unified bookings table renders")
    if guest_mail:
        log("Web (Gast)" in body and guest_mail in body, "Accounting: guest booking visible", guest_mail)
    if member_booked:
        log("Web (Mitglied)" in body, "Accounting: member booking visible")
    rb = s.get("index.php?seite=admin_receipts")
    rbt = text(rb)
    log(rb["status"] == 200 and "Kassensystem-Belege" in rbt, "Receipts: POS section renders")
    if zid is not None:
        log(("pos_bon_pdf.php?zahlung=%d" % zid) in rbt, "Receipts: POS PDF link present",
            "zahlung=%d" % zid)


def main() -> int:
    print("Rev. 69 live E2E against", BASE)
    try:
        anon = Session()
        r = anon.get("pos_bon_pdf.php?zahlung=1")
        log(r["status"] == 403 and r["body"][:5] != b"%PDF-", "Security: pos_bon_pdf anonymous -> 403",
            "status=%s" % r["status"])
        r = anon.get("index.php?seite=admin_pos")
        log(r["status"] != 200 or b"ch-pos-shell" not in r["body"],
            "Security: admin_pos anonymous blocked", "status=%s" % r["status"])

        zid = run_pos_flow()
        candidates = fetch_candidate_screenings()
        guest_ok, guest_mail = run_web_booking(True, candidates)
        member_ok, _ = run_web_booking(False, candidates)
        run_admin_verify(zid, guest_mail if guest_ok else "", member_ok)
    except Exception as exc:  # noqa: BLE001 — report partial results on any failure
        log(False, "E2E aborted by exception", "%s: %s" % (type(exc).__name__, str(exc)[:200]))

    print("\n".join(REPORT))
    print("\nSUMMARY: %d checks, %d failed" % (len(REPORT), FAILED))
    return 0 if FAILED == 0 else 1


if __name__ == "__main__":
    sys.exit(main())

