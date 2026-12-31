#!/usr/bin/env python3
"""Structured verification log (single source of truth), failure-only screenshots and
the single-account visual audit allowed by spec ONLY for the reference accounts.

Structured log : output_test/logs/verification/structured_log.csv
  ts,system,account_role,account_id,action_step,status,http_status_or_error
Fail shots     : output_test/logs/verification/failures/{ts}_{system}_{account}_{step}_FAIL.png
Visual audit   : artifacts/visual-audit/{system}/{auth_type}_{account}/{idx:02d}_{step}.png
"""
from __future__ import annotations

import csv
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
LOG_DIR = ROOT / "output_test/logs/verification"
STRUCTURED = LOG_DIR / "structured_log.csv"
FAIL_DIR = LOG_DIR / "failures"
VISUAL_DIR = ROOT / "output_test/artifacts/visual-audit"
ENV_FILE = ROOT / "dev_and_test/docker_containers/.env"
HEADER = ["ts", "system", "account_role", "account_id", "action_step",
          "status", "http_status_or_error"]


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def load_env() -> dict:
    env: dict[str, str] = {}
    if ENV_FILE.exists():
        for line in ENV_FILE.read_text(encoding="utf-8", errors="ignore").splitlines():
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                k, _, v = line.partition("=")
                env[k.strip()] = v.strip().strip('"').strip("'")
    return env


class VLog:
    """Append-only CSV log + failure shots + visual-audit shots (reference accounts only)."""

    def __init__(self) -> None:
        LOG_DIR.mkdir(parents=True, exist_ok=True)
        FAIL_DIR.mkdir(parents=True, exist_ok=True)
        new = not STRUCTURED.exists()
        self._fh = STRUCTURED.open("a", newline="", encoding="utf-8")
        self._w = csv.writer(self._fh)
        if new:
            self._w.writerow(HEADER)
        self.steps = 0
        self.fails = 0
        self._vi: dict[tuple[str, str], int] = {}

    def record(self, system: str, role: str, account: str, step: str,
               ok: bool, detail: str = "") -> bool:
        self._w.writerow([now_iso(), system, role, account, step,
                          "PASS" if ok else "FAIL", str(detail)[:200]])
        self._fh.flush()
        self.steps += 1
        if not ok:
            self.fails += 1
        return ok

    def step(self, page, system: str, role: str, account: str, step: str,
             ok: bool, detail: str = "") -> bool:
        """record() + failure screenshot on FAIL (assertions count as failures)."""
        if not ok and page is not None:
            self.fail_shot(page, system, account, step)
        return self.record(system, role, account, step, ok, detail)

    def visual(self, page, system: str, tag: str, step_name: str) -> str:
        """Screenshot-per-click — ONLY for the designated reference accounts.
        First call per (system, tag) in a run clears stale PNGs (no mixed numbering)."""
        key = (system, tag)
        if key not in self._vi:
            old = VISUAL_DIR / system / tag
            if old.exists():
                for f in old.glob("*.png"):
                    try:
                        f.unlink()
                    except OSError:
                        pass
            self._vi[key] = 0
        n = self._vi[key] + 1
        self._vi[key] = n
        path = VISUAL_DIR / system / tag / f"{n:02d}_{step_name}.png"
        try:
            path.parent.mkdir(parents=True, exist_ok=True)
            page.screenshot(path=str(path), full_page=True)
        except Exception:  # noqa: BLE001
            return ""
        return str(path)

    def fail_shot(self, page, system: str, account: str, step_name: str) -> str:
        ts = datetime.now(timezone.utc).strftime("%Y%m%dT%H%M%SZ")
        raw = f"{ts}_{system}_{account}_{step_name}"
        safe = "".join(c if c.isalnum() or c in "-_" else "-" for c in raw)
        path = FAIL_DIR / f"{safe}_FAIL.png"
        try:
            path.parent.mkdir(parents=True, exist_ok=True)
            page.screenshot(path=str(path), full_page=True)
        except Exception:  # noqa: BLE001
            pass
        return str(path)

    def close(self) -> None:
        self._fh.close()


BASE = "http://127.0.0.1"


def form_login(page, base: str, ident: str, pw: str) -> tuple[bool, str]:
    try:
        page.goto(base + "/?seite=login", wait_until="load", timeout=30000)
        page.fill('input[name="email"]', ident)
        page.fill('input[name="passwort"]', pw)
        page.click('button[type="submit"]')
        page.wait_for_load_state("load", timeout=20000)
        body = page.content().lower()
        if 'name="passwort"' in body and "abmelden" not in body:
            return False, "stay_on_login"
        return True, page.url[:120]
    except Exception as exc:  # noqa: BLE001
        return False, str(exc)[:120]


