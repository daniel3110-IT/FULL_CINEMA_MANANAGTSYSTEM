<?php

/**
 * Rev. 108: Discreet web ad rendering (subtle sponsor badges, foyer side cards,
 * inter-section strips). No pop-ups, no flashing, no layout shift (fixed CSS
 * sizing). Respects ad scheduling, channel + date validity.
 */

declare(strict_types=1);

require_once __DIR__ . '/marketing_ads_lib.php';

/** Escape helper (falls back to htmlspecialchars if e() absent). */
function mwa_e(string $v): string
{
    return function_exists('e') ? e($v) : htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

/** Render a subtle sponsor badge (inline, muted). */
function mwa_render_badge(array $ad): string
{
    $title = mwa_e((string)$ad['title']);
    return '<span class="ch-ad-badge" style="display:inline-flex;align-items:center;gap:.35rem;'
        . 'font-size:.72rem;opacity:.7;padding:.15rem .5rem;border:1px solid currentColor;'
        . 'border-radius:999px" data-ad-id="' . (int)$ad['ad_id'] . '" data-channel="web">'
        . '<span>' . $title . '</span></span>';
}

/** Render a foyer-style side card (matches ch-card styling, no shift). */
function mwa_render_side_card(array $ad): string
{
    $title = mwa_e((string)$ad['title']);
    return '<aside class="ch-card ch-ad-card" style="min-height:120px;padding:.75rem"'
        . ' data-ad-id="' . (int)$ad['ad_id'] . '" data-channel="web">'
        . '<strong style="font-size:.85rem">' . $title . '</strong>'
        . '<div style="font-size:.72rem;opacity:.7;margin-top:.25rem">Anzeige</div>'
        . '</aside>';
}

/** Render a thin inter-section strip (fixed height, no CLS). */
function mwa_render_strip(array $ad): string
{
    $title = mwa_e((string)$ad['title']);
    return '<div class="ch-ad-strip" style="height:36px;line-height:36px;overflow:hidden;'
        . 'font-size:.78rem;opacity:.75;text-align:center;border-top:1px solid rgba(255,255,255,.08);'
        . 'border-bottom:1px solid rgba(255,255,255,.08)"'
        . ' data-ad-id="' . (int)$ad['ad_id'] . '" data-channel="web">'
        . 'Anzeige &middot; ' . $title . '</div>';
}

/**
 * Render discreet web ads for a page context.
 * @param array{page?:string,location_id?:?int} $context
 */
function renderMarketingAds(array $context = []): string
{
    $page = (string)($context['page'] ?? 'home');
    $locationId = isset($context['location_id']) ? (int)$context['location_id'] : null;
    $ads = marketing_active_ads_for_context('web', $locationId);
    if ($ads === []) {
        return '';
    }
    $html = '';
    foreach ($ads as $ad) {
        $type = (string)($ad['type'] ?? 'banner');
        $touched = false;
        if ($type === 'banner') {
            $html .= ($page === 'home' || $page === 'specials')
                ? mwa_render_strip($ad) : mwa_render_side_card($ad);
            $touched = true;
        } elseif ($type === 'poster') {
            $html .= mwa_render_side_card($ad);
            $touched = true;
        } elseif ($type === 'commercial') {
            $html .= mwa_render_badge($ad);
            $touched = true;
        }
        if ($touched) {
            marketing_track_impression((int)$ad['ad_id'], 'web');
        }
    }
    return $html === '' ? '' : '<div class="ch-ad-slot" data-ad-page="' . mwa_e($page) . '">' . $html . '</div>';
}

/**
 * Phase "Media" (2026-12-31): discreet footer footnote banner — exactly ONE
 * rotating ad from the active web pool (max. 32 rows), rendered small and
 * muted at the bottom of every public page. Returns '' when nothing fits.
 */
function renderMarketingAdFootnote(): string
{
    $ads = marketing_active_ads_for_context('web', null);
    if ($ads === []) {
        return '';
    }
    $pool = array_slice(array_values($ads), 0, 32);
    // Horizontal banner rows only — poster rows would render as a tiny sliver
    // at footnote height (34 px).
    $pool = array_values(array_filter(
        $pool,
        static fn(array $a): bool => (string)($a['type'] ?? 'banner') === 'banner'
    ));
    if ($pool === []) {
        return '';
    }
    $ad = $pool[random_int(0, count($pool) - 1)];
    $media = ltrim((string)($ad['media_path'] ?? ''), '/');
    if ($media === '') {
        return '';
    }
    $src = str_starts_with($media, 'media/') ? $media : 'media/' . $media;
    if (!is_file(__DIR__ . '/../' . $src)) {
        return '';
    }
    $label = function_exists('__t') ? __t('Anzeige', 'Advertisement') : 'Anzeige';
    marketing_track_impression((int)$ad['ad_id'], 'web');
    return '<aside class="ch-ad-footnote" data-ad-id="' . (int)$ad['ad_id'] . '" data-channel="web"'
        . ' aria-label="' . mwa_e((string)$label) . '">'
        . '<span class="ch-ad-footnote__label">' . mwa_e((string)$label) . '</span>'
        . '<img class="ch-ad-footnote__img" src="' . mwa_e($src) . '"'
        . ' alt="' . mwa_e((string)($ad['title'] ?? '')) . '" loading="lazy" decoding="async"></aside>';
}
