//! Minimal loopback HTTP client for simulator probes and event POSTs (Rev. 86).
//!
//! Plain http:// only (simulators + dev ports are loopback). No TLS needed.

use std::io::{Read, Write};
use std::net::{TcpStream, ToSocketAddrs};
use std::time::Duration;

fn parse_http(url: &str) -> Option<(String, u16, String)> {
    let rest = url.strip_prefix("http://")?;
    let (hostport, path) = match rest.find('/') {
        Some(i) => (&rest[..i], &rest[i..]),
        None => (rest, "/"),
    };
    let (host, port) = match hostport.rsplit_once(':') {
        Some((h, p)) => (h.to_string(), p.parse::<u16>().ok()?),
        None => (hostport.to_string(), 80),
    };
    if host.is_empty() {
        return None;
    }
    Some((host, port, path.to_string()))
}

fn connect(host: &str, port: u16, timeout: Duration) -> Option<TcpStream> {
    let addr = (host, port).to_socket_addrs().ok()?.next()?;
    let sock = TcpStream::connect_timeout(&addr, timeout).ok()?;
    let _ = sock.set_read_timeout(Some(timeout));
    let _ = sock.set_write_timeout(Some(timeout));
    Some(sock)
}

/// GET probe — True when the server answers with any HTTP response.
pub fn probe_url(url: &str, timeout: Duration) -> bool {
    let Some((host, port, path)) = parse_http(url) else {
        return false;
    };
    let Some(mut sock) = connect(&host, port, timeout) else {
        return false;
    };
    let request = format!("GET {path} HTTP/1.1\r\nHost: {host}\r\nConnection: close\r\n\r\n");
    if sock.write_all(request.as_bytes()).is_err() {
        return false;
    }
    let mut buf = [0u8; 32];
    matches!(sock.read(&mut buf), Ok(n) if n > 0)
}

/// POST a JSON body — returns (ok, "HTTP <code>" | error text).
pub fn post_json(
    base: &str,
    path: &str,
    payload: &serde_json::Value,
    timeout: Duration,
) -> (bool, String) {
    let full = format!("{}{}", base.trim_end_matches('/'), path);
    let Some((host, port, full_path)) = parse_http(&full) else {
        return (false, format!("invalid url: {full}"));
    };
    let Some(mut sock) = connect(&host, port, timeout) else {
        return (false, format!("connect failed: {host}:{port}"));
    };
    let body = payload.to_string();
    let request = format!(
        "POST {full_path} HTTP/1.1\r\nHost: {host}\r\nContent-Type: application/json\r\nContent-Length: {}\r\nConnection: close\r\n\r\n{body}",
        body.len()
    );
    if sock.write_all(request.as_bytes()).is_err() {
        return (false, "write failed".into());
    }
    let mut response = String::new();
    let _ = sock.read_to_string(&mut response);
    let code = response
        .lines()
        .next()
        .and_then(|line| line.split_whitespace().nth(1))
        .unwrap_or("?")
        .to_string();
    (true, format!("HTTP {code}"))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn parse_http_handles_host_port_path() {
        assert_eq!(
            parse_http("http://127.0.0.1:9025/event"),
            Some(("127.0.0.1".into(), 9025, "/event".into()))
        );
        assert_eq!(
            parse_http("http://localhost/state"),
            Some(("localhost".into(), 80, "/state".into()))
        );
        assert_eq!(parse_http("https://example.com"), None);
        assert_eq!(parse_http("nonsense"), None);
    }
}
