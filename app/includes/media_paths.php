<?php

/**
 * Rev. 66: central media/asset path constants (Production vs. Dev/Test).
 *
 * Production (clean):   the runtime directories under app/media/ (incl.
 *                       app/media/cinema_assets/halls/) and
 *                       app/assets/img/cinema_assets/badges/ contain only
 *                       .gitkeep markers (+ two generic UI placeholders) and are
 *                       filled by the cinema operator (uploads, generators).
 * Dev/Test (seeded):    dev_and_test/assets/dev_test_media/ holds the demo media
 *                       (generated posters, backdrops, badges, seat plans, gallery
 *                       images); dev_and_test/tools_dev/seed_media_assets.py links
 *                       it into the runtime directories.
 *
 * The web roots below are the canonical path strings - views, tools and
 * generators reference these constants instead of hardcoding the folder name.
 */

declare(strict_types=1);

/** Web root of the application-owned asset folder (logo, chat icon, content). */
const CINEMA_ASSETS_WEB = 'assets/img/cinema_assets';

/** Phase "Media" (2026-12-31): web root of the generated hall seat plans. */
const MEDIA_CINEMA_ASSETS_WEB = 'media/cinema_assets';

/** Web root of the runtime poster upload directory (operator originals). */
const MEDIA_MOVIES_POSTER_WEB = 'media/movies/poster';

/** Rev. 112: web root of the auto-generated placeholder posters (embedded title). */
const MEDIA_MOVIES_PLACEHOLDERPOSTER_WEB = 'media/movies/placeholderposter';

/** @deprecated Rev. 112: legacy alias — use MEDIA_MOVIES_PLACEHOLDERPOSTER_WEB. */
const MEDIA_MOVIES_POSTERS_WEB = MEDIA_MOVIES_PLACEHOLDERPOSTER_WEB;

/** Web root of the generated demo backdrops (Dev/Test seed only). */
const MEDIA_MOVIES_BACKDROPS_WEB = 'media/movies/backdrops';

/** Web root of the public gallery upload directory. */
const MEDIA_GALLERY_WEB = 'media/gallery';

/** Web root of the ads upload directory. */
const MEDIA_ADS_WEB = 'media/ads';

/** Dev/Test seed media store (exists only in Dev/Test checkouts, never in production). */
const DEV_TEST_MEDIA_ROOT = __DIR__ . '/../../dev_and_test/assets/dev_test_media';

/**
 * Rev. 99: resolve a generated cinema asset (relative to app/) to its web path.
 * Returns null when the file does not exist - callers keep their CSS fallback.
 */
function cinema_asset_url(string $relative): ?string
{
    $clean = ltrim($relative, '/');
    if (!str_starts_with($clean, 'assets/') && !str_starts_with($clean, 'media/')) {
        return null;
    }
    if (str_contains($clean, '..')) {
        return null;
    }
    return is_file(__DIR__ . '/../' . $clean) ? $clean : null;
}

/**
 * Wave refactor_media_data_separation: resolve the Dev/Test demo-data root.
 * Env CINEMA_DEMO_DATA_ROOT (relative to the project root) wins; fallback
 * dev_and_test/demo_data. Production paths never call this helper.
 */
function demo_data_root(): string
{
    $env = trim((string)(getenv('CINEMA_DEMO_DATA_ROOT') ?: ''));
    $rel = $env !== '' ? $env : 'dev_and_test/demo_data';
    $abs = __DIR__ . '/../../' . ltrim($rel, '/');
    return realpath($abs) ?: $abs;
}
