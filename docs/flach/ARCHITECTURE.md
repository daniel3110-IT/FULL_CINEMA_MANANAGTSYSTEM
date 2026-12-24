# Architecture (C4 · Mermaid)

## 1. C4 Level 1 – System context

```mermaid
C4Context
  title CINEHAUS – System Context (flagship MTZ Sulzbach)
  Person(visitor, "Visitor", "Browses program, books seats")
  Person(guest, "Cinephile (Rhein-Main)", "Catchment: Frankfurt West, Hochtaunuskreis")
  Person(staff, "Staff / Management", "Screening plan, POS, admin")
  System(cin, "CINEHAUS Web App", "PHP 8.3 + MariaDB, custom design system")
  SystemDb(db, "MariaDB", "cinehausdb (single schema file)")
  System_Ext(llm, "LLM Provider", "LM Studio :1234 / Ollama :11434 / cloud")
  System_Ext(img, "Image Generation", "ComfyUI/A1111 local, Pollinations, SVG fallback")
  System_Ext(nc, "Nextcloud", "Asset collaboration (dev stack)")
  System_Ext(pay, "Payments", "PayPal/Stripe/CC – simulation in dev")

  Rel(visitor, cin, "Books tickets", "HTTPS")
  Rel(guest, cin, "Program & FAQ", "HTTPS")
  Rel(staff, cin, "Admin panel", "HTTPS + role mgmt")
  Rel(cin, db, "SQL (PDO, DML-only user)")
  Rel(cin, llm, "Chat completions", "OpenAI-compatible")
  Rel(cin, img, "Image generation", "txt2img / images API")
  Rel(cin, pay, "Charges", "Gateway or simulation")
  Rel(staff, nc, "Documents", "Web UI")
```

## 2. C4 Level 2 – Containers (dev topology)

```mermaid
C4Container
  title Containers – hybrid LAMP + Docker dev environment
  Container(web, "Apache 2.4 + PHP 8.3", "mod_php, cinema app + REST API + AI endpoints")
  ContainerDb(mariadb, "MariaDB 11.4", "Auto-import cinehausdb.sql on first boot")
  Container(pma, "phpMyAdmin", "DB web UI (profile: tools)")
  Container(nc, "Nextcloud 29", "Profile: nextcloud, port 8080")
  ContainerHost(host, "Ubuntu host", "LM Studio :1234, Ollama :11434, A1111 :7860, ComfyUI :8188, LAMP :80")

  Rel(web, mariadb, "127.0.0.1/db:3306")
  Rel(pma, mariadb, "db:3306")
  Rel(nc, mariadb, "nextcloud_db")
  Rel(web, host, "host.docker.internal:1234/11434/7860/8188", "LLM + image bridges")
```

## 3. Data flow – booking with AI assistance

```mermaid
sequenceDiagram
  participant U as Visitor
  participant W as Web (PHP)
  participant L as LlmBridge
  participant P as LM Studio/Ollama/Cloud
  participant D as MariaDB
  U->>W: "Tonight, IMAX, 2 seats?"
  W->>L: chat(messages, context=booking)
  L->>P: /chat/completions (fallback chain)
  P-->>L: recommendation text
  W->>D: query showings/seats (prepared stmt)
  W-->>U: reply + live seat map
  U->>W: POST /bookings (hold seats 5 min)
  W->>D: INSERT booking + seats (TX)
  W-->>U: B-YYYY-##### + QR + PDF
```

## 4. Layering & conventions

- **Includes layer:** `db.php` (PDO), `config.php` (env loader), `security.php`,
  `ai.php` (admin-configured AI), **new:** `llm_bridge.php` (provider chain),
  **new:** `image_bridge.php` (image provider chain + SVG fallback).
- **API layer:** `api/index.php` (v1, frozen) · `api/ai.php` (concierge) ·
  `api/v2/` (target, OpenAPI `docs/openapi/cinehaus-api-v2.yaml`).
- **Tools/CLI:** `cli/seed_all.php`, `tools/generate_ai_images.php` (new),
  existing `icon_generator.php` / `generate_content_images.php`.
- **Frontend:** semantic HTML5, `ch-*` design system, BEM for new components,
  ES modules without bundler, no CDNs.

## 5. ADRs (selected)

| ADR | Decision | Status |
|-----|----------|--------|
| ADR-01 | Single SQL file `cinehausdb.sql` (no per-rev migrations) | Rev. 30, active |
| ADR-02 | Secrets: env vars / project `.env` only; DB stores env-var NAMES | Rev. 19, active |
| ADR-03 | No framework; own router + design system | active |
| ADR-04 | DB identifiers stay German (v1); English mapping is logical only | Rev. 30, active |
| ADR-IMG-1 | Image chain: A1111 → ComfyUI → Pollinations → SVG placeholder | Rev. 32, new |
| ADR-LLM-1 | LLM chain: explicit URL → LM Studio → Ollama → cloud | Rev. 32, new |
| ADR-DEV-1 | Mailcow never merged into project compose (Rev. 49: komplett entfernt) | Rev. 32, closed |