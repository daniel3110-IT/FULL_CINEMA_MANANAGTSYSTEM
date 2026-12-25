# CINEHAUS Tools Guide

Host-side helper scripts located in `tools/`. All three scripts are **stdlib-only**
(no `pip install` needed) and run on the **Ubuntu host**, not inside Docker.

| File | Type | Purpose |
|------|------|---------|
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | GUI (Tkinter) | Desktop control center for the dev stack (dev_and_test/docker_containers) |
| `dev_and_test/tools_dev/docker_proxy.py` | HTTP service | Read-only status bridge (no container actions) |
| `dev_and_test/tools_dev/code_audit.py` | CLI analyzer | Static code audit (Rev. 32 standardization rules) |
| `dev_and_test/tools_dev/php_lint_fallback.py` | CLI checker | PHP structural lint fallback when `php -l` (PHP CLI) is unavailable (Rev. 57) |
| `dev_and_test/tools_dev/secure_erase.sh` | CLI (Bash) | Secure erasure of sensitive Dev/Test leftovers with audit log (Rev. 83) |

---

## Prerequisites / Installation

### 1. Python 3 (already on Ubuntu)

```bash
python3 --version   # should be 3.10 or newer
```

### 2. Tkinter (only required for the GUI)

`tkinter` is **not** part of the default `python3` installation on Debian/Ubuntu.
Install it with:

```bash
sudo apt-get update
sudo apt-get install -y python3-tk
```

Verify the installation:

```bash
python3 -c "import tkinter; print('tkinter OK:', tkinter.TkVersion)"
```

> **Note:** `pip install tkinter` does **not** work – tkinter is a system package.
> Other distros: Fedora → `sudo dnf install python3-tkinter`, Arch → `sudo pacman -S tk`.

### 3. Docker + Docker Compose (required for the GUI and the proxy)

```bash
docker --version
docker compose version
```

Make sure your user can run Docker **without sudo** (add to the `docker` group):

```bash
sudo usermod -aG docker $USER
newgrp docker   # or log out / log in again
docker ps        # should work without sudo now
```

---

## 1. `cinehaus_control_gui.py` – CINEHAUS Control Center (GUI)

Tkinter desktop GUI to manage the dev stack in `dev_and_test/docker_containers/` (compose project
`cinehaus-dev`). It talks to Docker **directly on the host**, using your user's
Docker permissions.

### Features (Rev. 43)

- **Per-container switches** for all 11 registry rows (`web`, `db`,
  `phpmyadmin`, `ldap`, `lam`, `nextcloud`, `collabora`, `coturn`,
  payment and mail simulators): ON/OFF is persisted in
  `~/.config/cinehaus/control_center.json`; OFF = not started by "Start stack".
- **Presets** Full / Core only / Custom plus **dependency greying**
  (Nextcloud OFF disables Collabora/coturn).
- **Container table** – status per row every 5 s (running / healthy / off /
  exited / unreachable), per-row Start / Stop / Restart / Logs, endpoint link,
  and greying for rows whose dependency is switched off.
- **Sidebar** – service list with live state dots (click = pick its log,
  double-click = load it) plus Connection tests / IAM sync / Help.
- **Over-budget guard** – starting a plan above the 5.2 GB RAM budget asks for
  confirmation first; there is no budget bar.
- **Log console** – tail N lines, live stream (`docker compose logs -f`),
  copy and save to `logs/<service>_<timestamp>.log` (gitignored).
- **Connection tests** (effective rows only), **IAM sync**
  (`docker exec cinehaus-web php cli/iam_sync.php --pull`) and **Help**.
- **The window cannot freeze**: the status poller and the compose actions run
  in daemon threads and every UI update goes through one bounded callback
  queue; only one compose action runs at a time and the buttons disable while
  it runs.

### Start command

```bash
cd /path/to/AI_CINEHAUS_Cinemasystem
python3 dev_and_test/tools_dev/cinehaus_control_gui.py
```

The dev compose dir is detected automatically (Rev. 47): `dev_and_test/docker_containers/`
(canonical layout). Override with `CINEHAUS_COMPOSE_DIR=/path/to/compose-dir`.
The legacy root paths (`tools/`, `docker/dev`) were removed in Rev. 46.

> **Never start it with `sudo`.** Root is not needed: Docker access comes from
> the `docker` group. If it is started with `sudo` anyway, the script drops the
> privileges and re-executes itself as `$SUDO_USER` – it never runs as root.
> `--allow-root` exists for debugging only and keeps a warning banner visible.

Headless diagnostics (no X server, no Tk needed) – useful before a demo and in
CI:

```bash
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check
```

### Requirements

- `python3-tk` (see installation above)
- Docker with compose plugin, user in the `docker` group
- A graphical session (X11/Wayland desktop)
- A dev compose dir with `docker-compose.yml`: `dev_and_test/docker_containers/`
  (or `CINEHAUS_COMPOSE_DIR` pointing at a custom compose dir)

