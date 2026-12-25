#!/usr/bin/env python3
"""
CINEHAUS Docker Proxy – read-only status bridge for the admin UI (Rev. 41).

The web app (inside Docker or host LAMP) must NEVER touch the Docker socket.
This tiny stdlib-only HTTP service runs on the HOST and exposes read-only
endpoints:

    GET  /status                       -> compose ps (JSON)
    GET  /logs?service=web&tail=200    -> recent log lines (text)
    GET  /containers                   -> status of the dev/simulation targets
    GET  /connections                  -> reachability tests
    POST *                             -> 405 (read-only; use CLI/Control Center)

Container start/stop/delete happens exclusively via CLI or the CINEHAUS
Control Center (Rev. 85: dev_and_test/cinema_containercontrol/; the legacy
tools_dev/cinehaus_control_gui.py path forwards to the new entry).

Auth: header  X-Proxy-Token: <token>  (constant-time compare).
Token source (in order): env DOCKER_PROXY_TOKEN, file dev_and_test/tools_dev/.docker_proxy_token.
Run:  python3 dev_and_test/tools_dev/docker_proxy.py            (default port 9736)
Client: app/includes/docker_client.php, admin page pages/admin_containers.php.
"""

from __future__ import annotations

import hmac
import json
import os
import secrets
import subprocess
import sys
import urllib.request
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlparse

REPO_ROOT = Path(__file__).resolve().parent.parent
try:                                   # as a plain script (host start) …
    from stack_model import resolve_compose_dir
except ImportError:                    # … or as a package (tests)
    from .stack_model import resolve_compose_dir

# Rev. 47: layout-aware (dev_and_test/docker_containers or <repo>/docker/dev);
# CINEHAUS_COMPOSE_DIR (Rev. 37/41) still overrides the compose dir.
COMPOSE_DIR = resolve_compose_dir()
# Rev. 39 (F-04/§3.5): vollständige Whitelist – identisch zur GUI-Registry
# (dev_and_test/tools_dev/stack_registry.json) und zum Admin-Page-Service-Set.
ALLOWED_SERVICES = {"web", "db", "phpmyadmin", "nextcloud", "ldap", "lam",
                    "collabora", "stalwart-mail"}
# Rev. 41: the proxy is READ-ONLY. Container control happens via CLI / the
# CINEHAUS Control Center; the web UI only shows this status report.
DEFAULT_PORT = int(os.environ.get("DOCKER_PROXY_PORT", "9736"))

# Rev. 41: targets shown on Admin → Container-Status (Dev / Simulation).
CONTAINER_TARGETS = [
    ("payment_sim", "Payment Simulation",
     ["cinehaus-sim-paypal", "cinehaus-sim-stripe", "cinehaus-sim-credit_card"]),
    ("mail_sim", "Mail Simulation", ["cinehaus-sim-mail"]),
    ("stalwart_mail", "Stalwart Mail Server", ["cinemagsys-stalwart-mail"]),
    ("ldap", "OpenLDAP", ["cinemagsys-ldap"]),
    ("lam", "phpLDAPadmin", ["cinemagsys-lam"]),
    ("nextcloud", "Nextcloud", ["cinemagsys-nextcloud"]),
    ("collabora", "Collabora (Nextcloud Office)", ["cinemagsys-collabora"]),
]
# Rev. 39 (F-05): 127.0.0.1 works for host LAMP only. Containers reach the host
# through the bridge (host.docker.internal = 172.17.0.1) – set
# DOCKER_PROXY_BIND=172.17.0.1 in Docker mode (see dev_and_test/docker_containers/.env.example).
BIND_ADDR = os.environ.get("DOCKER_PROXY_BIND", "127.0.0.1").strip() or "127.0.0.1"


def load_token() -> str:
    token = os.environ.get("DOCKER_PROXY_TOKEN", "").strip()
    if token:
        return token
    token_file = Path(__file__).resolve().parent / ".docker_proxy_token"
    if token_file.is_file():
        return token_file.read_text().strip()
    # First run: generate a token file (chmod 600) and print it once.
    token = secrets.token_hex(24)
    token_file.write_text(token + "\n")
    token_file.chmod(0o600)
    print(f"[docker_proxy] generated token file {token_file}")
    print(f"[docker_proxy] token: {token}")
    print("[docker_proxy] set DOCKER_PROXY_TOKEN in dev_and_test/docker_containers/.env and .env "
          "to this value, then restart.")
    return token


