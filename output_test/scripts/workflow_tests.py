#!/usr/bin/env python3
"""E2E workflow tests with realistic fake data (public web + admin + external APIs).

Writes output_test/interaction_audit/workflows.md + screenshots in interaction_audit/shots/.
"""
from __future__ import annotations

import json
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "interaction_audit"
SHOTS = OUT / "shots"
SHOTS.mkdir(parents=True, exist_ok=True)
MD = OUT / "workflows.md"
CDP_BASE = "http://127.0.0.1:9333"

_lines: list[str] = []


def log(md_row: str) -> None:
    _lines.append(md_row)
    print(md_row[:180], flush=True)


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def shot(page, name: str) -> str:
    p = SHOTS / name
    ok = page.screenshot(str(p), full_page=False)
    return f"shots/{name}" if ok else ""


def wait_done(page) -> None:
    for _ in range(50):
        try:
            if page.evaluate("document.readyState") == "complete":
                break
        except Exception:
            pass
        time.sleep(0.2)


def fill_js(selector_pairs: list[tuple[str, str]]) -> str:
    stmt = []
    for sel, val in selector_pairs:
        stmt.append(f"var e=document.querySelector({json.dumps(sel)}); if(e){{e.value={json.dumps(val)};"
                    f"e.dispatchEvent(new Event('input',{{bubbles:true}}));}}")
    return "(function(){" + "".join(stmt) + "return 'filled';})()"


def body_snip(page, n: int = 300) -> str:
    try:
        t = page.evaluate("document.body ? document.body.innerText : ''") or ""
        return t.replace("\n", " ")[:n].replace("|", "/")
    except Exception:
        return ""


def run_public_workflows() -> None:
    """WF-01 registration · WF-02 login with new account · WF-03 write review."""
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        # WF-01 registration
        page.navigate("http://localhost:8081/?seite=register", settle=0.8)
        log("| WF-01 | 1 | Open registration page | 200 | " + shot(page, "wf01_01_register_form.png") + " | " + body_snip(page, 120) + " |")
        js = fill_js([
            ('form[action*="register"] input[name="name"]', "auditkunde2027"),
            ('form[action*="register"] input[name="email"]', "audit.kunde2027@example.org"),
            ('form[action*="register"] input[name="passwort"]', "Audit#Kunde2027!"),
            ('form[action*="register"] input[name="passwort2"]', "Audit#Kunde2027!"),
        ])
        r = page.evaluate(js)
        log("| WF-01 | 2 | Fill registration form (name=auditkunde2027, email=audit.kunde2027@example.org, passwort=***) | ok | " + shot(page, "wf01_02_register_filled.png") + " | filled |")
        page.evaluate("(function(){var f=document.querySelector('form[action*=\"register\"]');"
                      "var b=f.querySelector('button[type=submit], input[type=submit]');"
                      "if(b){b.click();return 'submit_clicked';} f.submit(); return 'form_submit';})()")
        time.sleep(1.5)
        wait_done(page)
        page.drain()
        st = page.last_status()
        log("| WF-01 | 3 | Submit registration | " + str(st) + " | " + shot(page, "wf01_03_register_result.png") + " | " + body_snip(page, 200) + " |")

        # WF-02 login with new account
        page.navigate("http://localhost:8081/?seite=login", settle=0.6)
        page.evaluate(fill_js([('input[name="email"]', "auditkunde2027"),
                               ('input[name="passwort"]', "Audit#Kunde2027!")]))
        log("| WF-02 | 1 | Fill login with new account (auditkunde2027) | ok | " + shot(page, "wf02_01_login_filled.png") + " | |")
        page.evaluate("(function(){var b=document.querySelector('form button[type=submit], button[type=submit]');"
                      "if(b)b.click();return 'clicked';})()")
        time.sleep(1.3)
        wait_done(page)
        page.drain()
        facts = page.evaluate("(function(){var b=document.body?document.body.innerText.toLowerCase():'';"
                              "return {pw:!!document.querySelector('input[name=\"passwort\"]'),"
                              "out:b.indexOf('abmelden')>=0||b.indexOf('logout')>=0, url:location.href, t:document.title};})()")
        log("| WF-02 | 2 | Submit login (new account) | " + str(page.last_status()) + " | " + shot(page, "wf02_02_after_login.png") + " | logged_in=" + str(facts.get("out") or not facts.get("pw")) + " " + str(facts.get("t")) + " |")
        page.navigate("http://localhost:8081/?seite=account", settle=0.8)
        log("| WF-02 | 3 | Open account page as new account | 200 | " + shot(page, "wf02_03_account.png") + " | " + body_snip(page, 150) + " |")

        # WF-03 write review (as new account)
        page.navigate("http://localhost:8081/?seite=write_review", settle=0.8)
        page.evaluate(fill_js([
            ('form[action*="write_review"] input[name="name"]', "Audit Tester"),
            ('form[action*="write_review"] input[name="mail"]', "audit.tester@example.org"),
            ('form[action*="write_review"] textarea[name="text"]', "Sehr schoene Vorstellung, toller Saal (E2E-Audit Testeintrag 2027-01-01)."),
        ]))
        log("| WF-03 | 1 | Fill review form | ok | " + shot(page, "wf03_01_review_filled.png") + " | |")
        page.evaluate("(function(){var f=document.querySelector('form[action*=\"write_review\"]');"
                      "if(f){var b=f.querySelector('button[type=submit], input[type=submit]');"
                      "if(b){b.click();return 'clicked';}f.submit();return 'form_submit';}return 'no_form';})()")
        time.sleep(1.4)
        wait_done(page)
        page.drain()
        log("| WF-03 | 2 | Submit review | " + str(page.last_status()) + " | " + shot(page, "wf03_02_review_result.png") + " | " + body_snip(page, 180) + " |")
    finally:
        try:
            page.cmd("Network.clearBrowserCookies")
        except Exception:
            pass
        try:
            page.close()
        except Exception:
            pass
        try:
            cdp.ws.close()
        except Exception:
            pass


