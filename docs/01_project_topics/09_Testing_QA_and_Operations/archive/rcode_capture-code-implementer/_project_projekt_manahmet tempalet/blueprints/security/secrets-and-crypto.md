<!-- tier: all | deps: - | load-when: always | acceptance: secret-scan exit 0; no secret outside store; AEAD only -->

# Blueprint — Secrets & Cryptography

> **Problem it solves:** `.env` committed to git, inline-comment `.gitignore` that
> silently failed, AES-CBC without a MAC, default compose passwords. These were real
> incidents in the source project. **Rule:** secrets only from the environment or an
> encrypted store — and prove it with an automated scan.

## 1. Secret sources (in order of preference)

1. **Environment variables** injected at runtime (12-factor).
2. **Encrypted store** in the DB/secret manager (AEAD-encrypted, key from env).
3. **Never:** in code, in git, in images, in logs, in error messages.

## 2. `.gitignore` — correct, no inline comments

```
# Secrets
.env
.env.*
!.env.example
*.pem
*.key
id_rsa*
```
- **No inline comments on the same line as a pattern** — they break the pattern
  (this exact bug let `.env` reach git). Comments go on their own line.
- Verify with `git check-ignore -v .env .env.prod` → all must be ignored.

## 3. Secret scanning (mandatory)
- Pre-commit hook: `gitleaks protect --staged` (or equivalent).
- CI step: full-history scan; build fails on any finding.
- If a secret ever leaked: **rotate it**, purge from history, assume compromise.

## 4. Cryptography

| Need | Use | Never |
|---|---|---|
| Password | argon2id | MD5/SHA/plain |
| Symmetric encryption | **AEAD** (AES-256-GCM or libsodium secretbox) | AES-CBC without MAC |
| Random tokens | CSPRNG, ≥ 128 bits | `rand()`/time-based |
| Hashing integrity | HMAC-SHA256 | bare hash for auth |

- AEAD binds ciphertext to a nonce + tag; refuse to store if the key is missing
  (no "base64 fallback without key").

## 5. Compose / deployment
- All secrets **required** via `${VAR:?}` — no `${VAR:-default}` fallbacks.
- No default/placeholder passwords anywhere (also a security issue).
- DB port not published; bind admin surfaces to loopback/reverse-proxy with TLS.

## 6. Tokens in transit
- Never in query strings (they leak to access logs). Use headers
  (`Authorization: Bearer` / `X-API-Token`).

## 7. Acceptance
- [ ] `git check-ignore` confirms `.env*` ignored; `.env.example` is **not** ignored.
- [ ] Secret-scan (pre-commit + CI) exits 0.
- [ ] Only argon2id + AEAD used; no fallback without key.
- [ ] Compose uses `${VAR:?}`; no default passwords.
- [ ] API tokens only in headers, never query params.
- [ ] Rotation runbook exists for every secret.
