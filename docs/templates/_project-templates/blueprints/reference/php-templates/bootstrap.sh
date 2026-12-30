#!/usr/bin/env bash
# =============================================================================
# CINEHAUS Blueprint – project bootstrapper
#
# Creates a new, runnable project skeleton from docs/blueprint/templates/:
#   web (Apache + PHP) + db (MariaDB) core stack, migrations, design tokens,
#   smoke gate, CI pipeline, AGENT.md, ADR 0001 – with freshly generated secrets.
#
# Usage:
#   bash bootstrap.sh <target-dir> "<Project Name>" [slug]
# Example:
#   bash docs/blueprint/templates/bootstrap.sh ~/projekte/eventhaus "EVENTHAUS"
#
# Then:  cd <target-dir> && make up && make migrate && make test
#
# Safety: aborts if <target-dir> already exists (never overwrites files).
# Requirements: bash, sed, awk, openssl (docker + make only for the next steps).
# =============================================================================
set -euo pipefail

TPL="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

die()  { printf '[bootstrap] ERROR: %s\n' "$*" >&2; exit 1; }
info() { printf '[bootstrap] %s\n' "$*"; }

[ "$#" -ge 2 ] || die "usage: bash bootstrap.sh <target-dir> \"<Project Name>\" [slug]"
TARGET="$1"
NAME="$2"
SLUG="${3:-$(printf '%s' "$NAME" | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9]+/_/g; s/^_+|_+$//g')}"

[ -n "$SLUG" ] || die "could not derive a slug from '$NAME' – pass it as 3rd argument"
printf '%s' "$SLUG" | grep -Eq '^[a-z][a-z0-9_]{1,30}$' \
    || die "slug '$SLUG' must match ^[a-z][a-z0-9_]{1,30}$ (used for DB names and containers)"
[ ! -e "$TARGET" ] || die "target '$TARGET' already exists – choose a new directory"
command -v openssl >/dev/null 2>&1 || die "openssl is required to generate secrets"

for f in editorconfig gitignore env.template docker-compose.yml Dockerfile vhost.conf php.ini \
         phpcs.xml.dist ruff.toml ci.yml Makefile core/bootstrap.php core/integrations.php \
         core/index.php core/migrate.php core/0001_init.sql core/tokens.css core/smoke.sh; do
    [ -f "$TPL/$f" ] || die "template missing: $TPL/$f"
done

info "creating '$NAME' (slug: $SLUG) in $TARGET"

# --- 1) directory tree -----------------------------------------------------------
mkdir -p "$TARGET"
cd "$TARGET"
mkdir -p \
    app/public/assets/css app/public/assets/js app/public/assets/fonts app/public/assets/img/icons \
    app/src app/pages app/views dev_and_test/tes_seed app/tools \
    database/migrations database/seeds \
    docker/app docker/dev \
    tests/unit tests/e2e tools \
    .github/workflows \
    docs/adr docs/requirements/backlog docs/requirements/done docs/runbooks

# --- 2) copy templates (renaming dot-files) ------------------------------------
cp "$TPL/editorconfig"            .editorconfig
cp "$TPL/gitignore"               .gitignore
cp "$TPL/env.template"            .env.example
cp "$TPL/phpcs.xml.dist"          phpcs.xml.dist
cp "$TPL/ruff.toml"               ruff.toml
cp "$TPL/Makefile"                Makefile
cp "$TPL/ci.yml"                  .github/workflows/ci.yml
cp "$TPL/Dockerfile"              docker/app/Dockerfile
cp "$TPL/vhost.conf"              docker/app/vhost.conf
cp "$TPL/php.ini"                 docker/app/php-dev.ini
cp "$TPL/docker-compose.yml"      docker/dev/docker-compose.yml
cp "$TPL/core/bootstrap.php"      app/src/bootstrap.php
cp "$TPL/core/integrations.php"   app/src/integrations.php
cp "$TPL/core/index.php"          app/public/index.php
cp "$TPL/core/migrate.php"        dev_and_test/tes_seed/migrate.php
cp "$TPL/core/0001_init.sql"      database/migrations/0001_init.sql
cp "$TPL/core/tokens.css"         app/public/assets/css/tokens.css
cp "$TPL/core/smoke.sh"           tests/e2e/smoke.sh
chmod +x tests/e2e/smoke.sh

# --- 3) integration flags (all OFF = core only) -------------------------------
cat > docker/dev/integrations.example.json <<'JSON'
{
  "version": 1,
  "flags": {
    "llm": false,
    "mail": false,
    "payment": false,
    "ldap": false
  }
}
JSON
cp docker/dev/integrations.example.json docker/dev/integrations.json

