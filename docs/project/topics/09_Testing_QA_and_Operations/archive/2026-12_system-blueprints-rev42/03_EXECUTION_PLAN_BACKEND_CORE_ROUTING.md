# 03_EXECUTION_PLAN_BACKEND_CORE_ROUTING.md — Backend core routing fixes (Rev. 42)

> **Status:** execution plan · **Priority: P0** (fatal TypeError on 17 admin-shell routes) · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus
> **Findings:** F-COD-01 through F-COD-06

## 1. P0 Fix: Assign `$panelAktiv` in index.php

**Target:** `kino/index.php` (before `$inAdminShell = ...`)

**Change:** Add after the `altRouten` alias mapping block (after `$roh` is final, before `$seite = Seite::tryFrom`):

```php
$panelAktiv = $roh;   // Rev. 42: required by admin_panel_shell.php (F-COD-01)
```

This single line fixes the `TypeError` on all 17 shell routes (`admin_films` through `admin_api_view`).

**Verification:** `curl -s http://localhost:8081/?seite=admin_films` returns 200 with panel markup, not 500.

**Rollback:** `git checkout -- kino/index.php`

## 2. P1 Fix: Auth before layout (F-COD-02)

**Target:** `kino/index.php` shell branch (~line 221)

**Current (broken):**
```php
if ($inAdminShell) {
    include __DIR__ . '/includes/header.php';
    requireRolle('mgmt');
    include __DIR__ . '/includes/admin_panel_shell.php';
}
```

**Fixed (auth first):**
```php
if ($inAdminShell) {
    requireRolle('mgmt');   // Rev. 42: auth BEFORE any output (F-COD-02)
    include __DIR__ . '/includes/header.php';
    include __DIR__ . '/includes/admin_panel_shell.php';
}
```

**Verification:** unauthenticated request to `?seite=admin_films` returns 403 without any HTML output.

## 3. P1 Fix: Deduplicate panel widgets (F-COD-03)

**Target files:** `kino/includes/admin_panel_shell.php`, `kino/pages/admin_panel.php`

### 3.1 Create shared widget partial

**New file:** `kino/includes/docker_status_widget.php`

Extract the Docker status widget block (currently duplicated ~66 lines each) into this single file. It receives `$dockerWidgetData` from the caller and renders the card with running/stopped/total counts and the detail table.

### 3.2 Replace in admin_panel_shell.php

Replace lines 61–125 (the `if ($dockerWidgetData !== null):` block through the `elseif` fallback) with:

```php
<?php require_once __DIR__ . '/docker_status_widget.php'; ?>
```

### 3.3 Replace in admin_panel.php

Replace lines 91–157 (the same Docker widget block) with:

```php
<?php require_once __DIR__ . '/../includes/docker_status_widget.php'; ?>
```

### 3.4 Topbar dedup

The `.ch-panel-topbar` block in `admin_panel.php` (lines 40–48) should ONLY render when NOT in shell context. Wrap with:

```php
<?php if (empty($inAdminShell)): ?>
<div class="ch-panel-topbar">...</div>
<?php endif; ?>
```

**Verification:** widget renders identically on both the dashboard and in sub-pages; no duplication in source.

**Rollback:** `git checkout -- kino/includes/admin_panel_shell.php kino/pages/admin_panel.php`

## 4. P2 Fix: Replace regex H1 stripping (F-COD-04)

**Target:** `kino/includes/admin_panel_shell.php` line 134

**Remove:** The `preg_replace('/<h1\s+class="ch-title"[^>]*>.*?<\/h1>\s*/i', '', $panelContent, 1);` line.

**Add to each sub-page** (`pages/admin_films.php`, `admin_schedule.php`, etc.) — wrap the `<h1 class="ch-title">`:

```php
<?php if (empty($inAdminShell)): ?>
<h1 class="ch-title">Verwaltung: Filme</h1>
<?php endif; ?>
```

**Verification:** sub-pages render without double `<h1>` in shell context; standalone access still shows the title.

## 5. P2 Fix: 404 markup (F-COD-06)

**Target:** `kino/index.php` 404 branch (~line 232)

**Replace:**
```php
echo '<main class="container py-5"><h1>404 – Seite nicht gefunden</h1>'
   . '<p><a href="' . e(seite('home')) . '">Zurück zur Startseite</a></p></main>';
```

**With:**
```php
echo '<section class="ch-container ch-py-5"><h1 class="ch-title">404 – Seite nicht gefunden</h1>'
   . '<p><a href="' . e(seite('home')) . '">Zurück zur Startseite</a></p></section>';
```

**Verification:** 404 page renders with dark theme styling, no Bootstrap classes, no double `<main>`.

## 6. PDO burn-down plan (F-COD-05)

| Module | Files | Priority | Effort |
|---|---|---|---|
| CLI scripts | `cli/*.php` | Low — already mostly native PDO | 1 PD |
| Admin pages | `pages/admin_*.php` (18 files) | Medium — high change frequency | 5–7 PD |
| Public pages | `pages/*.php` (15 files) | Low — less frequent changes | 3–5 PD |
| Includes | `includes/*.php` | Low — most already `pdo()`-clean | 2–3 PD |

**Pattern:** replace `db()->prepare()->bind_param()->execute()` with `pdo()->prepare($sql)->execute([$params])` and `fetch(PDO::FETCH_ASSOC)`.

## 7. Verification checklist

- [ ] `php -l kino/index.php` clean
- [ ] `php -l kino/includes/admin_panel_shell.php` clean
- [ ] Every admin-shell route (`?seite=admin_films` … `?seite=admin_api_view`) returns 200 with panel markup
- [ ] No TypeError in server logs
- [ ] Panel navigation persists on sub-page click (left nav stays visible)
- [ ] Unauthenticated admin access returns 403 with no HTML body
- [ ] 404 page renders with `ch-*` classes, no Bootstrap artifacts
- [ ] `bash tests/e2e_admin_shell.sh` (file 07) passes all 17 routes

## 8. Rollback plan

- `git checkout -- kino/index.php kino/includes/admin_panel_shell.php kino/pages/admin_panel.php`
- If widget extraction breaks: restore original widget blocks from `git show HEAD:kino/pages/admin_panel.php`
- All changes are isolated to 3 files + 1 new file — minimal blast radius
