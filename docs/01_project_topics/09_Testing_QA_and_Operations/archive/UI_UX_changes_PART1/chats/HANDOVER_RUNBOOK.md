# HANDOVER_RUNBOOK — CINEHAUS UI/UX Redesign (Rev. 48.3)

> **Date:** 18.12.2026 · **Parent:** [`../README.md`](../README.md)
> **Audit:** [`FINAL_AUDIT_REPORT.md`](FINAL_AUDIT_REPORT.md) · **Spec:** [`UI_UX_SPECIFICATION.md`](../UI_UX_SPECIFICATION.md)
> ⚠️ Per project rule the **AI agent never runs mutating Git commands** — every step below is an OWNER ACTION.

## 1. Delivered in Rev. 48.3 (summary)

- `docker_client.php`: PHP 8.5 `curl_close()` guard.
- Admin shell: Dev/Simulation badge + Container-Status topbar button removed; Docker widget removed.
- `admin_nav.php`: `admin_containers` moved to **System & Integration** (dev-only group deleted).
- Public nav: internal admin/management link removed (account dropdown keeps staff entries).
- Program page: **quick-filter bar** (Tag · Format · Genre) + vanilla JS; controller metadata.
- Homepage: placeholder SVGs replaced by three `.ch-card` welcome cards.
- Docs: `UI_UX_SPECIFICATION.md`, `FINAL_AUDIT_REPORT.md`, `HANDOVER_RUNBOOK.md`, DESIGN_SYSTEM catalogue rows.

## 2. Static gates — already run (Python)

```bash
cd /home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem
python3 dev_and_test/tools_dev/code_audit.py          # expect: clean, exit 0
python3 -m unittest discover -s dev_and_test/tests    # expect: 115 tests OK
```

## 3. Runtime gates — must run on a host with PHP 8.5 + Docker dev stack

### 3.1 Pre-flight

```bash
docker ps --format '{{.Names}}' | grep -E 'cinehaus-web|cinehaus-db'
curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8081/index.php?seite=home'   # expect 200
```

### 3.2 PHP lint (touched files)

```bash
# host PHP (if installed)
for f in kino/includes/docker_client.php kino/includes/admin_panel_shell.php \
         kino/views/admin_panel.php kino/controllers/admin_panel.php kino/includes/admin_nav.php \
         kino/views/admin_containers.php kino/includes/header.php kino/controllers/program.php \
         kino/views/program.php kino/views/home.php; do php -l "$f" || exit 1; done

# or inside the container
docker exec cinehaus-web php -l /var/www/html/kino/includes/docker_client.php
```

### 3.3 Gates

```bash
bash dev_and_test/tests/quality_gate.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_admin_shell.sh
bash dev_and_test/tests/e2e_rbac.sh
```

Expected: `code_audit: clean`, smoke all OK, `e2e_admin_shell` all admin-shell routes 200 with
`ch-panel-layout`, `e2e_rbac` matrix unchanged.

## 4. Live marker checks (logged-in admin session)

```bash
# Admin shell: no dev badge, no Docker widget, sidebar keeps Container-Status entry
curl -s -b "$JAR" 'http://localhost:8081/index.php?seite=admin_panel' > /tmp/_ap.html
grep -c 'Dev / Simulation'                 /tmp/_ap.html   # expect 0
grep -c 'Docker Simulations-Testumgebung'  /tmp/_ap.html   # expect 0
grep -c 'ch-panel-topbar'                  /tmp/_ap.html   # expect >=1
grep -c 'Container-Status'                 /tmp/_ap.html   # expect >=1 (sidebar nav)

# Public nav: no admin panel link outside the account dropdown
curl -s 'http://localhost:8081/index.php?seite=home' > /tmp/_home.html
grep -c 'ch-nav__link--panel'              /tmp/_home.html # expect 0
grep -c 'ch-lang-toggle'                   /tmp/_home.html # expect 1

# Program quick-filter + attrs
curl -s 'http://localhost:8081/index.php?seite=program' > /tmp/_prog.html
grep -c 'ch-qf'                            /tmp/_prog.html # expect >=1
grep -c 'data-qf-tag'                      /tmp/_prog.html # expect >=4
grep -c 'data-qf-version'                  /tmp/_prog.html # expect >=3
```

## 5. Suggested Conventional Commits (OWNER runs — never the AI)

```bash
git add kino/includes/docker_client.php kino/includes/admin_panel_shell.php \
        kino/views/admin_panel.php kino/controllers/admin_panel.php kino/includes/admin_nav.php \
        kino/views/admin_containers.php kino/includes/header.php kino/controllers/program.php \
        kino/views/program.php kino/views/home.php kino/assets/css/components.css \
        docs/guidelines/DESIGN_SYSTEM.md \
        docs/01_project_topics/09_Testing_QA_and_Operations/archive/UI_UX_changes_PART1/UI_UX_SPECIFICATION.md \
        docs/01_project_topics/09_Testing_QA_and_Operations/archive/UI_UX_changes_PART1/chats/FINAL_AUDIT_REPORT.md \
        docs/01_project_topics/09_Testing_QA_and_Operations/archive/UI_UX_changes_PART1/chats/HANDOVER_RUNBOOK.md \
        docs/01_project_topics/09_Testing_QA_and_Operations/archive/UI_UX_changes_PART1/README.md \
        docs/01_project_topics/09_Testing_QA_and_Operations/archive/UI_UX_changes_PART1/closet_finale/requirement_admin_management_redesign.md

git commit -m "fix(ui): rev48.3 admin cleanup, program quick-filter, welcome cards"
```

## 6. Rollback

- Each touched file can be reverted individually (`git restore -- <file>`); no DB/schema change is involved.
- Old behaviour (dev badge, Docker widget, nav group, welcome SVGs) is fully restorable from Git history.