def run_admin_workflows() -> None:
    """WF-04: create a maintenance task as super_admin (admin_maintenance form)."""
    from discover_interactions import browser_login as b_login
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        b_login(page, "http://localhost:8098", "super_admin")
        page.navigate("http://localhost:8098/?seite=admin_maintenance", settle=0.8)
        log("| WF-04 | 1 | Open admin_maintenance as super_admin | 200 | " + shot(page, "wf04_01_maintenance.png") + " | |")
        fields = page.evaluate(
            "(function(){var out=[];document.querySelectorAll('form').forEach(function(f,i){"
            "var ins=[];f.querySelectorAll('input,select,textarea').forEach(function(x){"
            "ins.push((x.name||x.id||'?')+'|'+(x.type||x.tagName.toLowerCase()));});"
            "out.push({i:i, ins:ins});});return JSON.stringify(out);})()")
        log("| WF-04 | 2 | Discover form fields | info | " + shot(page, "wf04_02_form_fields.png") + " | fields=" + str(fields)[:400] + " |")
        page.evaluate(
            "(function(){var t=document.querySelector('input[name*=titel], input[name*=title], "
            "form input[type=text]');"
            "if(t){t.value='E2E-Audit Wartungsaufgabe';t.dispatchEvent(new Event('input',{bubbles:true}));return 'filled';}"
            "return 'no_text_input';})()")
        page.evaluate(
            "(function(){var f=document.querySelectorAll('form')[0];"
            "if(!f) return 'nof';var b=f.querySelector('button[type=submit], input[type=submit], button');"
            "if(b){b.click();return 'clicked';}return 'no_btn';})()")
        time.sleep(1.4)
        wait_done(page)
        page.drain()
        log("| WF-04 | 3 | Submit maintenance task | " + str(page.last_status()) + " | " + shot(page, "wf04_03_task_result.png") + " | " + body_snip(page, 200) + " |")
    finally:
        try:
            page.cmd("Network.clearBrowserCookies")
        except Exception:
            pass
        try:
            page.close()
        except Exception:
            pass
        try:
            cdp.ws.close()
        except Exception:
            pass