# --- 4) minimal app: pages + views ---------------------------------------------
cat > app/pages/home.php <<'PHP'
<?php

declare(strict_types=1);

$tagline = 'Core stack is running.';
try {
    $tagline = setting('site_tagline', $tagline);
} catch (PDOException) {
    $tagline .= ' (database not reachable)';
}
?>
<section class="app-hero">
    <p class="app-kicker">__PROJECT_NAME__</p>
    <h1 class="app-title">Welcome</h1>
    <p class="app-muted"><?= e($tagline) ?></p>
    <p>
        <a class="app-btn app-btn--primary" href="<?= e(url('health')) ?>">Health check</a>
    </p>
</section>
PHP

cat > app/pages/health.php <<'PHP'
<?php

declare(strict_types=1);

$checks = ['php' => PHP_VERSION, 'db' => 'down', 'migrations' => 0];
$status = 503;
try {
    $db = pdo();
    $checks['db'] = 'up';
    $status = 200;
    $checks['migrations'] = (int)$db->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
} catch (PDOException) {
    // db down -> 503; db up but not migrated -> 200 with migrations = 0
}
$integrations = [];
foreach (APP_INTEGRATIONS as $name) {
    $integrations[$name] = integration_source($name);
}
json_out($status, [
    'status'       => $status === 200 ? 'ok' : 'degraded',
    'checks'       => $checks,
    'integrations' => $integrations,
    'time'         => date('c'),
]);
PHP

cat > app/views/layout_header.php <<'PHP'
<?php

declare(strict_types=1);

$nav = ['home' => 'Home'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? '__PROJECT_NAME__') ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <script type="module" src="/assets/js/app.js"></script>
</head>
<body>
<a class="app-skip" href="#content">Skip to content</a>
<header class="app-header">
    <nav class="app-nav" aria-label="Main navigation">
        <a class="app-nav__brand" href="<?= e(url('home')) ?>">__PROJECT_NAME__</a>
        <ul class="app-nav__list">
            <?php foreach ($nav as $target => $label) : ?>
                <li>
                    <a class="app-nav__link<?= ($active ?? '') === $target ? ' is-active' : '' ?>"
                       href="<?= e(url($target)) ?>"
                       <?= ($active ?? '') === $target ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <button class="app-btn app-btn--small" type="button" data-theme-toggle>Theme</button>
    </nav>
</header>
<main class="app-container" id="content">
PHP

cat > app/views/layout_footer.php <<'PHP'
<?php

declare(strict_types=1);

?>
</main>
<footer class="app-footer">
    <small>&copy; <?= e(date('Y')) ?> __PROJECT_NAME__ · built from the CINEHAUS blueprint</small>
</footer>
</body>
</html>
PHP

# --- 5) CSS + JS (tokens only, no inline styles -> strict CSP works) ----------
cat > app/public/assets/css/app.css <<'CSS'
/* Entry stylesheet – order matters: tokens → base → components */
@import url("tokens.css");
@import url("base.css");
@import url("components.css");
CSS

cat > app/public/assets/css/base.css <<'CSS'
*, *::before, *::after { box-sizing: border-box; }
html { height: 100%; }
body {
  margin: 0;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  font-family: var(--app-font);
  font-size: var(--app-font-size);
  line-height: var(--app-line-height);
  color: var(--app-color-text);
  background: var(--app-color-bg);
}
main { flex: 1 0 auto; }
h1, h2, h3 { line-height: 1.2; margin: 0 0 var(--app-space-3); }
a { color: var(--app-color-accent-soft); }
img { max-width: 100%; height: auto; }
:focus-visible { outline: none; box-shadow: var(--app-focus-ring); border-radius: var(--app-radius-sm); }
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
}
CSS

