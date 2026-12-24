<!-- tier: opt,T2,T3,T4 | deps: - | load-when: app has optional external services | acceptance: core-only gate passes with integrations OFF -->

# Blueprint — Core / Integration Decoupling

> **Problem it solves:** optional services (LDAP, mail, payment, LLM, Nextcloud,
> simulators) take down the whole app when they are missing. Learned the hard way:
> integration decoupling was retrofitted late in the source project.
> **Rule:** the app + database must always run alone. Everything else is a flag,
> **default OFF**.

## 1. The pattern

```
core (web + db)  ── always on ──▶ must return 200 with integrations OFF
   └─ integration_guard('name') ──▶ returns enabled? or a safe default
       └─ flag resolver: config-json → env → DEFAULT OFF
           └─ client (never throws) → {ok, data, error}
```

## 2. Flag resolution

Resolve in this order, first match wins:
1. Local config file (e.g. `integrations.json`) — developer override.
2. Environment variables (e.g. `APP_INTEGRATION_LDAP=1`).
3. **Default: OFF.**

```text
integration_enabled(name):
    cfg := read_json("integrations.json")[name]
    if cfg is bool: return cfg
    env := getenv("APP_INTEGRATION_" + upper(name))
    if env != "": return env in ["1","true","on"]
    return false
```

## 3. Guard every optional call

```
integration_guard(name) -> enabled?boolean
```

Call it **before** contacting any optional service. If disabled, the feature must
render its "unavailable" state, not crash.

## 4. Clients never throw

Every integration client returns a structured result and must not raise:

```
client.call(...) -> { ok: boolean, data: mixed, error: string }
```
- Timeout **≤ 5 s**; retries with backoff (bounded); circuit-breaker for repeated failure.
- On failure: `{ok:false, error:"…"}` — the caller degrades gracefully.

## 5. Graceful degradation matrix

| Integration | OFF / down behaviour |
|---|---|
| LDAP auth | fall back to local auth (or show "SSO unavailable") |
| Mail | write to an outbox table; send later |
| Payment | use offline mode (status `pending`) |
| LLM/chat | hide the chat widget; disable AI buttons |
| Groupware/Nextcloud | hide the panel; no 5xx |
| Simulators | disabled in prod; enabled only in dev/test |

## 6. Keep separate lifecycles separate
Mail/groupware/IAM servers with their own upgrade cycle must **not** be merged into
the app compose. Reference them as external endpoints behind a flag.

## 7. Acceptance
- [ ] **Core-only gate**: with all integration flags OFF, the app serves 200 on core routes and shows no 5xx.
- [ ] Every optional call is guarded by `integration_guard`.
- [ ] Every client returns `{ok,data,error}` and never throws.
- [ ] Timeouts ≤ 5 s; failure path tested.
- [ ] A degradation behaviour is defined for each integration.
