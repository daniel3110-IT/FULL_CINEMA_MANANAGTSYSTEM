"""CINEHAUS – synthetic seeding framework (Rev. 106): shared helpers.

Stdlib-only. Reads credentials from dev_and_test/docker_containers/.env and
the repo .env; provides checkpoint persistence and tiny HTTP/WebDAV helpers.
"""
from __future__ import annotations

import base64
import json
import random
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
DOCKER_DIR = ROOT / "dev_and_test/docker_containers"
ENV_FILE = DOCKER_DIR / ".env"
STATE_FILE = Path(__file__).resolve().parent / "checkpoint.json"

DEPARTMENTS = [
    ("management", "cinema_management"),
    ("boxoffice", "boxoffice_sales"),
    ("projection", "projection_media_tech"),
    ("finance", "finance_controlling"),
    ("marketing", "marketing_crm_pr"),
    ("hr", "admin_it_compliance"),
]

FIRST_NAMES = ["Anna", "Bastian", "Clara", "David", "Elena", "Felix", "Greta",
               "Hannes", "Ida", "Jonas", "Katja", "Lukas", "Mira", "Nils",
               "Olga", "Paul", "Quirin", "Rosa", "Stefan", "Tina"]
LAST_NAMES = ["Bergmann", "Schneider", "Wagner", "Zimmermann", "Keller", "Hofmann",
              "Scholz", "Bauer", "Richter", "Klein", "Wolf", "Neumann", "Schwarz",
              "Braun", "Krüger", "Vogel", "Frank", "Berger", "Winkler", "Roth"]


def env_get(key: str, default: str = "") -> str:
    for f in (ENV_FILE, ROOT / ".env"):
        if f.is_file():
            for line in f.read_text(encoding="utf-8").splitlines():
                if line.startswith(key + "="):
                    val = line.split("=", 1)[1].strip().strip('"').strip("'")
                    if val:
                        return val
    return default


def load_checkpoint() -> dict:
    if STATE_FILE.is_file():
        try:
            return json.loads(STATE_FILE.read_text(encoding="utf-8"))
        except (OSError, json.JSONDecodeError):
            pass
    return {"modules": {}}


def save_checkpoint(state: dict) -> None:
    STATE_FILE.write_text(json.dumps(state, indent=2), encoding="utf-8")


def http_json(url: str, method: str = "GET", payload=None, headers: dict | None = None,
              timeout: int = 10) -> tuple[int, dict]:
    """HTTP helper → (status, json-dict); never raises."""
    data = json.dumps(payload).encode() if payload is not None else None
    hdrs = {"Content-Type": "application/json"}
    hdrs.update(headers or {})
    req = urllib.request.Request(url, data=data, method=method, headers=hdrs)
    try:
        with urllib.request.urlopen(req, timeout=timeout) as res:  # noqa: S310
            body = res.read().decode("utf-8", "replace")
            try:
                return res.status, json.loads(body)
            except json.JSONDecodeError:
                return res.status, {"raw": body[:500]}
    except urllib.error.HTTPError as e:
        return e.code, {}
    except Exception:  # noqa: BLE001
        return 0, {}


def webdav_put(url: str, content: bytes, user: str, password: str) -> bool:
    """Basic-auth WebDAV PUT. Returns True on 2xx."""
    token = base64.b64encode(f"{user}:{password}".encode()).decode()
    req = urllib.request.Request(url, data=content, method="PUT", headers={
        "Authorization": "Basic " + token,
        "Content-Type": "application/octet-stream",
    })
    try:
        with urllib.request.urlopen(req, timeout=15) as res:  # noqa: S310
            return 200 <= res.status < 300
    except Exception:  # noqa: BLE001
        return False


def webdav_mkcol(url: str, user: str, password: str) -> bool:
    """Rev. 106i: create a WebDAV collection (folder).

    Nextcloud does NOT create intermediate folders on PUT (409 Conflict), so
    every folder must exist first. 405/301 = already exists → treated as OK.
    """
    token = base64.b64encode(f"{user}:{password}".encode()).decode()
    req = urllib.request.Request(url, method="MKCOL", headers={
        "Authorization": "Basic " + token,
    })
    try:
        with urllib.request.urlopen(req, timeout=15) as res:  # noqa: S310
            return 200 <= res.status < 300
    except urllib.error.HTTPError as exc:
        return exc.code in (405, 301)
    except Exception:  # noqa: BLE001
        return False


def make_staff(seed: int = 42, count: int = 60) -> list[dict]:
    """Deterministic realistic cinema staff across all departments."""
    rng = random.Random(seed)
    staff: list[dict] = []
    for i in range(count):
        fn, ln = rng.choice(FIRST_NAMES), rng.choice(LAST_NAMES)
        dept, role_cn = DEPARTMENTS[i % len(DEPARTMENTS)]
        uid = f"{fn[0].lower()}.{ln.lower()}{i:02d}"
        is_admin = dept == "management" and i < 4
        staff.append({
            "uid": uid,
            "cn": f"{fn} {ln}",
            "givenName": fn,
            "sn": ln,
            "mail": f"{uid}@cinehaus.local",
            "departmentNumber": dept,
            "title": "Cinema Manager" if is_admin else f"{dept} staff",
            "employeeNumber": f"CH{1000 + i}",
            "memberOf": [role_cn, "cinema-admins" if is_admin else "cinema-staff"],
            "is_admin": is_admin,
        })
    return staff


def module_result(name: str, planned: int, created: int, skipped: int, dry_run: bool) -> dict:
    return {"module": name, "planned": planned, "created": created,
            "skipped": skipped, "dry_run": dry_run}
