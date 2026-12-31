#!/usr/bin/env python3
"""Per-account audit (host): login per account -> menu extraction -> full route-access matrix.

Stages: --stage http | md | all. Uses only VERIFIED-OK accounts (auth_sweep CSVs) so no
login failures occur (IP lockout budget stays untouched).
Outputs: output_test/logs/account_audit/*.csv + MD reports in output_test/account_audit/.
"""
from __future__ import annotations

import argparse
import csv
import hashlib
import http.cookiejar
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import audit_e2e_routes as R  # noqa: E402

ROOT = HERE.parent
LOGS = ROOT / "output_test/logs/account_audit"
MD = ROOT / "output_test/account_audit"
SHOTS = ROOT / "output_test/pruefungmanagmnetseite/accounts"
BASE = "http://127.0.0.1"


def now() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def load_ok(path: Path) -> list[str]:
    if not path.exists():
        return []
    with path.open(encoding="utf-8") as fh:
        return [r["login"] for r in csv.DictReader(fh) if str(r.get("ok")) == "True"]


def load_accounts():
    staff = [(u, "Admin#2026!" if u == "super_admin" else "Staff#2026x")
             for u in load_ok(ROOT / "output_test/logs/A/auth_sweep_ldap.csv")]
    members = [(e, "Kunde#2026x")
               for e in load_ok(ROOT / "output_test/logs/A/auth_sweep_db.csv")]
    return staff, members


def http_login(base: str, login: str, password: str, rolle: str):
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    try:
        html = op.open(base + "/?seite=login", timeout=20).read().decode("utf-8", "ignore")
    except Exception:  # noqa: BLE001
        return None
    m = re.search(r'name="csrf_token"\s+value="([^"]+)"', html)
    token = m.group(1) if m else ""
    data = urllib.parse.urlencode({"csrf_token": token, "rolle": rolle,
                                   "email": login, "passwort": password}).encode()
    try:
        out = op.open(urllib.request.Request(base + "/?seite=login", data=data),
                      timeout=20).read().decode("utf-8", "ignore")
    except Exception:  # noqa: BLE001
        return None
    if ('name="passwort"' in out) and ("abmelden" not in out.lower()):
        return None
    return op


def get(op, url: str) -> tuple[int, str]:
    try:
        with op.open(url, timeout=20) as resp:
            return int(getattr(resp, "status", 200)), resp.read().decode("utf-8", "ignore")
    except urllib.error.HTTPError as err:
        return int(err.code), ""
    except Exception:  # noqa: BLE001
        return -1, ""


def menu_from(html: str) -> list[str]:
    return sorted(set(re.findall(r"\?seite=([a-z0-9_]+)", html)))


def one_staff(item):
    login, pw = item
    op = http_login(f"{BASE}:8098", login, pw, "mitarbeiter")
    if op is None:
        return login, None, [], [], []
    rows, menu = [], []
    for r in R.ADMIN_ROUTES:
        code, body = get(op, f"{BASE}:8098/?seite={r}")
        rows.append((r, code))
        if r == "management":
            menu = menu_from(body)
    crows = [(r, get(op, f"{BASE}:8100/?seite={r}")[0]) for r in ["cinema_control", "admin_launcher"]]
    prows = [(r, get(op, f"{BASE}:8099/?seite={r}")[0]) for r in ["pos", "kiosk", "admin_pos"]]
    return login, rows, menu, crows, prows


def one_member(item):
    login, pw = item
    op = http_login(f"{BASE}:8081", login, pw, "kunde")
    if op is None:
        return login, None, []
    rows, menu = [], []
    for r in R.PUBLIC_ROUTES:
        code, body = get(op, f"{BASE}:8081/?seite={r}")
        rows.append((r, code))
        if r == "home":
            menu = menu_from(body)
    return login, rows, menu


def stage_http() -> None:
    LOGS.mkdir(parents=True, exist_ok=True)
    staff, members = load_accounts()
    with (LOGS / "mgmt_access.csv").open("w", newline="", encoding="utf-8") as mgmt, \
         (LOGS / "mgmt_menu.csv").open("w", newline="", encoding="utf-8") as men, \
         (LOGS / "control_access.csv").open("w", newline="", encoding="utf-8") as ctl, \
         (LOGS / "pos_access.csv").open("w", newline="", encoding="utf-8") as pos:
        wm, wmen, wc, wp = csv.writer(mgmt), csv.writer(men), csv.writer(ctl), csv.writer(pos)
        wm.writerow(["account", "route", "status"])
        wmen.writerow(["account", "menu_routes"])
        wc.writerow(["account", "route", "status"])
        wp.writerow(["account", "route", "status"])
        with ThreadPoolExecutor(max_workers=6) as ex:
            for login, rows, menu, crows, prows in ex.map(one_staff, staff):
                if rows is None:
                    wm.writerow([login, "__login_failed__", -1])
                    continue
                wm.writerows([(login, r, c) for r, c in rows])
                wmen.writerow([login, " ".join(menu)])
                wc.writerows([(login, r, c) for r, c in crows])
                wp.writerows([(login, r, c) for r, c in prows])
        print("staff done, members next ...", flush=True)
        with (LOGS / "public_access.csv").open("w", newline="", encoding="utf-8") as pub, \
             (LOGS / "public_menu.csv").open("w", newline="", encoding="utf-8") as pmen:
            wpu, wpmen = csv.writer(pub), csv.writer(pmen)
            wpu.writerow(["account", "route", "status"])
            wpmen.writerow(["account", "menu_routes"])
            with ThreadPoolExecutor(max_workers=6) as ex:
                for login, rows, menu in ex.map(one_member, members):
                    if rows is None:
                        wpu.writerow([login, "__login_failed__", -1])
                        continue
                    wpu.writerows([(login, r, c) for r, c in rows])
                    wpmen.writerow([login, " ".join(menu)])
    print("HTTP STAGE DONE", flush=True)