### Troubleshooting

| Symptom | Cause / Fix |
|---------|-------------|
| `ModuleNotFoundError: No module named 'tkinter'` | `sudo apt-get install -y python3-tk` |
| `ERROR: customtkinter is not installed` | `pip install --user customtkinter` (or the apt package) |
| `ERROR: Running as root is not supported` | Only for a real root login (no `$SUDO_USER`): start from the desktop session. Via `sudo` the GUI re-execs itself as your user |
| `[ui] restarting as 'x'` then nothing opens | That user lacks Tk/customtkinter or the display – run `--self-check` as that user |
| Banner `docker: permission denied` | User not in the `docker` group: `sudo usermod -aG docker $USER`, then log out/in |
| `ERROR: dev compose directory not found – looked in: ...` | The checkout has neither `dev_and_test/docker_containers/` nor `dev_and_test/docker_containers/`: set `CINEHAUS_COMPOSE_DIR` to the compose dir (see `--self-check`) |
| GUI opens but shows "docker not found" | Docker not installed or not in PATH |
| Row stays `off` although containers run | Switched OFF rows are not started by "Start stack" – toggle ON or use Start per row |
| `--self-check` lists PROBLEMS | Fix every listed item; the check runs without a display |

---

## 2. `docker_proxy.py` – secure Docker proxy (HTTP service)

A tiny stdlib-only HTTP service that runs **on the host, bound to `127.0.0.1`**.
The web app must never touch the Docker socket directly – this proxy exposes
read-only status endpoints (no container actions; those are CLI/Control Center).

### Endpoints

| Method | Path | Description |
|--------|------|-------------|
| GET | `/status` | `docker compose ps` (JSON) |
| GET | `/logs?service=web&tail=200` | Recent log lines of a whitelisted service |
| GET | `/containers` | Read-only status of the dev/simulation targets |
| GET | `/connections` | Reachability tests (LM Studio, Ollama, Nextcloud, db) |
| POST | any | 405 – the proxy is strictly read-only (CLI/Control Center for actions) |

### Security

- **Auth:** every request needs the header `X-Proxy-Token: <token>`
  (compared in constant time)
- **Token source (in order):** environment `DOCKER_PROXY_TOKEN`,
  then file `dev_and_test/tools_dev/.docker_proxy_token`. On first run a token file is generated
  (`chmod 600`) and the token is **printed once** to the console.
- **Rate limit:** 60 requests per minute per peer
- **Read-only:** `/status`, `/logs`, `/containers`, `/connections`
  (no action/up/down endpoints)

### Start command

```bash
python3 dev_and_test/tools_dev/docker_proxy.py          # default port 9736
```

Optional environment variables:

```bash
DOCKER_PROXY_PORT=9736                 # listen port (default 9736)
DOCKER_PROXY_TOKEN=<secret>            # overrides the token file
```

### After the first run

Copy the printed token into `dev_and_test/docker_containers/.env` (and the client `.env`) as
`DOCKER_PROXY_TOKEN`, so web containers and host LAMP can authenticate:

- Containers reach the proxy via `host.docker.internal:9736`
- Host LAMP reaches it via `127.0.0.1:9736`

Clients: `app/includes/docker_client.php` and `app/pages/admin_containers.php`.

---

## 3. `code_audit.py` – static code audit (CLI)

Stdlib-only static analyzer that scans the delivery-critical files for the
**Rev. 32 standardization rules** and reports findings.

### Checks

- **PHP:** missing `declare(strict_types=1);`, tab characters, lines > 120 chars,
  legacy `mysql_*` usage, `eval()`, `query()` with interpolated variables
  (SQL injection heuristic), error suppression, TODO/FIXME markers,
  hardcoded secret patterns (with allowlist for placeholders/examples)
- **Python:** `subprocess` with `shell=True`, `eval`/`exec`, long lines, tabs,
  secret patterns
- **YAML:** tab characters, unpinned `:latest` image tags
- **Shell:** missing shebang, TODO/FIXME markers
- **All:** secret-looking assignments

Legacy files (`app/index.php`, `app/includes/header.php`, `app/config.php`)
are only checked for security rules; style rules are informational there.

### Start command

```bash
python3 dev_and_test/tools_dev/code_audit.py            # normal run
python3 dev_and_test/tools_dev/code_audit.py --strict   # strict run
```

### Exit codes

| Code | Meaning |
|------|---------|
| 0 | No findings (clean) |
| 1 | Findings reported |
| 2 | Findings with `--strict` (warnings counted) |

### Requirements

- Python 3 only – no additional packages.

---

## 4. `php_lint_fallback.py` – PHP structural lint fallback (CLI, Rev. 57)

