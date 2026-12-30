"""Dolibarr REST API client — single HTTP entry point, never raises."""
from __future__ import annotations

from datetime import date, datetime

import requests


class DolibarrClient:
    """Fail-closed Dolibarr REST API client (DOLAPIKEY header, short timeouts)."""

    def __init__(self, base_url: str, api_key: str, timeout=(2, 5)) -> None:
        self.base_url = base_url.rstrip("/")
        self.api_key = api_key
        self.timeout = timeout
        self.session = requests.Session()
        self.session.headers.update({
            "Content-Type": "application/json",
            "Accept": "application/json",
        })
        if api_key:
            self.session.headers["DOLAPIKEY"] = api_key

    # ------------------------------------------------------------ core call
    def request(self, method: str, endpoint: str, **kwargs) -> dict:
        """One entry point: returns {ok, status, data, error}, never raises."""
        if not self.api_key:
            return {"ok": False, "status": 0, "data": None,
                    "error": "DOLIBARR_API_KEY not configured"}
        url = f"{self.base_url}/api/index.php/{endpoint.lstrip('/')}"
        try:
            resp = self.session.request(method, url, timeout=self.timeout,
                                        **kwargs)
            try:
                payload = resp.json()
            except ValueError:
                payload = resp.text
            if resp.status_code >= 400:
                return {"ok": False, "status": resp.status_code, "data": payload,
                        "error": f"HTTP {resp.status_code}: {str(payload)[:200]}"}
            return {"ok": True, "status": resp.status_code, "data": payload,
                    "error": None}
        except requests.exceptions.Timeout:
            return {"ok": False, "status": 0, "data": None, "error": "Timeout"}
        except requests.exceptions.RequestException as exc:
            return {"ok": False, "status": 0, "data": None, "error": str(exc)}

    # -------------------------------------------------------------- helpers
    @staticmethod
    def to_epoch(iso_date: str) -> int:
        """ISO date (YYYY-MM-DD) -> Unix timestamp (Dolibarr date format)."""
        day = date.fromisoformat(iso_date)
        return int(datetime(day.year, day.month, day.day).timestamp())

    @staticmethod
    def extract_id(data) -> int | None:
        """Dolibarr returns either the raw id or an object carrying 'id'."""
        if isinstance(data, dict):
            value = data.get("id")
            return int(value) if value is not None else None
        if isinstance(data, int):
            return data
        if isinstance(data, str) and data.isdigit():
            return int(data)
        return None

    # ------------------------------------------------------------ resources
    def status(self) -> dict:
        return self.request("GET", "status")

    def create_thirdparty(self, payload: dict) -> dict:
        return self.request("POST", "thirdparties", json=payload)

    def create_contact(self, payload: dict) -> dict:
        return self.request("POST", "contacts", json=payload)

    def create_project(self, payload: dict) -> dict:
        return self.request("POST", "projects", json=payload)

    def create_invoice(self, payload: dict) -> dict:
        return self.request("POST", "invoices", json=payload)