cat > app/public/assets/css/components.css <<'CSS'
/* Components use tokens ONLY – no hex values in this file. */
.app-container { width: min(var(--app-container), 100% - 2 * var(--app-space-3)); margin-inline: auto; padding-block: var(--app-space-4); }
.app-stack { display: flex; flex-direction: column; gap: var(--app-space-3); }
.app-skip { position: absolute; left: -9999px; top: var(--app-space-2); z-index: var(--app-z-toast); padding: var(--app-space-2) var(--app-space-3); background: var(--app-color-accent); color: var(--app-color-on-accent); border-radius: var(--app-radius-sm); }
.app-skip:focus { left: var(--app-space-2); }
.app-header { position: sticky; top: 0; z-index: var(--app-z-nav); background: var(--app-color-surface); border-bottom: 1px solid var(--app-color-line); }
.app-nav { display: flex; flex-wrap: wrap; align-items: center; gap: var(--app-space-3); padding: var(--app-space-2) var(--app-space-3); }
.app-nav__brand { font-weight: 700; color: var(--app-color-text); text-decoration: none; }
.app-nav__list { display: flex; gap: var(--app-space-1); list-style: none; margin: 0 auto 0 0; padding: 0; }
.app-nav__link { display: inline-block; padding: var(--app-space-2) var(--app-space-3); border-radius: var(--app-radius-pill); color: var(--app-color-text); text-decoration: none; }
.app-nav__link:hover { background: var(--app-color-surface-2); }
.app-nav__link.is-active { background: var(--app-color-accent); color: var(--app-color-on-accent); }
.app-hero { padding: var(--app-space-5) var(--app-space-4); background: var(--app-color-surface); border: 1px solid var(--app-color-line); border-radius: var(--app-radius-lg); box-shadow: var(--app-shadow-1); }
.app-kicker { margin: 0 0 var(--app-space-2); font-size: var(--app-font-size-sm); letter-spacing: 0.08em; text-transform: uppercase; color: var(--app-color-accent-soft); }
.app-title { font-size: var(--app-font-size-xl); }
.app-muted { color: var(--app-color-muted); }
.app-btn { display: inline-block; padding: var(--app-space-2) var(--app-space-4); font: inherit; color: var(--app-color-text); background: var(--app-color-surface-2); border: 1px solid var(--app-color-line); border-radius: var(--app-radius-pill); cursor: pointer; text-decoration: none; transition: background var(--app-duration) var(--app-easing); }
.app-btn:hover { background: var(--app-color-surface-hover); }
.app-btn--primary { background: var(--app-color-accent); border-color: var(--app-color-accent); color: var(--app-color-on-accent); }
.app-btn--primary:hover { background: var(--app-color-accent-strong); }
.app-btn--small { padding: var(--app-space-1) var(--app-space-3); font-size: var(--app-font-size-sm); }
.app-footer { padding: var(--app-space-3); text-align: center; color: var(--app-color-muted); border-top: 1px solid var(--app-color-line); }
CSS

cat > app/public/assets/js/app.js <<'JS'
/**
 * app.js – ES-module entry (no bundler). Pattern: export function xInit(root = document).
 */
