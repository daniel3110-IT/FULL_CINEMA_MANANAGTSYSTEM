# Installation: Local LAMP (multi-developer, no global `.env`)

Target: ONE Ubuntu notebook, host Apache2 + PHP 8.5 (mod_php) + MariaDB,
**plus** Docker – both stacks coexist. Hard rule: no secret ever goes into
`/etc/environment` or a global user profile.

## 1. Prerequisites

Automatisiert via `tools/install_lamp_ubuntu.sh` (Rev. 36: PHP 8.5). Manuell:

```bash
# PHP 8.5 gibt es erst im sury-PPA (ppa:ondrej/php):
sudo add-apt-repository -y ppa:ondrej/php && sudo apt update
sudo apt install apache2 mariadb-server libapache2-mod-php8.5 php8.5-cli \
  php8.5-mysql php8.5-curl php8.5-mbstring php8.5-xml php8.5-gd php8.5-zip \
  php8.5-intl php8.5-ldap
sudo a2enmod rewrite headers deflate
# imagick: apt-Variante falls vorhanden, sonst PECL (php8.5-dev + build-essential)
sudo apt install php8.5-imagick || (sudo apt install php8.5-dev build-essential \
  libmagickwand-dev && sudo pecl install imagick && sudo phpenmod imagick)
```

## 2. Database (once)

```bash
sudo mariadb < app/sql/cinehausdb.sql      # schema + static test data
sudo mariadb < app/sql/grants_cinehaus_app.sql
php dev_and_test/tes_seed/seed_all.php                    # account-based demo data
```

## 3. Per-developer isolation (choose A or B)

### Option A – vhost `SetEnv` (no `.env` file at all)

Copy `docker/local-apache/cinehaus.local.conf` to
`/etc/apache2/sites-available/cinehaus.local.conf`, adjust **DocumentRoot**
to your checkout path and the `SetEnv` values, then:

```bash
echo "127.0.0.1 cinehaus.local" | sudo tee -a /etc/hosts
sudo a2ensite cinehaus.local.conf && sudo systemctl reload apache2
```

`SetEnv` inside a `<VirtualHost>` is visible ONLY to that vhost's PHP
processes – other vhosts and the rest of the OS never see it.

### Option B – project-local `.env` (recommended for app-level secrets)

```bash
cp .env.example .env        # repo root; already gitignored
# edit values; app/config.php loads it with a built-in parser.
```

Precedence (implemented in `app/config.php`): **real environment variables
(Docker, SetEnv) always win over `.env` values** – so Option A and B compose.

### Multiple developers on the same notebook

- Different checkouts (e.g. `FULL_CINEMA_MANANAGTSYSTEM_dev1`, `FULL_CINEMA_MANANAGTSYSTEM_dev2`) each with
  their own vhost + `.env` → full isolation.
- Shared host MariaDB is fine for app data; for destructive experiments use
  `COMPOSE_PROJECT_NAME=dev2 docker compose ...` in the Docker stack instead.
- Ports: host LAMP uses **:80**; the Docker stack publishes **8080–8083** –
  no collision by design.

## 4. LLM bridges on the host

LM Studio / Ollama listen on `127.0.0.1:1234` / `127.0.0.1:11434`. From the
host LAMP stack `KINO_LLM_BASE_URL=http://127.0.0.1:1234/v1` works directly
(the `LlmBridge` auto-chain tries this too). Keep "serve on local network"
OFF in LM Studio.

## 5. Verify

```bash
curl -s http://cinehaus.local/index.php?seite=home | head -c 200
php dev_and_test/tes_seed/config_check.php
```

Troubleshooting → `docs/guides/` (existing troubleshooting guide).