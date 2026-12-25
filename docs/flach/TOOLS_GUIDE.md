# CINEHAUS Tools Guide

Host-side helper scripts located in `tools/`. All three scripts are **stdlib-only**
(no pip packages needed for `docker_proxy.py` and `code_audit.py`) and run on
the **Ubuntu host**, not inside Docker. The GUI (`cinehaus_control_gui.py`)
additionally requires `python3-tk` and `customtkinter`.

| File | Type | Purpose |
|------|------|---------|
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | GUI (customtkinter) | Modern dark-mode control center for the dev stack (dev_and_test/docker_containers) |
| `dev_and_test/tools_dev/docker_proxy.py` | HTTP service | Read-only status bridge (no container actions) |
| `dev_and_test/tools_dev/code_audit.py` | CLI analyzer | Static code audit (Rev. 32 standardization rules) |
| `dev_and_test/tools_dev/seed_infra.sh` | CLI (bash) | Rev. 33 infra seeding: Nextcloud apps/`user_ldap`, wiki `.md`, calendar/tasks (idempotent; Rev. 49: ohne Mailcow) |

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

### 3. customtkinter (required by the modernized GUI)

The GUI is built on `customtkinter` (dark mode). On Ubuntu with an
"externally managed" Python (PEP 668) a plain `pip install` is blocked – use one
of these instead:

```bash
# Option A: Ubuntu package (recommended)
sudo apt-get install -y python3-customtkinter

# Option B: user install via pip (installs for your user only, no sudo needed;
# --break-system-packages overrides the PEP 668 protection)
pip install --user --break-system-packages customtkinter

# Option C: dedicated virtual environment
python3 -m venv ~/.venvs/cinehaus
~/.venvs/cinehaus/bin/pip install customtkinter
# then start the GUI with:
~/.venvs/cinehaus/bin/python dev_and_test/tools_dev/cinehaus_control_gui.py
```

> With Option B the GUI is started as usual with `python3 dev_and_test/tools_dev/cinehaus_control_gui.py`
> (no venv activation needed).

Verify:

```bash
python3 -c "import customtkinter; print('customtkinter OK')"
```

### 4. Docker + Docker Compose (required for the GUI and the proxy)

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

Modern **customtkinter** desktop GUI (dark mode, rounded cards) to manage the
dev stack in `dev_and_test/docker_containers/` (compose project `cinehaus-dev`). It talks to
Docker **directly on the host**, using your user's Docker permissions.
All docker commands run in worker threads, so the UI never freezes.

### Features

- **Per-service control** for `web` (Apache + PHP 8.3), `db` (MariaDB 11.4),
  `phpmyadmin` (profile `tools`), `nextcloud` (profile `nextcloud`):
  start / stop / restart / remove (delete container, volumes are kept)
- **Start All** (`docker compose up -d --build`) and **Stop All** (`docker compose down`)
  with checkboxes to include the phpMyAdmin / Nextcloud profiles
- **Live status table** – container state auto-refreshed every 5 s with
  colored indicators (🟢 running / 🔴 exited / 🟠 created/restarting / 🟡 unknown)
- **URL / Endpoint column** – parsed dynamically from the docker port
  mappings (`docker compose ps --format json`), e.g. `http://localhost:8081`
  (web), `http://localhost:8082` (phpMyAdmin), `http://localhost:8080`
  (Nextcloud); MariaDB has no published port and shows its internal
  `intern :3306` endpoint. Stopped containers display `-`.
- **🌐 Im Browser öffnen + double-click** – HTTP endpoints open in the
  default browser (`webbrowser.open`); TCP-only endpoints (MariaDB) are
  copied to the clipboard instead.
- **Log pane** – service dropdown, tail input (default 200), `Load`,
  **Stream (live)** via `docker compose logs -f`, `Clear`; dark terminal
  style (`CTkTextbox`, monospace)
- **Connection Tests** – probes LM Studio (`host :1234`), Ollama (`host :11434`),
  Nextcloud (`localhost:8080`), and from inside
  the web container: the host bridge (`host.docker.internal`) and MariaDB (`:3306`)
- **Status bar** at the bottom showing test results and action feedback
- **Help** button with a short usage summary

### Start command

```bash
cd /path/to/AI_CINEHAUS_Cinemasystem
python3 dev_and_test/tools_dev/cinehaus_control_gui.py
# or, if installed in the venv:
~/.venvs/cinehaus/bin/python dev_and_test/tools_dev/cinehaus_control_gui.py
```

> **Do NOT use sudo.** The script is designed to run as your regular user with
> your Docker permissions. Under `sudo` the GUI typically cannot access the X
> display (Xauthority) and behaves unexpectedly.

### Requirements

- `python3-tk` and `customtkinter` (see installation above)
- Docker with compose plugin, user in the `docker` group
- A graphical session (X11/Wayland desktop)
- `dev_and_test/docker_containers/docker-compose.yml` must exist (run from the repo checkout)

### Troubleshooting

| Symptom | Cause / Fix |
|---------|-------------|
| `ModuleNotFoundError: No module named 'tkinter'` | `sudo apt-get install -y python3-tk` |
| `ERROR: 'customtkinter' ist nicht installiert` | See section "customtkinter" above (apt, pip --user, or venv) |
| `ERROR: .../docker/dev not found` | Run from the repo checkout, not a copied folder |
| GUI opens but shows "docker not found" | Docker not installed or not in PATH |
| Commands fail with permission errors | User not in `docker` group (see above) |

---

## 2. `docker_proxy.py` – read-only Docker status proxy (HTTP service)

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

## Quick reference (copy & paste)

```bash
# One-time installation
sudo apt-get update
sudo apt-get install -y python3-tk python3-customtkinter
# Alternative (falls python3-customtkinter nicht verfügbar):
pip install --user --break-system-packages customtkinter

# Start the GUI control center (never with sudo!)
cd /path/to/AI_CINEHAUS_Cinemasystem
python3 dev_and_test/tools_dev/cinehaus_control_gui.py

# Start the docker proxy
python3 dev_and_test/tools_dev/docker_proxy.py

# Run the code audit
python3 dev_and_test/tools_dev/code_audit.py
```