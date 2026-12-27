#!/usr/bin/env python3
"""seed_stalwart_mailboxes.py — Rev. 106m: provision ALL Stalwart mailboxes.

Stalwart's LDAP directory creates a local account lazily ("just in time") the
first time it is needed: when the user signs in, or when a message arrives for
an address the directory knows. This tool forces provisioning for every
OpenLDAP employee by sending one personal welcome message to each address via
the submission port — so every one of the ~3,260 accounts gets its mailbox
(INBOX, Sent, Drafts, …) and a welcome mail, without anyone signing in first.

Idempotent/resumable: progress is kept in stalwart_mailboxes_state.json
(next_index into the LDAP people list). Re-run any time; a completed state
is a no-op.

Usage:
  python3 dev_and_test/tools_dev/seed_stalwart_mailboxes.py [--limit N] [--dry-run]
  # optional: --smtp-host localhost --smtp-port 8587 --user … --password …
"""
from __future__ import annotations

import argparse
import json
import os
import smtplib
import ssl
import sys
import time
from email.message import EmailMessage
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
ENV = ROOT / "dev_and_test/docker_containers/.env"
STATE = Path(__file__).resolve().parent / "stalwart_mailboxes_state.json"
LDIF_DIR = ROOT / "dev_and_test/docker_containers/ldap/generated"


def env_get(key: str, default: str = "") -> str:
    if ENV.exists():
        for line in ENV.read_text(encoding="utf-8").splitlines():
            if line.startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get(key, default)


def ldif_people() -> list[dict]:
    """Fallback without ldap3: parse the generated people LDIFs (same source
    the OpenLDAP container imports)."""
    people: list[dict] = []
    patterns = ("10_test_users*.ldif", "20_staff_fixed*.ldif", "21_emp_*.ldif",
                "41_staff3000_*.ldif")
    seen: set[str] = set()
    for pat in patterns:
        for path in sorted(LDIF_DIR.glob(pat)):
            cur: dict[str, str] = {}
            for raw in path.read_text(encoding="utf-8", errors="replace").splitlines():
                if raw.startswith("#") or raw.startswith("version:"):
                    continue
                if raw.strip() == "":
                    uid = cur.get("uid", "")
                    if uid and uid not in seen and cur.get("mail"):
                        seen.add(uid)
                        people.append({"uid": uid, "mail": cur["mail"],
                                       "first": cur.get("givenName", ""),
                                       "last": cur.get("sn", ""),
                                       "title": cur.get("title", "")})
                    cur = {}
                    continue
                if ": " in raw:
                    k, v = raw.split(": ", 1)
                    cur.setdefault(k.strip(), v.strip())
    people.sort(key=lambda p: p["uid"])
    return people


def ldap_people() -> list[dict]:
    try:
        import ldap3
    except ImportError:
        print("[welcome] ldap3 fehlt – nutze LDIF-Fallback.", flush=True)
        return ldif_people()
    base = env_get("LDAP_BASE_DN", "dc=cinehaus,dc=local")
    host = env_get("LDAP_LIVE_HOST", "172.18.0.31")
    try:
        srv = ldap3.Server(host, port=int(env_get("LDAP_LIVE_PORT", "389")), get_info=ldap3.NONE)
        conn = ldap3.Connection(srv, user="cn=admin," + base,
                                password=env_get("LDAP_ADMIN_PASS"), auto_bind=True)
    except Exception as exc:  # noqa: BLE001
        print(f"[welcome] LDAP nicht erreichbar ({str(exc)[:60]}) – nutze LDIF-Fallback.",
              flush=True)
        return ldif_people()
    people: list[dict] = []
    for resp in conn.extend.standard.paged_search(
            "ou=people," + base, "(objectClass=inetOrgPerson)",
            attributes=["uid", "mail", "givenName", "sn", "title"],
            search_scope=ldap3.SUBTREE, paged_size=500, generator=True):
        if resp.get("type") != "searchResEntry":
            continue
        a = resp["attributes"]

        def one(v):
            if isinstance(v, list):
                return (v[0] if v else "") or ""
            return v or ""

        uid = str(one(a.get("uid")))
        mail = str(one(a.get("mail")))
        if not uid or not mail:
            continue
        people.append({"uid": uid, "mail": mail,
                       "first": str(one(a.get("givenName"))),
                       "last": str(one(a.get("sn"))),
                       "title": str(one(a.get("title")))})
    conn.unbind()
    people.sort(key=lambda p: p["uid"])
    return people


