# Control Center / Docker proxy protocol (Rev. 41, read-only)

Status: **current contract**. It supersedes the write contract described in
`requirement_rev37_standalone_control_gui_socket.md` (Rev. 37). Container
start/stop/delete happens exclusively via CLI or the CINEHAUS Control Center;
the web UI only shows status.

## 1. Components and data flow

```mermaid
flowchart LR
    A["Web-Admin<br/>pages/admin_containers.php"] -->|"HTTP + X-Proxy-Token"| B["Host proxy<br/>dev_and_test/tools_dev/docker_proxy.py :9736"]
    B -->|"read-only docker CLI"| C["Docker daemon"]
    D["CINEHAUS Control Center<br/>dev_and_test/tools_dev/cinehaus_control_gui.py"] -->|"docker compose (direct)"| C
    E["CLI / terminal"] -->|"docker compose / simctl.sh"| C
```

- Web container → host: `DOCKER_PROXY_URL=http://host.docker.internal:9736`,
  proxy bind `DOCKER_PROXY_BIND=172.17.0.1`.
- Host LAMP → proxy: `DOCKER_PROXY_URL=http://127.0.0.1:9736`,
  proxy bind `127.0.0.1`.
- The web app never touches `/var/run/docker.sock`.

## 2. Endpoints (GET only)

| Method | Path | Query | Response |
|---|---|---|---|
| GET | `/status` | – | `{"rc":<int>,"output":"<compose ps --format json>"}` |
| GET | `/logs` | `service`, `tail` (1–2000, default 200) | `{"rc":<int>,"logs":"<lines>"}` |
| GET | `/containers` | – | `{"ok":true,"mode":"dev","targets":[ … ]}` |
| GET | `/connections` | – | `{"checks":[ … reachability probes … ]}` |
| POST | any path | – | **405** `{"error":"read-only proxy","hint":"use CLI or the CINEHAUS Control Center"}` |

Errors: `401` missing/invalid token, `404` unknown endpoint, `429` rate limit
(60 req/min per peer), `500` docker command failed.

## 3. `/containers` schema

```json
{
  "ok": true,
  "mode": "dev",
  "targets": [
    {
      "id": "payment_sim",
      "label": "Payment Simulation",
      "status": "running|stopped|partial|unhealthy|not_found",
      "detail": "3/3 running",
      "items": [
        {"name": "cinehaus-sim-paypal", "state": "running", "health": ""}
      ]
    }
  ]
}
```

Targets (fixed order): `payment_sim` (3 containers), `mail_sim`, `ldap`, `lam`,
`nextcloud`, `collabora`, `coturn`. Health is parsed from
`docker ps -a --format json` (`(healthy)`, `(unhealthy)`, `(health: starting)`).
Rev. 49: Mailcow wurde komplett entfernt (kein `mailcow`-Target, keine `:8083`-Probe).

## 4. Auth, binding and timeouts

- Auth: header `X-Proxy-Token`; constant-time compare (`hmac.compare_digest`).
- Token source: `DOCKER_PROXY_TOKEN` env → `dev_and_test/tools_dev/.docker_proxy_token`
  (generated as `secrets.token_hex(24)`, chmod 600, gitignored).
- Bind: `DOCKER_PROXY_BIND` (default `127.0.0.1`; Docker stack `172.17.0.1`);
  never `0.0.0.0` without an allowlist/firewall.
- Timeouts: docker CLI default 30 s; HTTP probes 3 s; `docker exec` probes 8 s.
- Exit codes of the proxy's subprocesses: 124 = timeout, 127 = docker missing.

## 5. Status page sequence

```mermaid
sequenceDiagram
    participant U as Admin browser
    participant W as admin_containers.php / admin_panel.php / admin_panel_shell.php
    participant P as docker_proxy.py
    participant D as Docker CLI
    U->>W: GET ?seite=admin_containers<br/>OR Verwaltungspanel dashboard load
    W->>P: GET /containers (X-Proxy-Token)
    P->>D: docker ps -a --format json
    D-->>P: containers + health
    P-->>W: targets JSON
    W-->>U: read-only table (no action buttons)
```

**Rev. 38 addition:** The `/containers` endpoint is also consumed by the
**Docker Simulations-Testumgebung** status widget on the Verwaltungspanel
dashboard (see `app/pages/admin_panel.php` and `app/includes/admin_panel_shell.php`).
The widget displays running/stopped counts, an expandable detail table, and a
link to the full `admin_containers` standalone view. It gracefully degrades
when the proxy is unconfigured or unreachable.

## 6. History

Rev. 37 specified write endpoints (`/action`, `/up`, `/down`) for a future
standalone `cinehaus-control-center` repo. Rev. 41 removed them from this
project's proxy and deleted `admin_docker.php`; see the audit in
`docs/01_project_requirements/requirement_rev37_standalone_control_gui_socket.md` §8.
