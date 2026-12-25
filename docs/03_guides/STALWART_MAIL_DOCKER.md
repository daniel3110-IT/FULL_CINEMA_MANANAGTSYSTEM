# STALWART_MAIL_DOCKER — Stalwart Mail Server (Docker) & Cinehaus Control GUI

> **Scope:** Stalwart Mail Server container managed by the root
> `docker-compose.yml` (service `stalwart-mail`), the dev stack row **Stalwart Mail
> Server** in the Rev. 86 native Rust **Cinema ContainerControl** GUI
> (`dev_and_test/cinema_containercontrol/`, container `cinehaus-stalwart-mail`), and/or
> the legacy Python Control GUI (removed in Rev. 87).
> Ports documented here are the **host-side mappings** for DEV/TEST and PROD
> operation on a shared host.
> Status: December 2026.

## 1. Port mapping (host → container)

| Purpose | Host port | Container port | Protocol / notes |
|---|---|---|---|
| Web Admin UI | **8091** | 8080 | HTTP — `http://localhost:8091` |
| SMTP (MX) | 25 | 25 | SMTP |
| SMTP Submission | 587 | 587 | STARTTLS (recommended) |
| SMTPS (implicit TLS) | 465 | 465 | TLS |
| IMAPS | 993 | 993 | TLS |

**Why 8091 and not 8080?** Host port `8080` is reserved for **Nextcloud**
(dev stack `127.0.0.1:8080:80`, Rev. 31/45) — the same collision class as
Rev. 39 F-03 (prod web moved to `8090`). Stalwart's Web Admin therefore binds
host **8091**; the container-internal port stays 8080.

**Single source of truth for the ports** — change all three together:

| File | Definition |
|---|---|
| `stalwart_service.py` | `PORT_MAPPINGS` (`"8080/tcp": 8091`, 25/465/587/993) |
| `docker-compose.yml` | service `stalwart-mail` → `ports:` (`"8091:8080"`, `"25:25"`, `"465:465"`, `"587:587"`, `"993:993"`) |
| `dev_and_test/cinema_containercontrol/container_registry.json` | row `stalwart-mail` → `endpoint: localhost:8091 …` (Rev. 86 Rust GUI; the legacy `cinehaus_control_gui.py` had `WEB_ADMIN_URL`) |

**Image tag (pinned):** `stalwartlabs/stalwart:v1.3.1` — `code_audit.py` rejects
`:latest` image tags. The older `stalwartlabs/mail-server` repository ends at
v0.11.3 and used `/opt/stalwart-mail`; the 1.x image stores data under
`/opt/stalwart`.

## 2. Port overview on a shared dev/prod host

| Service | Host port | Source |
|---|---|---|
| dev web | `127.0.0.1:8081` | `dev_and_test/docker_containers/docker-compose.yml` |
| phpMyAdmin | `127.0.0.1:8082` | dev compose (`tools`) |
| Nextcloud | `127.0.0.1:8080` | dev compose (`nextcloud`) |
| phpLDAPadmin | `127.0.0.1:8085` | dev compose (`identity`) |
| simulators | `8181–8184`, SMTP `2525` | `dev_and_test/simulations/` |
| prod web | `127.0.0.1:8090` | root `docker-compose.yml` |
| **stalwart-mail — Web Admin** | **8091** → container 8080 | root `docker-compose.yml` / GUI; dev `127.0.0.1:8091` |
| **stalwart-mail — SMTP/IMAP** | 25, 465, 587, 993 | root compose / GUI; dev loopback `127.0.0.1:…` |

Full dev/prod port plan:
`docs/02_architecture_and_design/06_integration_decoupling_rev39.md` §5.

## 3. Paths & persistence

| What | Root compose / GUI (prod) | Dev stack (`dev_and_test/docker_containers`) |
|---|---|---|
| Container name | `stalwart-mail` | `cinehaus-stalwart-mail` (service `stalwart-mail`) |
| Image | `stalwartlabs/stalwart:v1.3.1` | `stalwartlabs/stalwart:v1.3.1` |
| Compose profile | – | `mail` |
| Persistent data | `./data/stalwart-mail:/opt/stalwart` | named volume `stalwart_data:/opt/stalwart` |
| SMTP settings (GUI) | `config/stalwart_mail_config.json` | – (panel targets `localhost:587/465`) |

Both host directories are created automatically by `stalwart_service.py`
(`StalwartDockerManager._ensure_directories`, `StalwartMailer.__init__`).

## 4. Start / deploy

Dev stack — **Cinema ContainerControl GUI (Rev. 86, native Rust)**: switch the row
**Stalwart Mail Server** ON (group *Management Containers → Mail & Groupware*) and
press **Start Stack** — or use the row's **Start**:

```bash
cd dev_and_test/cinema_containercontrol && cargo run --release
```

The legacy Python Control GUI was **removed in Rev. 87** (`legacy_python/` deleted).
Use the Rust GUI above or the launcher shim
`dev_and_test/tools_dev/cinehaus_control_gui.py`.

or via compose:

```bash
docker compose up -d stalwart-mail
```

Dev stack (Cinema ContainerControl / dev compose) — the **Stalwart Mail Server** row
lives in the Rev. 86 Rust GUI (`dev_and_test/cinema_containercontrol/`) — or run:

```bash
cd dev_and_test/docker_containers && docker compose --profile mail up -d stalwart-mail
```

Dev ports are loopback only: `127.0.0.1:8091` (Web Admin) plus
`127.0.0.1:25/465/587/993` (SMTP/IMAP); persistence in the named volume
`stalwart_data`.

Docker socket permissions (once; then log out and back in, or `newgrp docker`):

```bash
sudo usermod -aG docker "$USER"
```

## 5. First login & SMTP credentials

The one-time admin password is printed to the container log (stream it in the
Rev. 86 GUI: **Logs** drawer → add `stalwart-mail` → **Stream**):

```bash
docker logs stalwart-mail 2>&1 | grep -iE "admin|password|secret"
```

Then open `http://localhost:8091`, log in as `admin` with that password and
create your mail domain/user. In the legacy Control GUI these credentials go
into the SMTP panel (`Host: localhost`, `Port: 587` STARTTLS or `465` implicit
TLS, `Username`, `Password`, `Sender`), then **Save Config** → **Test
Connection** → **Send Test Email**; the standalone Rev. 86 GUI has no SMTP
panel — use the Web Admin UI above.

> TLS note: the SMTP test uses the system trust store. With a self-signed local
> Stalwart certificate the handshake fails verification by design — import the
> certificate into the system CA store (or rely on a real ACME certificate).

## 6. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| GUI badge `offline — docker: permission denied …` | user not in `docker` group | `sudo usermod -aG docker $USER`, re-login |
| GUI badge `offline — 'docker ps' failed` / `docker CLI not found` | Docker daemon not running / CLI missing | `sudo systemctl start docker` / install Docker Engine |
| Row **Stalwart Mail Server** shows `off` / `exited` | container missing | switch the row ON + **Start Stack** (or the row's **Start**), or `docker compose up -d stalwart-mail` |
| `8091 … address already in use` | other service on 8091 | pick a free host port and update all places in §1 |
| Web Admin unreachable on `:8080` | wrong port — host port is **8091** | use `http://localhost:8091` |
| Container kept old port mapping | container created before the 8091 change | `docker rm -f stalwart-mail` then re-deploy (data under `./data/stalwart-mail` is kept) |