PROXY_TOKEN = load_token()


def run(args: list[str], timeout: int = 30) -> tuple[int, str]:
    """Run a whitelisted command; returns (returncode, output)."""
    try:
        proc = subprocess.run(
            args, capture_output=True, text=True, timeout=timeout,
            cwd=str(COMPOSE_DIR),
        )
        return proc.returncode, (proc.stdout + proc.stderr).strip()
    except subprocess.TimeoutExpired:
        return 124, "timeout"
    except FileNotFoundError:
        return 127, "docker/compose not installed"


def compose(*args: str, timeout: int = 30) -> tuple[int, str]:
    return run(["docker", "compose", *args], timeout=timeout)


def http_probe(url: str, timeout: float = 3.0) -> dict:
    try:
        with urllib.request.urlopen(url, timeout=timeout) as resp:
            return {"ok": 200 <= resp.status < 400, "status": resp.status, "url": url}
    except Exception as exc:  # noqa: BLE001 – report, never raise
        return {"ok": False, "status": 0, "url": url, "error": str(exc)[:120]}


def docker_exec_probe(container: str, cmd: list[str], timeout: int = 8) -> dict:
    code, out = run(["docker", "exec", container] + cmd, timeout=timeout)
    return {"ok": code == 0, "detail": out[:200]}
def connection_report() -> list[dict]:
    """Reachability tests: host LLM runtimes + container-to-service links."""
    checks = [
        {"name": "lmstudio_host", "label": "LM Studio (host :1234)",
         "result": http_probe("http://127.0.0.1:1234/v1/models")},
        {"name": "ollama_host", "label": "Ollama (host :11434)",
         "result": http_probe("http://127.0.0.1:11434/v1/models")},
        {"name": "web_to_host_lmstudio", "label": "web container → host LM Studio",
         "result": docker_exec_probe(
             "cinemagsys-web",
             ["curl", "-sf", "-o", "/dev/null",
              "http://host.docker.internal:1234/v1/models"])},
        {"name": "web_to_db", "label": "web container → MariaDB :3306",
         "result": docker_exec_probe(
             "cinemagsys-web",
             ["bash", "-c", "exec 3<>/dev/tcp/db/3306 && echo reachable"])},
        {"name": "web_to_ldap", "label": "web container → OpenLDAP :389",
         "result": docker_exec_probe(
             "cinemagsys-web",
             ["bash", "-c", "exec 3<>/dev/tcp/ldap/389 && echo reachable"])},
        {"name": "nextcloud_ui", "label": "Nextcloud (localhost:8080)",
         "result": http_probe("http://127.0.0.1:8080/")},
    ]
    return checks


def container_report() -> dict:
    """Read-only status of the eight dev/simulation targets (Rev. 41)."""
    code, out = run(["docker", "ps", "-a", "--format", "{{json .}}"],
                    timeout=30)
    states: dict[str, dict[str, str]] = {}
    if code == 0:
        for line in out.splitlines():
            line = line.strip()
            if not line:
                continue
            try:
                entry = json.loads(line)
            except json.JSONDecodeError:
                continue
            name = str(entry.get("Names") or "")
            if not name:
                continue
            raw = str(entry.get("status") or "")
            health = ""
            if "(healthy)" in raw:
                health = "healthy"
            elif "(unhealthy)" in raw:
                health = "unhealthy"
            elif "(health: starting)" in raw:
                health = "starting"
            states[name] = {"state": str(entry.get("State") or "unknown"),
                            "health": health}

    def group_status(items: list[dict[str, str]]) -> str:
        existing = [i for i in items if i["state"] != "not_found"]
        if not existing:
            return "not_found"
        if any(i["health"] == "unhealthy" for i in existing):
            return "unhealthy"
        running = [i for i in existing if i["state"] == "running"]
        if not running:
            return "stopped"
        return "running" if len(running) == len(existing) else "partial"

    targets = []
    for target_id, label, names in CONTAINER_TARGETS:
        items = []
        for name in names:
            info = states.get(name)
            items.append({"name": name,
                          "state": info["state"] if info else "not_found",
                          "health": info["health"] if info else ""})
        running = sum(1 for i in items if i["state"] == "running")
        targets.append({"id": target_id, "label": label,
                        "status": group_status(items),
                        "detail": f"{running}/{len(items)} running",
                        "items": items})

    return {"ok": True, "mode": "dev", "targets": targets}


