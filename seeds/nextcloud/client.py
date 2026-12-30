"""Nextcloud client — OCS provisioning API plus WebDAV file operations."""
from __future__ import annotations

from pathlib import Path
from urllib.parse import quote

import requests


class NextcloudClient:
    """OCS group provisioning (ocs/v1.php) + WebDAV (remote.php/dav/files)."""

    def __init__(self, base_url: str, user: str, password: str,
                 timeout=(3, 15)) -> None:
        self.base_url = base_url.rstrip("/")
        self.user = user
        self.password = password
        self.timeout = timeout
        self.session = requests.Session()
        self.session.auth = (user, password)
        self.session.headers.update({
            "OCS-APIRequest": "true",
            "Accept": "application/json",
        })

    # ------------------------------------------------------------ OCS API
    def ocs_request(self, method: str, endpoint: str, **kwargs) -> dict:
        """Cloud provisioning API: returns {ok, status, data, error}."""
        if not self.password:
            return {"ok": False, "status": 0, "data": None,
                    "error": "NEXTCLOUD_PASSWORD not configured"}
        url = f"{self.base_url}/ocs/v1.php/cloud/{endpoint.lstrip('/')}"
        try:
            resp = self.session.request(method, url, timeout=self.timeout,
                                        **kwargs)
            data = None
            ocs_status = resp.status_code
            try:
                payload = resp.json()
                data = payload
                meta = payload.get("ocs", {}).get("meta", {})
                ocs_status = int(meta.get("statuscode", resp.status_code))
            except ValueError:
                data = resp.text
            ok = resp.status_code < 400 and ocs_status in (100, 200)
            return {
                "ok": ok,
                "status": ocs_status,
                "data": data,
                "error": None if ok else f"OCS {ocs_status}: {str(data)[:200]}",
            }
        except requests.exceptions.Timeout:
            return {"ok": False, "status": 0, "data": None, "error": "Timeout"}
        except requests.exceptions.RequestException as exc:
            return {"ok": False, "status": 0, "data": None, "error": str(exc)}

    def create_group(self, group_id: str) -> dict:
        return self.ocs_request("POST", "groups", json={"groupid": group_id})

    # ------------------------------------------------------- OCS v2 (apps)
    def ocs2_request(self, method: str, path: str, **kwargs) -> dict:
        """Generic OCS v2 call (e.g. apps/circles/...) -> {ok,status,data,error}."""
        if not self.password:
            return {"ok": False, "status": 0, "data": None,
                    "error": "NEXTCLOUD_PASSWORD not configured"}
        url = f"{self.base_url}/ocs/v2.php/{path.lstrip('/')}"
        try:
            resp = self.session.request(method, url, timeout=self.timeout,
                                        **kwargs)
            data = None
            ocs_status = resp.status_code
            try:
                payload = resp.json()
                data = payload
                meta = payload.get("ocs", {}).get("meta", {})
                ocs_status = int(meta.get("statuscode", resp.status_code))
            except ValueError:
                data = resp.text
            ok = resp.status_code < 400 and ocs_status in (100, 200)
            return {
                "ok": ok,
                "status": ocs_status,
                "data": data,
                "error": None if ok else f"OCS {ocs_status}: {str(data)[:200]}",
            }
        except requests.exceptions.Timeout:
            return {"ok": False, "status": 0, "data": None, "error": "Timeout"}
        except requests.exceptions.RequestException as exc:
            return {"ok": False, "status": 0, "data": None, "error": str(exc)}

    def add_user_to_group(self, user_id: str, group_id: str) -> dict:
        return self.ocs_request("POST", f"users/{quote(user_id)}/groups",
                                json={"groupid": group_id})

    # ------------------------------------------------------------ WebDAV
    def _dav_url(self, remote_path: str) -> str:
        encoded = quote(remote_path.strip("/"), safe="/")
        return (f"{self.base_url}/remote.php/dav/files/"
                f"{quote(self.user)}/{encoded}")

    def create_directory(self, remote_path: str) -> dict:
        """MKCOL; 'already exists' (HTTP 405) counts as success (idempotent)."""
        if not self.password:
            return {"ok": False, "status": 0,
                    "error": "NEXTCLOUD_PASSWORD not configured"}
        try:
            resp = self.session.request("MKCOL", self._dav_url(remote_path),
                                        timeout=self.timeout)
            ok = resp.status_code in (200, 201, 204, 405)
            return {"ok": ok, "status": resp.status_code,
                    "error": None if ok else f"HTTP {resp.status_code}"}
        except requests.exceptions.RequestException as exc:
            return {"ok": False, "status": 0, "error": str(exc)}

    def upload_file(self, local_path: Path, remote_path: str) -> dict:
        """PUT file content; succeeds on 200/201/204."""
        if not self.password:
            return {"ok": False, "status": 0,
                    "error": "NEXTCLOUD_PASSWORD not configured"}
        try:
            content = Path(local_path).read_bytes()
            resp = self.session.request("PUT", self._dav_url(remote_path),
                                        data=content, timeout=self.timeout)
            ok = resp.status_code in (200, 201, 204)
            return {"ok": ok, "status": resp.status_code,
                    "error": None if ok else f"HTTP {resp.status_code}"}
        except requests.exceptions.RequestException as exc:
            return {"ok": False, "status": 0, "error": str(exc)}
