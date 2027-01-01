#!/usr/bin/env python3
"""Hand-rolled Chrome DevTools Protocol client - stdlib only (RFC6455 websocket)."""
from __future__ import annotations

import base64
import json
import os
import socket
import struct
import time
import urllib.request
from urllib.parse import urlparse


class WebSocket:
    """Minimal RFC6455 client websocket (client-to-server masking)."""

    def __init__(self, ws_url: str, timeout: float = 30.0):
        u = urlparse(ws_url)
        host, port = u.hostname, u.port or 80
        self.sock = socket.create_connection((host, port), timeout=timeout)
        self.sock.settimeout(timeout)
        key = base64.b64encode(os.urandom(16)).decode()
        path = u.path + (("?" + u.query) if u.query else "")
        req = (
            f"GET {path} HTTP/1.1\r\nHost: {host}:{port}\r\n"
            f"Upgrade: websocket\r\nConnection: Upgrade\r\n"
            f"Sec-WebSocket-Key: {key}\r\nSec-WebSocket-Version: 13\r\n\r\n"
        )
        self.sock.sendall(req.encode())
        resp = b""
        while b"\r\n\r\n" not in resp:
            chunk = self.sock.recv(4096)
            if not chunk:
                raise ConnectionError("ws handshake failed")
            resp += chunk
        if b"101" not in resp.split(b"\r\n", 1)[0]:
            raise ConnectionError("ws upgrade rejected: " + resp[:120].decode(errors="ignore"))
        self._buf = resp.split(b"\r\n\r\n", 1)[1]

    def _recv_exact(self, n: int) -> bytes:
        data = self._buf[:n]
        self._buf = self._buf[len(data):]
        while len(data) < n:
            chunk = self.sock.recv(min(65536, n - len(data)))
            if not chunk:
                raise ConnectionError("ws closed")
            data += chunk
        return data

    def send(self, text: str) -> None:
        payload = text.encode()
        header = bytearray([0x81])
        n = len(payload)
        mask = os.urandom(4)
        if n < 126:
            header.append(0x80 | n)
        elif n < 65536:
            header.append(0x80 | 126)
            header += struct.pack(">H", n)
        else:
            header.append(0x80 | 127)
            header += struct.pack(">Q", n)
        header += mask
        masked = bytes(b ^ mask[i % 4] for i, b in enumerate(payload))
        self.sock.sendall(bytes(header) + masked)

    def recv(self) -> str:
        parts = []
        while True:
            b1, b2 = self._recv_exact(2)
            fin, opcode = b1 & 0x80, b1 & 0x0F
            ln = b2 & 0x7F
            if ln == 126:
                ln = struct.unpack(">H", self._recv_exact(2))[0]
            elif ln == 127:
                ln = struct.unpack(">Q", self._recv_exact(8))[0]
            masked = b2 & 0x80
            mask = self._recv_exact(4) if masked else None
            payload = self._recv_exact(ln)
            if mask:
                payload = bytes(b ^ mask[i % 4] for i, b in enumerate(payload))
            if opcode == 0x9:
                self._send_pong(payload)
                continue
            if opcode == 0x8:
                raise ConnectionError("ws close frame")
            parts.append(payload)
            if fin:
                return b"".join(parts).decode("utf-8", "ignore")

    def _send_pong(self, payload: bytes) -> None:
        mask = os.urandom(4)
        header = bytes([0x8A, 0x80 | len(payload)]) + mask
        self.sock.sendall(header + bytes(b ^ mask[i % 4] for i, b in enumerate(payload)))

    def close(self) -> None:
        try:
            self.sock.close()
        except OSError:
            pass


class CDP:
    """Browser-level CDP connection with target management (flatten mode)."""

    def __init__(self, base: str = "http://127.0.0.1:9333"):
        self.base = base.rstrip("/")
        info = json.loads(urllib.request.urlopen(self.base + "/json/version", timeout=10).read())
        self.ws = WebSocket(info["webSocketDebuggerUrl"], timeout=60)
        self._id = 0
        self.event_buffer: list[dict] = []

    def cmd(self, method: str, params: dict | None = None, session: str | None = None,
            timeout: float = 45.0) -> dict:
        self._id += 1
        msg = {"id": self._id, "method": method, "params": params or {}}
        if session:
            msg["sessionId"] = session
        self.ws.send(json.dumps(msg))
        deadline = time.time() + timeout
        while time.time() < deadline:
            data = json.loads(self.ws.recv())
            if data.get("id") == self._id:
                if "error" in data:
                    raise RuntimeError(f"CDP {method}: {data['error']}")
                return data.get("result", {})
            self.event_buffer.append(data)
        raise TimeoutError(f"CDP {method} timeout")

    def take_events(self, session: str | None = None) -> list[dict]:
        """Return + remove buffered events (optionally filtered by session)."""
        if session is None:
            out = list(self.event_buffer)
            self.event_buffer = []
            return out
        out = [e for e in self.event_buffer if e.get("sessionId") == session]
        self.event_buffer = [e for e in self.event_buffer if e.get("sessionId") != session]
        return out

    def new_page(self) -> "Page":
        t = self.cmd("Target.createTarget", {"url": "about:blank"})
        tid = t["targetId"]
        a = self.cmd("Target.attachToTarget", {"targetId": tid, "flatten": True})
        return Page(self, tid, a["sessionId"])