class ProxyHandler(BaseHTTPRequestHandler):
    server_version = "CinehausDockerProxy/1.0"

    # Defense in depth: simple per-peer rate limit (60 req/min).
    RATE_LIMIT = 60
    RATE_WINDOW = 60.0
    _rate_hits: dict[str, list[float]] = {}

    def _rate_limited(self) -> bool:
        import time
        peer = self.client_address[0] if self.client_address else "?"
        now = time.monotonic()
        hits = [t for t in self._rate_hits.get(peer, []) if now - t < self.RATE_WINDOW]
        if len(hits) >= self.RATE_LIMIT:
            self._rate_hits[peer] = hits
            return True
        hits.append(now)
        self._rate_hits[peer] = hits
        return False

    def _send(self, code: int, body: str, ctype: str = "application/json") -> None:
        payload = body.encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", ctype + "; charset=utf-8")
        self.send_header("Content-Length", str(len(payload)))
        self.end_headers()
        self.wfile.write(payload)

    def _authorized(self) -> bool:
        supplied = self.headers.get("X-Proxy-Token", "")
        return hmac.compare_digest(supplied, PROXY_TOKEN)

    def log_message(self, fmt: str, *args) -> None:  # quiet access log
        pass

    def do_GET(self) -> None:  # noqa: N802 – stdlib API
        if not self._authorized():
            self._send(401, json.dumps({"error": "unauthorized"}))
            return
        if self._rate_limited():
            self._send(429, json.dumps({"error": "rate limit exceeded"}))
            return
        url = urlparse(self.path)
        query = parse_qs(url.query)
        if url.path == "/status":
            code, out = compose("ps", "--format", "json")
            self._send(200 if code == 0 else 500,
                       json.dumps({"rc": code, "output": out}))
        elif url.path == "/logs":
            service = query.get("service", [""])[0]
            if service not in ALLOWED_SERVICES:
                self._send(400, json.dumps({"error": "service not whitelisted"}))
                return
            tail = query.get("tail", ["200"])[0]
            if not tail.isdigit() or not (1 <= int(tail) <= 2000):
                tail = "200"
            code, out = compose("logs", "--no-color", "--tail", tail, service)
            self._send(200, json.dumps({"rc": code, "logs": out}))
        elif url.path == "/connections":
            self._send(200, json.dumps({"checks": connection_report()}))
        elif url.path == "/containers":
            self._send(200, json.dumps(container_report()))
        else:
            self._send(404, json.dumps({"error": "unknown endpoint"}))

    def do_POST(self) -> None:  # noqa: N802 – stdlib API
        # Rev. 41: strict read-only proxy – no container actions over HTTP.
        if not self._authorized():
            self._send(401, json.dumps({"error": "unauthorized"}))
            return
        self._send(405, json.dumps({"error": "read-only proxy",
                                    "hint": "use CLI or the CINEHAUS Control Center"}))


def main() -> None:
    # Rev. 39 (F-05): Bind-Adresse konfigurierbar (Host-LAMP 127.0.0.1,
    # Docker-Stack 172.17.0.1). Token-Auth + Whitelist bleiben unverändert.
    server = ThreadingHTTPServer((BIND_ADDR, DEFAULT_PORT), ProxyHandler)
    print(f"[docker_proxy] listening on {BIND_ADDR}:{DEFAULT_PORT} "
          f"(compose dir: {COMPOSE_DIR})")
    print("[docker_proxy] containers reach it via host.docker.internal "
          "(set DOCKER_PROXY_BIND=172.17.0.1), host LAMP via 127.0.0.1")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        server.shutdown()


if __name__ == "__main__":
    sys.exit(main())