def signatures(access_csv: Path) -> dict[str, list[str]]:
    """account -> sorted routes with status 200."""
    ok: dict[str, list[str]] = {}
    if not access_csv.exists():
        return ok
    with access_csv.open(encoding="utf-8") as fh:
        for row in csv.DictReader(fh):
            if str(row["status"]) == "200":
                ok.setdefault(row["account"], []).append(row["route"])
    return {a: sorted(set(rs)) for a, rs in ok.items()}


def sig_id(routes: list[str]) -> str:
    return hashlib.sha1("|".join(routes).encode()).hexdigest()[:10]


def write_md(name: str, lines: list[str]) -> None:
    MD.mkdir(parents=True, exist_ok=True)
    (MD / name).write_text("\n".join(lines) + "\n", encoding="utf-8")


def stage_md() -> None:
    MD.mkdir(parents=True, exist_ok=True)
    mg = signatures(LOGS / "mgmt_access.csv")
    groups: dict[str, list[str]] = {}
    for a, rs in mg.items():
        groups.setdefault(sig_id(rs), []).append(a)
    lines = ["# Account Audit — Management Center (LDAP staff, :8098)", "",
             f"> Generated {now()} · source: logs/account_audit/mgmt_access.csv + mgmt_menu.csv",
             "> Every account was logged in first; the route status matrix is the full page-access test.",
             "", f"- Accounts with successful login: **{len(mg)}** of 253",
             f"- Unique permission signatures (identical accessible-page sets): **{len(groups)}**", "",
             "| Signature | Accounts | Pages 200 | Screenshot dir |", "|---|---:|---:|---|"]
    for sig, accs in sorted(groups.items(), key=lambda kv: -len(kv[1])):
        lines.append(f"| `{sig}` | {len(accs)} | {len(mg[accs[0]])} | pruefungmanagmnetseite/accounts/mgmt_signatures/{sig}/ |")
    write_md("ACCOUNTS_MANAGEMENT_LDAP.md", lines)
    lines2 = ["# Account Audit — Management Center, per-account access (LDAP staff)", "",
              "| Account | Signature | Pages 200 | Screenshot |", "|---|---|---:|---|"]
    for a in sorted(mg):
        rs = mg[a]
        lines2.append(f"| `{a}` | `{sig_id(rs)}` | {len(rs)} | pruefungmanagmnetseite/accounts/mgmt/{a}/ |")
    write_md("ACCOUNTS_MANAGEMENT_LDAP_ACCOUNTS.md", lines2)
    pb = signatures(LOGS / "public_access.csv")
    pgroups: dict[str, list[str]] = {}
    for a, rs in pb.items():
        pgroups.setdefault(sig_id(rs), []).append(a)
    lines3 = ["# Account Audit — Public Web (:8081), local accounts", "",
              f"> Generated {now()} · source: logs/account_audit/public_access.csv + public_menu.csv",
              f"- Accounts with successful login: **{len(pb)}** verified member emails",
              f"- Unique signatures: **{len(pgroups)}**", "",
              "| Signature | Accounts | Pages 200 | Screenshot dir |", "|---|---:|---:|---|"]
    for sig, accs in sorted(pgroups.items(), key=lambda kv: -len(kv[1])):
        lines3.append(f"| `{sig}` | {len(accs)} | {len(pb[accs[0]])} | pruefungmanagmnetseite/accounts/public_signatures/{sig}/ |")
    write_md("ACCOUNTS_PUBLIC_LOCAL.md", lines3)
    for surface, csvname, mdname in (("control", "control_access.csv", "ACCOUNTS_CINEMACONTROL.md"),
                                     ("pos", "pos_access.csv", "ACCOUNTS_POS_KIOSK.md")):
        counts: dict[str, int] = {}
        total = 0
        f = LOGS / csvname
        if f.exists():
            with f.open(encoding="utf-8") as fh:
                for row in csv.DictReader(fh):
                    total += 1
                    if str(row["status"]) == "200":
                        counts[row["route"]] = counts.get(row["route"], 0) + 1
        lines4 = [f"# Account Audit — {surface} per-account access", "",
                  f"> Generated {now()} · source: logs/account_audit/{csvname} ({total} probes)",
                  "", "| Route | Accounts with 200 |", "|---|---:|"]
        for k, v in sorted(counts.items()):
            lines4.append(f"| `{k}` | {v} |")
        lines4 += ["", f"Per-account screenshots: `pruefungmanagmnetseite/accounts/{surface}/<login>/`"]
        write_md(mdname, lines4)
    print("MD STAGE DONE", flush=True)


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--stage", default="all", choices=["http", "md", "all"])
    args = ap.parse_args()
    if args.stage in ("http", "all"):
        stage_http()
    if args.stage in ("md", "all"):
        stage_md()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())