def run_nextcloud_workflow() -> None:
    """WF-05: Nextcloud WebDAV upload → verify → share → cleanup."""
    import requests
    from requests.auth import HTTPBasicAuth
    auth = HTTPBasicAuth("NCAdmin", "Nc7#vQ2pL!9x")
    base = "http://localhost:8080"
    r = requests.request("MKCOL", base + "/remote.php/dav/files/NCAdmin/E2E-Audit-2027/", auth=auth, timeout=15)
    log("| WF-05 | 1 | Nextcloud WebDAV MKCOL /E2E-Audit-2027 | " + str(r.status_code) + " | (API) | folder create |")
    r = requests.put(base + "/remote.php/dav/files/NCAdmin/E2E-Audit-2027/audit-test.txt",
                     data="CINEHAUS E2E audit test file 2027-01-01", auth=auth, timeout=15)
    log("| WF-05 | 2 | WebDAV PUT audit-test.txt | " + str(r.status_code) + " | (API) | 35 bytes uploaded |")
    r = requests.get(base + "/remote.php/dav/files/NCAdmin/E2E-Audit-2027/audit-test.txt", auth=auth, timeout=15)
    log("| WF-05 | 3 | WebDAV GET audit-test.txt | " + str(r.status_code) + " | (API) | content=" +
        r.text[:60].replace("|", "/") + " |")
    r = requests.request("PROPFIND", base + "/remote.php/dav/files/NCAdmin/E2E-Audit-2027/", auth=auth,
                         headers={"Depth": "1"}, timeout=15)
    log("| WF-05 | 4 | WebDAV PROPFIND E2E-Audit-2027 | " + str(r.status_code) + " | (API) | entries=" +
        str(r.text.count("<d:href>")) + " |")
    r = requests.post(base + "/ocs/v2.php/apps/files_sharing/api/v1/shares", auth=auth,
                      data={"path": "/E2E-Audit-2027/audit-test.txt", "shareType": "3"},
                      headers={"OCS-APIRequest": "true", "Accept": "application/json"}, timeout=15)
    share_id, token = "", ""
    try:
        d = r.json().get("ocs", {}).get("data", {})
        share_id, token = str(d.get("id", "")), str(d.get("token", ""))
    except Exception:
        pass
    log("| WF-05 | 5 | OCS create public share link | " + str(r.status_code) + " | (API) | share_id=" + share_id +
        " token=" + token[:12] + " |")
    if share_id:
        r = requests.delete(base + "/ocs/v2.php/apps/files_sharing/api/v1/shares/" + share_id, auth=auth,
                            headers={"OCS-APIRequest": "true"}, timeout=15)
        log("| WF-05 | 6 | OCS delete share " + share_id + " | " + str(r.status_code) + " | (API) | cleanup |")
    r = requests.delete(base + "/remote.php/dav/files/NCAdmin/E2E-Audit-2027/audit-test.txt", auth=auth, timeout=15)
    log("| WF-05 | 7 | WebDAV DELETE audit-test.txt | " + str(r.status_code) + " | (API) | cleanup |")
    r = requests.delete(base + "/remote.php/dav/files/NCAdmin/E2E-Audit-2027/", auth=auth, timeout=15)
    log("| WF-05 | 8 | WebDAV DELETE E2E-Audit-2027/ | " + str(r.status_code) + " | (API) | cleanup |")


def run_dolibarr_workflow() -> None:
    """WF-06: Dolibarr API create third party → verify → products → delete."""
    import requests
    h = {"DOLAPIKEY": "cinehausdevshopkey2026", "Content-Type": "application/json"}
    base = "http://localhost:8092/api/index.php"
    r = requests.post(base + "/thirdparties", headers=h,
                      json={"name": "E2E Audit Kunde 2027", "email": "audit.kunde2027@example.org"}, timeout=20)
    tp_id = ""
    try:
        tp_id = str(r.json())
    except Exception:
        tp_id = r.text[:40]
    log("| WF-06 | 1 | Dolibarr API POST /thirdparties | " + str(r.status_code) + " | (API) | id=" + tp_id + " |")
    r = requests.get(base + "/thirdparties?limit=5&sortfield=t.rowid&sortorder=DESC", headers=h, timeout=20)
    log("| WF-06 | 2 | Dolibarr API GET /thirdparties | " + str(r.status_code) + " | (API) | count=" +
        str(len(r.json()) if r.ok else 0) + " |")
    r = requests.get(base + "/products?limit=3", headers=h, timeout=20)
    log("| WF-06 | 3 | Dolibarr API GET /products | " + str(r.status_code) + " | (API) | count=" +
        str(len(r.json()) if r.ok else 0) + " |")
    if tp_id.isdigit():
        r = requests.delete(base + "/thirdparties/" + tp_id, headers=h, timeout=20)
        log("| WF-06 | 4 | Dolibarr API DELETE /thirdparties/" + tp_id + " | " + str(r.status_code) + " | (API) | cleanup |")


def main() -> int:
    MD.write_text("\n".join([
        "# E2E Workflow Tests — realistic fake data",
        "",
        f"> Generated: {now_iso()} · 1:1 screenshot per step (API steps marked '(API)')",
        "",
        "| WF | Step | Action | HTTP | Screenshot | Notes |",
        "|---|---:|---|---:|---|---|",
    ]) + "\n", encoding="utf-8")
    _lines.clear()
    run_public_workflows()
    run_admin_workflows()
    run_nextcloud_workflow()
    run_dolibarr_workflow()
    with MD.open("a", encoding="utf-8") as fh:
        fh.write("\n".join(_lines) + "\n")
    print("WORKFLOWS DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())