export function themeInit(root = document) {
    const button = root.querySelector('[data-theme-toggle]');
    const html = document.documentElement;
    const stored = localStorage.getItem('app-theme');
    if (stored === 'light' || stored === 'dark') {
        html.dataset.theme = stored;
    }
    button?.addEventListener('click', () => {
        const current = html.dataset.theme
            ?? (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        const next = current === 'light' ? 'dark' : 'light';
        html.dataset.theme = next;
        localStorage.setItem('app-theme', next);
    });
}

themeInit();
JS

# --- 6) project documents ---------------------------------------------------------
cat > README.md <<'MD'
# __PROJECT_NAME__

Bootstrapped from the CINEHAUS blueprint (core: Apache + PHP + MariaDB, no build step).

## Quickstart

```bash
make up        # build + start web and db, waits until healthy
make migrate   # apply database/migrations/*.sql, create DML-only app user
make test      # smoke / core-only gate
```

App: http://localhost:8081 · Health: http://localhost:8081/index.php?page=health ·
phpMyAdmin (optional): `docker compose --env-file .env -f docker/dev/docker-compose.yml --profile tools up -d` → http://localhost:8082

## Structure

`app/public` (only web root) · `app/src` (bootstrap, integrations) · `app/pages` (one file per route) ·
`app/views` (layout) · `dev_and_test/tes_seed` (migrate, cron) · `database/migrations` · `docker/` · `tests/` · `docs/`

Secrets live only in `.env` (generated, gitignored). See `AGENT.md` for conventions.
MD

cat > AGENT.md <<'MD'
# AGENT.md – guide for AI coding agents and humans

## Stack
PHP (Apache, mod_php) + MariaDB 11.4, no framework, no runtime dependencies, no CDN, no build step.
Core = web + db and must always run. Integrations (llm, mail, payment, ldap) are optional and OFF by default.

## Commands
- `make up` / `make down` / `make reset` – dev stack
- `make migrate` – apply new files in `database/migrations/` (never edit an applied file)
- `make test` – smoke gate (`tests/e2e/smoke.sh`)
- `make lint` – php -l, bash -n, ruff

## Conventions
1. Every PHP file starts with `declare(strict_types=1);`. English identifiers everywhere.
2. New route: add a case to `enum Route` in `app/public/index.php` + `app/pages/<value>.php` + a smoke check.
3. DB access only via `pdo()` with prepared statements. Output only via `e()`.
4. POST forms: hidden `csrf_token` + `csrf_verify()`. State changes: `audit()`.
5. Schema change = new file `database/migrations/NNNN_<topic>.sql`.
6. External services: client returns `{ok, data, error}`, starts with `integration_guard('<name>')`, never throws.
7. Styling: only variables from `assets/css/tokens.css`; no inline `style=""`, no inline scripts (strict CSP).
8. Secrets only in `.env` (gitignored). Never in code, SQL, docs or tests.

## Definition of done
php -l clean · smoke gate green · CI green · docs/CHANGELOG updated · no secrets in the diff.
MD

cat > CHANGELOG.md <<'MD'
# Changelog

All notable changes are documented here (format: Keep a Changelog, versioning: SemVer).

## [Unreleased]

### Added
- Project skeleton from the CINEHAUS blueprint: core stack, migrations, design tokens, smoke gate, CI.
MD

cat > docs/README.md <<'MD'
# Documentation index

| Folder | Content |
|---|---|
| `adr/` | Architecture Decision Records (one decision per file) |
| `requirements/backlog/` | requirements not implemented yet |
| `requirements/done/` | implemented requirements incl. acceptance criteria |
| `runbooks/` | operations: setup, backup/restore, incidents |
MD

cat > docs/adr/0001-core-first.md <<'MD'
# ADR 0001 – Core first, integrations optional

- Status: accepted
- Context: In the reference project (AI_CINEHAUS_Cinemasystem) missing optional services (LDAP, mail, simulators,
  LLM) repeatedly broke the development environment until core and integrations were decoupled.
- Decision: The core (web + db) must run alone. Every integration is behind a flag
  (`app/src/integrations.php`), default OFF, and its client returns `{ok, data, error}` without a
  network call while switched off.
- Consequences: `make test` (core-only smoke gate) must stay green with all flags OFF. New
  integrations need a flag, a fallback/degradation path and an entry in `.env.example`.
MD

cat > docs/runbooks/setup.md <<'MD'
# Runbook – local setup

1. `make up` – builds the image, starts web + db, waits for healthchecks.
2. `make migrate` – applies migrations as root and (re)creates the DML-only application user.
3. `make test` – smoke gate must report FAIL=0.
4. Troubleshooting: `make logs`, `make ps`; reset everything with `make reset` (deletes volumes).
MD

# --- 7) substitute placeholders (name may contain sed-special characters) ------
sed_escape() { printf '%s' "$1" | sed -e 's/[\\&|]/\\&/g'; }
NAME_ESC="$(sed_escape "$NAME")"
SLUG_ESC="$(sed_escape "$SLUG")"
grep -rlE '__PROJECT_(NAME|SLUG)__' . | while IFS= read -r file; do
    sed -i -e "s|__PROJECT_NAME__|${NAME_ESC}|g" -e "s|__PROJECT_SLUG__|${SLUG_ESC}|g" "$file"
done

# --- 8) .env with freshly generated secrets -------------------------------------
# APP_DB_PASS and PMA_PASS share one value (phpMyAdmin logs in as the app user).
DB_PASS="$(openssl rand -hex 24)"
umask 077
while IFS= read -r line || [ -n "$line" ]; do
    case "$line" in
        APP_DB_PASS=__GENERATED__ | PMA_PASS=__GENERATED__)
            printf '%s\n' "${line%%=*}=${DB_PASS}" ;;
        *=__GENERATED__)
            printf '%s\n' "${line%%=*}=$(openssl rand -hex 32)" ;;
        *)
            printf '%s\n' "$line" ;;
    esac
done < .env.example > .env
umask 022

if grep -q '__GENERATED__' .env; then
    die ".env still contains __GENERATED__ placeholders"
fi
if grep -rqE '__PROJECT_(NAME|SLUG)__' .; then
    die "unreplaced project placeholders left in the skeleton"
fi

# --- 9) summary --------------------------------------------------------------------
FILES="$(find . -type f | wc -l | tr -d ' ')"
info "done: ${FILES} files created in $(pwd)"
cat <<EOF

Next steps:
  cd "$(pwd)"
  make up         # build + start web + db (waits for healthy)
  make migrate    # apply database/migrations, create DML-only app user
  make test       # smoke gate -> expect FAIL=0
  git init && git add . && git commit -m "chore: bootstrap from CINEHAUS blueprint"

Check before the first push:
  git ls-files | grep -E '(^|/)\.env$'   # must print nothing
  git check-ignore -v .env               # must print the matching .gitignore rule

App:    http://localhost:8081
Health: http://localhost:8081/index.php?page=health
EOF