class Page:
    """One attached target/session with convenience helpers."""

    def __init__(self, cdp: CDP, target_id: str, session: str):
        self.cdp = cdp
        self.target_id = target_id
        self.session = session
        self.events: list[dict] = []
        self.cmd("Page.enable")
        self.cmd("Runtime.enable")
        self.cmd("Network.enable")
        try:
            self.cmd("Log.enable")
        except RuntimeError:
            pass

    def cmd(self, method: str, params: dict | None = None, timeout: float = 45.0) -> dict:
        return self.cdp.cmd(method, params, session=self.session, timeout=timeout)

    def drain(self, max_msgs: int = 400) -> None:
        """Drain pending events: buffered ones + select-based socket reads."""
        import select as _select
        self.events.extend(self.cdp.take_events(self.session))
        for _ in range(max_msgs):
            try:
                r, _, _ = _select.select([self.cdp.ws.sock], [], [], 0.02)
            except (ValueError, OSError):
                break
            if not r:
                break
            try:
                data = self.cdp.ws.recv()
            except Exception:
                break
            try:
                self.events.append(json.loads(data))
            except ValueError:
                pass

    def _drain_buffered(self) -> None:
        self.events.extend(self.cdp.take_events(self.session))

    def navigate(self, url: str, timeout: float = 30.0, settle: float = 0.6) -> int:
        self.events.clear()
        self.cdp.take_events(self.session)  # drop stale buffered events
        r = self.cmd("Page.navigate", {"url": url}, timeout=timeout)
        if r.get("errorText"):
            return -2
        deadline = time.time() + timeout
        time.sleep(0.15)
        while time.time() < deadline:
            try:
                if self.evaluate("document.readyState") == "complete":
                    break
            except RuntimeError:
                pass
            time.sleep(0.2)
        if settle:
            time.sleep(settle)
        self.drain()
        return self.last_status()

    def last_status(self) -> int:
        status = -1
        for ev in self.events:
            if ev.get("method") == "Network.responseReceived":
                p = ev.get("params", {})
                is_doc = p.get("type") == "Document" or \
                    p.get("response", {}).get("mimeType", "").startswith("text/html")
                if is_doc:
                    status = int(p.get("response", {}).get("status", -1))
        return status

    def evaluate(self, expr: str, await_promise: bool = False, timeout: float = 30.0):
        r = self.cmd("Runtime.evaluate", {
            "expression": expr, "returnByValue": True, "awaitPromise": await_promise,
        }, timeout=timeout)
        res = r.get("result", {})
        if res.get("subtype") == "error":
            raise RuntimeError("JS error: " + str(res.get("description", ""))[:300])
        exc = r.get("exceptionDetails")
        if exc:
            raise RuntimeError("JS exception: " + str(exc)[:300])
        return res.get("value")

    def screenshot(self, path: str, full_page: bool = False) -> bool:
        params: dict = {"format": "png"}
        if full_page:
            try:
                m = self.cmd("Page.getLayoutMetrics")["cssContentSize"]
                w = min(int(m["width"]), 6000)
                h = min(int(m["height"]), 12000)
                params = {
                    "format": "png", "captureBeyondViewport": True,
                    "clip": {"x": 0, "y": 0, "width": w, "height": h, "scale": 1},
                }
            except Exception:
                params = {"format": "png", "captureBeyondViewport": True}
        try:
            data = self.cmd("Page.captureScreenshot", params, timeout=60)["data"]
            os.makedirs(os.path.dirname(path), exist_ok=True)
            with open(path, "wb") as fh:
                fh.write(base64.b64decode(data))
            return True
        except Exception as exc:  # noqa: BLE001
            print("screenshot failed:", path, exc, flush=True)
            return False

    def set_viewport(self, width: int, height: int, dpr: float = 1.0, touch: bool = False) -> None:
        self.cmd("Emulation.setDeviceMetricsOverride", {
            "width": width, "height": height, "deviceScaleFactor": dpr, "mobile": False,
        })
        try:
            self.cmd("Emulation.setTouchEmulationEnabled", {"enabled": touch})
        except RuntimeError:
            pass

    def set_cookie(self, name: str, value: str, domain: str, path: str = "/") -> None:
        self.cmd("Network.setCookie", {
            "name": name, "value": value, "domain": domain, "path": path,
        })

    def close(self) -> None:
        try:
            self.cdp.cmd("Target.closeTarget", {"targetId": self.target_id})
        except Exception:
            pass