def build_welcome(p: dict, idx: int, sender: str) -> EmailMessage:
    name = (p["first"] + " " + p["last"]).strip() or p["uid"]
    msg = EmailMessage()
    msg["From"] = sender
    msg["To"] = p["mail"]
    msg["Subject"] = "Willkommen bei CINEHAUS Mail"
    role = f"\nIhre Rolle: {p['title']}\n" if p.get("title") else ""
    msg.set_content(
        f"Hallo {name},\n\n"
        f"dein CINEHAUS Mail-Konto ist eingerichtet: {p['mail']}\n{role}\n"
        "Du kannst dich ab sofort in Nextcloud Mail (App „E-Mail“) anmelden – "
        "das Konto erscheint dort automatisch, angemeldet mit deinem "
        "Nextcloud-/LDAP-Passwort.\n\n"
        "IMAP: stalwart-mail:993 (SSL) · SMTP: stalwart-mail:465 (SSL)\n\n"
        f"Viele Grüße\nCINEHAUS IT  ·  Nachricht #{idx + 1}\n"
    )
    return msg


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--limit", type=int, default=0, help="send at most N mails (0 = all)")
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--reset", action="store_true", help="ignore saved state")
    ap.add_argument("--smtp-host", default=env_get("STALWART_SEED_SMTP_HOST", "127.0.0.1"))
    ap.add_argument("--smtp-port", type=int, default=int(env_get("STALWART_SEED_SMTP_PORT", "8587")))
    ap.add_argument("--user", default=env_get("STALWART_SEED_USER", "super_admin@cinehaus.local"))
    ap.add_argument("--password", default=env_get("STALWART_SEED_PASS", ""))
    args = ap.parse_args()

    state = {"next_index": 0} if args.reset or not STATE.exists() else json.loads(
        STATE.read_text(encoding="utf-8"))
    people = ldap_people()
    total = len(people)
    start = min(int(state.get("next_index", 0)), total)
    print(f"[welcome] LDAP people: {total} · state at {start}", flush=True)
    if start >= total:
        print("[welcome] all mailboxes provisioned — nothing to do.", flush=True)
        return 0
    end = total if not args.limit else min(total, start + args.limit)

    def save() -> None:
        STATE.write_text(json.dumps(state, indent=2), encoding="utf-8")

    if args.dry_run:
        print(f"[welcome] dry-run: would send {end - start} welcome mails "
              f"({people[start]['mail']} … {people[end - 1]['mail']})", flush=True)
        return 0
    if not args.password:
        print("[welcome] STALWART_SEED_PASS missing — seeding skipped.", flush=True)
        return 0

    def connect() -> smtplib.SMTP | None:
        try:
            srv = smtplib.SMTP(args.smtp_host, args.smtp_port, timeout=15)
            srv.ehlo()
            if srv.has_extn("starttls"):
                srv.starttls(context=ssl._create_unverified_context())
                srv.ehlo()
            srv.login(args.user, args.password)
            return srv
        except Exception:  # noqa: BLE001
            return None

    smtp = None
    for attempt in range(6):  # Stalwart needs ~30-60 s after a restart
        smtp = connect()
        if smtp is not None:
            break
        time.sleep(10)
    if smtp is None:
        print("[welcome] SMTP nicht erreichbar — Seeding später erneut starten.", flush=True)
        return 0

    sent = failed = 0
    try:
        for idx in range(start, end):
            msg = build_welcome(people[idx], idx, args.user)
            ok = False
            for attempt in range(3):
                try:
                    smtp.send_message(msg)
                    ok = True
                    break
                except Exception as exc:  # noqa: BLE001
                    print(f"[welcome] #{idx} retry {attempt + 1}: {str(exc)[:80]}", flush=True)
                    time.sleep(2 + attempt * 3)
                    fresh = connect()
                    if fresh is not None:
                        smtp = fresh
            sent += 1 if ok else 0
            failed += 0 if ok else 1
            state["next_index"] = idx + 1
            if (idx + 1) % 200 == 0:
                save()
                print(f"[welcome] {idx + 1}/{total} (sent={sent} failed={failed})", flush=True)
    finally:
        save()
        try:
            smtp.quit()
        except Exception:  # noqa: BLE001
            pass
    print(f"[welcome] done: sent={sent} failed={failed} · next_index={state['next_index']}/{total}",
          flush=True)
    return 0 if failed == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