Stdlib-only **fallback gate** for hosts without the PHP CLI (`php -l`
unavailable): tokenises PHP segments (`<?php … ?>`, `<?= … ?>`) while skipping
HTML, strings (incl. `{$…}` interpolation), comments and heredoc/nowdoc blocks.

### Checks

- balanced `()` / `[]` / `{}` delimiters (mismatched/unclosed closers with `path:line`)
- alternative control-structure syntax across HTML boundaries:
  `if:` … `endif;`, `foreach:` … `endforeach;`, `for:`/`while:`/`switch:`
- unclosed strings, block comments and heredoc/nowdoc blocks

Not a full PHP parser — it complements `php -l`; run `php -l` on the runtime
host for real syntax verification.

### Start command

```bash
python3 dev_and_test/tools_dev/php_lint_fallback.py                # whole app/ tree
python3 dev_and_test/tools_dev/php_lint_fallback.py app/index.php # single file
```

### Exit codes

| Code | Meaning |
|------|---------|
| 0 | No structural findings |
| 1 | Findings reported (`path:line: message`) |

---

## 5. `secure_erase.sh` – secure erasure of sensitive dev/test data (CLI, Rev. 83)

Host-side Bash helper (GNU coreutils only – `shred`, `find`, `realpath`, `findmnt`;
no installation needed) that removes **untracked, secret-bearing Dev/Test
leftovers** (e.g. credential backups such as `dev_and_test/backupdata_notauch/`)
and writes an audit log.

### Modes

| Mode | Effect | When to use |
|------|--------|-------------|
| `--fast` (default) | unlink (`rm`) + `sync` (+ `fstrim` if installed) | SSD/NVMe and modern/CoW filesystems (ext4, btrfs, zfs) – overwriting cannot be guaranteed there anyway |
| `--shred` | overwrite every file (`shred -n <passes> -z -u`) before unlinking | classic rotational disks (HDD) only |
| `--nuclear` | `--shred` with 7 passes | maximum, HDD only |
| `--dry-run` | show what would be removed, change nothing | always run this first |

### Safety gates

- targets must live inside `dev_and_test/` (`--allow-outside` overrides – dangerous)
- `/`, `/home`, `/tmp`, `/usr` … `$HOME` and the repo root are always refused
- **git-tracked files are refused** – erasing does not rewrite the git history
  (`--allow-tracked` only downgrades this to a warning; use `git rm` + history
  rewrite instead)
- symlinks are never followed (only the link itself is removed)
- refuses to run as root (`--allow-root` for emergencies only)
- without `--yes` an interactive `ERASEN` confirmation is mandatory

### Usage

```bash
# 1) dry run – see what would be removed (changes nothing)
bash dev_and_test/tools_dev/secure_erase.sh --dry-run dev_and_test/backupdata_notauch

# 2) erase, fast path (recommended on SSD/NVMe)
bash dev_and_test/tools_dev/secure_erase.sh --fast --yes dev_and_test/backupdata_notauch

# 3) HDD only: overwrite with 3 passes (or --nuclear = 7 passes)
bash dev_and_test/tools_dev/secure_erase.sh --shred --passes 3 --yes <target>

# custom audit log (default: dev_and_test/tools_dev/logs/secure_erase_<stamp>.log)
bash dev_and_test/tools_dev/secure_erase.sh --log=/tmp/erase.log --yes <target>
```

### Notes

- **SSD/NVMe reality check:** wear-levelling maps logical blocks to different
  physical cells, so `shred` cannot guarantee erasure. The only reliable
  protection on SSDs is full-disk encryption (LUKS) plus destroying the key.
  The script prints this warning whenever `--shred` meets a non-rotational
  device or a CoW/overlay filesystem.
- Exit codes: `0` = everything removed (or dry-run), `1` = failure/refused,
  `2` = usage error.
- Every run appends to the log file (`logs/` is gitignored).
- The `dev_and_test/backupdata_notauch/` backup area is gitignored
  (`.gitignore`, Rev. 83) so backup copies cannot be committed by accident.

---

## Quick reference (copy & paste)

```bash
# One-time installation
sudo apt-get update
sudo apt-get install -y python3-tk

# Start the GUI control center (never with sudo!)
cd /path/to/AI_CINEHAUS_Cinemasystem
python3 dev_and_test/tools_dev/cinehaus_control_gui.py

# Start the docker proxy (background example)
python3 dev_and_test/tools_dev/docker_proxy.py

# Run the code audit
python3 dev_and_test/tools_dev/code_audit.py

# PHP structural lint fallback (hosts without PHP CLI)
python3 dev_and_test/tools_dev/php_lint_fallback.py kino

# Secure erase sensitive dev leftovers (dry-run first, then --yes)
bash dev_and_test/tools_dev/secure_erase.sh --dry-run dev_and_test/backupdata_notauch
bash dev_and_test/tools_dev/secure_erase.sh --fast --yes dev_and_test/backupdata_notauch
```