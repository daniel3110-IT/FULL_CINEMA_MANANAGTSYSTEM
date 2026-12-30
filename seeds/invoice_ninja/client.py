"""Invoice Ninja v5 REST API client — single entry point, never raises."""
from __future__ import annotations

import requests


class InvoiceNinjaClient:
    """Fail-closed Invoice Ninja v5 client (X-API-TOKEN header)."""

    def __init__(self, base_url: str, token: str, timeout=(2, 5)) -> None:
        self.base_url = base_url.rstrip("/")
        self.token = token
        self.timeout = timeout
        self.session = requests.Session()
        self.session.headers.update({
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-API-TOKEN": token,
            "X-Requested-With": "XMLHttpRequest",
        })

    def request(self, method: str, endpoint: str, **kwargs) -> dict:
        """One entry point: returns {ok, status, data, error}, never raises."""
        if not self.token:
            return {"ok": False, "status": 0, "data": None,
                    "error": "INVOICENINJA_TOKEN not configured"}
        url = f"{self.base_url}/api/v1/{endpoint.lstrip('/')}"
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

    @staticmethod
    def extract_id(data) -> str | None:
        """v5 wraps single records as {'data': {...}}."""
        if isinstance(data, dict):
            inner = data.get("data", data)
            if isinstance(inner, dict):
                return inner.get("id")
        return None

    # ------------------------------------------------------------ resources
    def create_client(self, payload: dict) -> dict:
        return self.request("POST", "clients", json=payload)

    def create_invoice(self, payload: dict) -> dict:
        return self.request("POST", "invoices", json=payload)

    def create_payment(self, payload: dict) -> dict:
        return self.request("POST", "payments", json=payload)
