# Future Roadmap 04 — Integrations, IAM, ERP & Mail (F-103 … F-136)

> Part of the Phase I future roadmap (6 files, 200 specs) · 2026-12-30 · English only
> Scope: OpenLDAP, Authentik SSO, Nextcloud/Collabora, Dolibarr, Invoice Ninja, Stalwart, webhooks, devices
> Legend: Prio P1 next wave · P2 near-term · P3 later — Effort S (<1 slice) · M (1–2 slices) · L (epic)

| ID | Feature | Scope (1-line spec) | Area | Perm | Prio | Effort |
|---|---|---|---|---|---|---|
| F-103 | LDAP role sync dashboard | ou=roles ↔ RBAC mapping status, drift list, last sync | Mgmt IAM | iam.manage | P2 | M |
| F-104 | Group→permission editor | Visual mapping editor with dry-run impact preview | Mgmt IAM | iam.manage | P3 | M |
| F-105 | Authentik onboarding wizard | Guided OIDC app + provider + downstream provisioning | Mgmt SSO | sso.manage | P3 | M |
| F-106 | SSO telemetry monitor | Login success/failure rates, IdP latency, fallback usage | Mgmt SSO | sso.manage | P2 | S |
| F-107 | Nextcloud provisioning status | Team folders/groups provision state + re-run trigger | Mgmt NC | nextcloud.manage | P2 | S |
| F-108 | LDAP RO enforcement verifier | Automated write-refusal check for `svc_nextcloud` (CI gate) | Dev/Test | – | P1 | S |
| F-109 | Collabora templates | Ticket/report document templates editable in browser | Mgmt office | office.manage | P3 | M |
| F-110 | Dolibarr sync monitor | Product/stock sync state + manual resync per entity | Mgmt ERP | erp.manage | P1 | M |
| F-111 | Shop order mirror | Fanshop orders queued to Dolibarr with idempotency keys | Mgmt ERP | erp.manage | P2 | M |
| F-112 | Invoice Ninja sync monitor | Client/invoice sync state, failures, retry | Mgmt ERP | erp.manage | P1 | M |
| F-113 | Invoice trigger from booking | Completed booking → invoice draft (idempotent) | Mgmt ERP | erp.manage | P2 | M |
| F-114 | Stalwart mailbox lifecycle | Create/disable mailboxes on staff events, audit | Mgmt mail | mail.manage | P2 | M |
| F-115 | Transactional mail templates | Order/ticket/cancel mails; SMTP real vs mail sim switch | Mgmt mail | mail.manage | P1 | S |
| F-116 | Mail outbox inspector | List outbox/mail_outbox rows, resend, failure reasons | Mgmt mail | mail.manage | P1 | S |
| F-117 | Deliverability checklist | SPF/DKIM/DMARC hints per sending domain | Mgmt mail | mail.manage | P3 | S |
| F-118 | ERP cache health | `app/cache/dolibarr` TTL view + force invalidate | Mgmt ERP | erp.manage | P2 | S |
| F-119 | Integration flag manager UI | Safe editor for `integrations.json` with diff + restore | Mgmt system | system.manage | P1 | M |
| F-120 | Core-only contract gate | Tests proving app works with all integrations OFF (T3 gate) | Dev/Test | – | P1 | S |
| F-121 | SEPA export | SEPA XML from invoices/refunds with validation | Accounting | finance.manage | P3 | M |
| F-122 | DATEV export | DATEV pipeline through data bundle validator | Accounting | finance.manage | P3 | M |
| F-123 | Webhook key rotation | Signing key rotation with grace window | Mgmt API | api.manage | P3 | S |
| F-124 | CRM member sync | Dolibarr thirdparties ↔ members two-way sync | Mgmt ERP | erp.manage | P3 | L |
| F-125 | Payroll export | Monthly payroll export with role gate + audit | Mgmt staff | employees.manage | P3 | M |
| F-126 | Calendar sync | Nextcloud calendar events for screenings/events | Mgmt NC | nextcloud.manage | P3 | M |
| F-127 | Deck board sync | Staff boards (Nextcloud Deck) auto-updated for ops tasks | Mgmt NC | nextcloud.manage | P3 | M |
| F-128 | Talk integration toggle | Toggle + health for Talk/chat bridge | Mgmt SSO | sso.manage | P3 | S |
| F-129 | MQTT bus onboarding | Door/sensor events via mosquitto with ACLs | Infra | system.manage | P3 | M |
| F-130 | Hardware telemetry bridges | Projector thermals/lamps → admin dashboards | Mgmt infra | sim.manage | P3 | M |
| F-131 | Device API v2 | Pairing tokens with rotation + scoped reads | API | api.manage | P2 | M |
| F-132 | External portal registry audit | Access audit for `admin_portale`/`admin_saas_links` | Mgmt | system.manage | P3 | S |
| F-133 | SaaS link health checks | Periodic HTTP health for registered external links | Mgmt | system.manage | P3 | S |
| F-134 | Integration backup runbooks | Per-integration backup/restore runbook + drill | Infra | system.manage | P3 | S |
| F-135 | Credential doc automation | Drift check: credentials/*.md ↔ credentials.json ↔ LDAP | Dev/Test | – | P1 | S |
| F-136 | Multi-instance sync hub v2 | Registry-driven sync with reconcile reports | Infra | system.manage | P3 | L |

## Delivery guardrails
- Integration flags stay authoritative in `dev_and_test/docker_containers/integrations.json` (F-119 adds an editor but keeps the file contract).
- Core-only gate (F-120): the app must work with ALL integrations OFF — every integration client returns `['ok'=>bool,...]` and never throws.
- Credentials remain fictional dev fixtures under `dev_and_test/credentials/`; real secrets live only in `.env`.
- LDAP remains the single staff identity source (Rev. 87) — no local staff seeds return.




es könne nsche tal anstsh nexcloun, Dolibarr , Invoice Ninja eingeste sein oder kar kein (ahcn ich dei finkt n in pro ungenun gbeötigt) , (den btacht man oin prod unbenun shcn ich unbeging ldp, oder es it nut das ldap dor deisdaetn sen , ade dun ich in pdat shcreiben kannst (sichehet) (es ist alaktuell al in dev und ets modeusn