def write_report(run_start: str) -> Path:
    """Auto-generated MD report: run steps, failures and screenshot links (detail trace)."""
    rows: list[dict] = []
    if STRUCTURED.exists():
        with STRUCTURED.open(encoding="utf-8") as fh:
            rows = [r for r in csv.DictReader(fh) if r.get("ts", "") >= run_start]
    fails = sum(1 for r in rows if r.get("status") == "FAIL")
    out = LOG_DIR / "VERIFICATION_REPORT.md"
    rel_root = ROOT
    lines = ["# System Verification Report (auto-generated)", "",
             f"- Run start (UTC): `{run_start}` · end: `{now_iso()}`",
             f"- Steps: **{len(rows)}** · PASS: {len(rows) - fails} · FAIL: {fails}",
             f"- Structured log (SSOT): `output_test/logs/verification/structured_log.csv`",
             f"- Failure screenshots: `output_test/logs/verification/failures/` "
             f"(`{{ts}}_{{system}}_{{account}}_{{step}}_FAIL.png`)",
             f"- Visual audit (1 App + 1 LDAP reference account/system): "
             f"`output_test/artifacts/visual-audit/`", "",
             "## Steps of this run", "",
             "| ts | system | role | account | step | status | detail |",
             "|---|---|---|---|---|---|---|"]
    for r in rows:
        lines.append(f"| {r['ts']} | {r['system']} | {r['account_role']} | {r['account_id']} "
                     f"| {r['action_step']} | {r['status']} | {str(r.get('http_status_or_error', ''))[:80]} |")
    lines += ["", "## Failure screenshots", ""]
    recent = sorted(FAIL_DIR.glob("*_FAIL.png"),
                    key=lambda p: p.stat().st_mtime, reverse=True)[:20] if FAIL_DIR.exists() else []
    lines += [f"- [{p.name}]({p.relative_to(rel_root)})" for p in recent] or ["- none"]
    lines += ["", "## Visual audit screenshots (per reference account)", ""]
    for d in sorted(VISUAL_DIR.glob("*/*")) if VISUAL_DIR.exists() else []:
        pngs = sorted(d.glob("*.png"))
        if not pngs:
            continue
        lines.append(f"### {d.parent.name} / {d.name}")
        lines.append("")
        lines += [f"![{p.stem}]({p.relative_to(rel_root)})" for p in pngs]
        lines.append("")
    out.write_text("\n".join(lines) + "\n", encoding="utf-8")
    return out


def nc_login(page, uid: str, pw: str) -> tuple[bool, str]:
    try:
        page.goto(f"{BASE}:8080/login", wait_until="load", timeout=30000)
        page.fill("#user", uid)
        page.fill("#password", pw)
        page.keyboard.press("Enter")
        page.wait_for_timeout(3000)
        body = page.content().lower()
        ok = ("logout" in body) or ("/apps/files" in page.url)
        return ok, page.url[:120]
    except Exception as exc:  # noqa: BLE001
        return False, str(exc)[:120]


SYSDIR = LOG_DIR / "systems"


def write_system_reports(run_start: str) -> list[Path]:
    """Per-system MD documents: step table of the current run + screenshot links."""
    rows: list[dict] = []
    if STRUCTURED.exists():
        with STRUCTURED.open(encoding="utf-8") as fh:
            rows = [r for r in csv.DictReader(fh) if r.get("ts", "") >= run_start]
    by: dict[str, list[dict]] = {}
    for r in rows:
        by.setdefault(r.get("system", "?"), []).append(r)
    SYSDIR.mkdir(parents=True, exist_ok=True)
    out: list[Path] = []
    for system, srows in sorted(by.items()):
        fails = sum(1 for r in srows if r.get("status") == "FAIL")
        lines = [f"# System Verification — {system}", "",
                 f"> Run start `{run_start}` · generated `{now_iso()}`",
                 f"> Steps: **{len(srows)}** · PASS: {len(srows) - fails} · FAIL: {fails}",
                 "", "| ts | role | account | step | status | detail |",
                 "|---|---|---|---|---|---|"]
        for r in srows:
            lines.append(f"| {r['ts']} | {r['account_role']} | {r['account_id']} "
                         f"| {r['action_step']} | {r['status']} "
                         f"| {str(r.get('http_status_or_error', ''))[:70]} |")
        lines += ["", "## Screenshots per step (reference accounts)", ""]
        sysvis = VISUAL_DIR / system
        for d in sorted(sysvis.glob("*")) if sysvis.exists() else []:
            pngs = sorted(d.glob("*.png"))
            if not pngs:
                continue
            lines += [f"### {d.name}", ""]
            lines += [f"![{p.stem}]({p.relative_to(ROOT)})" for p in pngs]
            lines.append("")
        path = SYSDIR / f"{system}.md"
        path.write_text("\n".join(lines) + "\n", encoding="utf-8")
        out.append(path)
    return out
