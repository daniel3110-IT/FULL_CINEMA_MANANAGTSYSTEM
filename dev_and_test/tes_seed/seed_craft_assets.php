<?php

/**
 * CLI: VectorCraft & PhotoCraft seed (Rev. 107) — 20 pre-generated promo images.
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_craft_assets.php
 *
 * Writes deterministic branded SVGs into app/media/craft-assets/ (10 VectorCraft
 * graphics + 10 PhotoCraft visuals across the Comic→Ultra-Realistic spectrum),
 * registers them in `brand_craft_assets` (IDs 7001–7020), seeds a default
 * signage playlist (IDs 7101–7110) and a default Foyer screen (ID 7201).
 * Idempotent: re-running regenerates files and upserts rows.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_craft_assets.php\n");
}

require __DIR__ . '/../../app/db.php';

$mediaRoot = dirname(__DIR__, 2) . '/app' . '/media/craft-assets';

/** Ensure a directory exists; returns its absolute path. */
function craft_dir(string $path): string
{
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
    return $path;
}

/** Build a deterministic branded SVG (1280x720) for a style spec. */
function craft_svg(array $s): string
{
    $w = 1280;
    $h = 720;
    $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $title = $esc($s['title']);
    $sub   = $esc($s['sub']);
    $badge = $esc($s['badge'] ?? '');
    $style = (string)$s['style'];
    $pal = [
        'vector' => ['#090a0f', '#1a1d28', '#eef1f8', '#e5c158'],
        'comic'  => ['#ffde59', '#ff5a36', '#111111', '#ff2a5f'],
        'retro'  => ['#0b3d2e', '#d4af37', '#f6e7c1', '#d4af37'],
        '3d'     => ['#1a1d28', '#ff8c00', '#ffffff', '#e5c158'],
        'photo'  => ['#090a0f', '#3a1208', '#ffffff', '#ff8c00'],
    ];
    [$bg1, $bg2, $fg, $accent] = $pal[$style] ?? $pal['vector'];

    $deco = '';
    if ($style === 'comic') {
        $deco = '<pattern id="ht" width="22" height="22" patternUnits="userSpaceOnUse">'
            . '<circle cx="4" cy="4" r="2.6" fill="rgba(0,0,0,0.16)"/></pattern>'
            . '<rect width="' . $w . '" height="' . $h . '" fill="url(#ht)"/>';
    } elseif ($style === 'retro') {
        $deco = '<g opacity="0.32" stroke="' . $accent . '" stroke-width="6">';
        for ($i = 0; $i < 24; $i++) {
            $deco .= '<line x1="640" y1="360" x2="640" y2="-40" transform="rotate(' . ($i * 15) . ' 640 360)"/>';
        }
        $deco .= '</g>';
    } elseif ($style === '3d') {
        $deco = '<circle cx="1040" cy="140" r="180" fill="' . $accent . '" opacity="0.18"/>'
            . '<circle cx="220" cy="600" r="140" fill="#ff2a5f" opacity="0.16"/>';
    } elseif ($style === 'photo') {
        $deco = '<defs><radialGradient id="bk" cx="76%" cy="26%" r="46%">'
            . '<stop offset="0%" stop-color="#ffb347" stop-opacity="0.9"/>'
            . '<stop offset="100%" stop-color="#000000" stop-opacity="0"/></radialGradient></defs>'
            . '<rect width="' . $w . '" height="' . $h . '" fill="url(#bk)"/>'
            . '<polygon points="880,0 1280,0 1280,240" fill="#ffe6b0" opacity="0.26"/>';
    } else {
        $deco = '<pattern id="g" width="48" height="48" patternUnits="userSpaceOnUse">'
            . '<path d="M48 0H0V48" fill="none" stroke="rgba(229,193,88,0.14)" stroke-width="1"/></pattern>'
            . '<rect width="' . $w . '" height="' . $h . '" fill="url(#g)"/>';
    }

    $badgeSvg = '';
    if ($badge !== '') {
        $bw = 36 + mb_strlen($s['badge'] ?? '') * 15;
        $badgeSvg = '<rect x="72" y="92" rx="24" width="' . $bw . '" height="54" fill="' . $accent . '"/>'
            . '<text x="92" y="129" font-family="Arial, Helvetica, sans-serif" font-weight="700" '
            . 'font-size="26" fill="#090a0f">' . $badge . '</text>';
    }

    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" '
        . 'width="' . $w . '" height="' . $h . '">' . "\n"
        . '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="' . $bg1 . '"/><stop offset="100%" stop-color="' . $bg2 . '"/>'
        . '</linearGradient></defs>' . "\n"
        . '<rect width="' . $w . '" height="' . $h . '" fill="url(#bg)"/>' . "\n"
        . $deco . "\n"
        . $badgeSvg . "\n"
        . '<text x="72" y="336" font-family="Georgia, serif" font-weight="700" font-size="68" '
        . 'fill="' . $fg . '">' . $title . '</text>' . "\n"
        . '<text x="74" y="404" font-family="Arial, Helvetica, sans-serif" font-size="32" '
        . 'fill="' . $accent . '">' . $sub . '</text>' . "\n"
        . '<text x="72" y="666" font-family="Arial, Helvetica, sans-serif" font-weight="700" '
        . 'font-size="34" fill="' . $accent . '">CINEHAUS</text>' . "\n"
        . '</svg>' . "\n";
}

// [id, name, engine, target_channel, style_preset, dir, file, svgSpec]
$assets = [
    // --- VectorCraft (10 branded vector/print graphics) --------------------
    [7001, 'Mega Popcorn & Drink Combo', 'VECTORCRAFT', 'DISPLAY_AD', 'CORPORATE_CLEAN', 'vectorcraft', 'popcorn_combo.svg', ['style' => 'vector', 'title' => 'Popcorn & Drink Combo', 'sub' => 'Mega-Deal: Popcorn + Cola', 'badge' => 'DEAL']],
    [7002, 'Nacho Cheese Overload', 'VECTORCRAFT', 'DISPLAY_AD', 'CORPORATE_CLEAN', 'vectorcraft', 'nacho_overload.svg', ['style' => 'vector', 'title' => 'Nacho Cheese Overload', 'sub' => 'Heiße Nachos + Käse-Dip', 'badge' => 'NEU']],
    [7003, 'Silence Your Phone', 'VECTORCRAFT', 'DISPLAY_AD', 'MINIMAL_THERMAL', 'vectorcraft', 'silence_phone.svg', ['style' => 'vector', 'title' => 'Handy auf Lautlos', 'sub' => 'Danke – Kino ohne Klingeltöne', 'badge' => '']],
    [7004, 'Sneak Preview Mystery Night', 'VECTORCRAFT', 'DISPLAY_AD', 'CORPORATE_CLEAN', 'vectorcraft', 'sneak_night.svg', ['style' => 'vector', 'title' => 'Sneak Preview', 'sub' => 'Überraschungsfilm – 6,50 €', 'badge' => 'MYSTERY']],
    [7005, 'Student Tuesday Discount', 'VECTORCRAFT', 'DISPLAY_AD', 'CORPORATE_CLEAN', 'vectorcraft', 'student_tuesday.svg', ['style' => 'vector', 'title' => 'Studenten-Dienstag', 'sub' => '20 % Rabatt mit Ausweis', 'badge' => '20%']],
    [7006, 'Loyalty Club QR Sign-Up', 'VECTORCRAFT', 'VOUCHER_FLYER', 'CORPORATE_CLEAN', 'vectorcraft', 'loyalty_qr.svg', ['style' => 'vector', 'title' => 'CineClub', 'sub' => 'Punkte sammeln & sparen', 'badge' => 'QR']],
    [7007, 'VIP Lounge Upgrade', 'VECTORCRAFT', 'DISPLAY_AD', 'CORPORATE_CLEAN', 'vectorcraft', 'vip_upgrade.svg', ['style' => 'vector', 'title' => 'VIP Lounge', 'sub' => 'Recliner + Tisch-Service', 'badge' => 'VIP']],
    [7008, 'Gift Voucher Promo Card', 'VECTORCRAFT', 'VOUCHER_FLYER', 'CORPORATE_CLEAN', 'vectorcraft', 'gift_voucher.svg', ['style' => 'vector', 'title' => 'Geschenk-Gutschein', 'sub' => 'Kino verschenken +10 % Bonus', 'badge' => 'GIFT']],
    [7009, 'Invoice Footer Promo Strip', 'VECTORCRAFT', 'INVOICE_TEMPLATE', 'CORPORATE_CLEAN', 'vectorcraft', 'invoice_footer.svg', ['style' => 'vector', 'title' => 'CINEHAUS', 'sub' => 'Danke für Ihren Besuch', 'badge' => '']],
    [7010, 'Ticket Stub Special Offer', 'VECTORCRAFT', 'TICKET_TEMPLATE', 'MINIMAL_THERMAL', 'vectorcraft', 'ticket_stub.svg', ['style' => 'vector', 'title' => 'Special Offer', 'sub' => 'Kombi-Ticket sichern', 'badge' => 'TICKET']],
    // --- PhotoCraft (10 visuals: Comic → Retro → 3D → Ultra-Realistic) ------
    [7011, 'Cheeky Superhero Popcorn Bucket', 'PHOTOCRAFT', 'DISPLAY_AD', 'CARTOON_COMIC', 'photocraft', 'comic_popcorn.svg', ['style' => 'comic', 'title' => 'Popcorn Hero', 'sub' => 'Der Super-Snack!', 'badge' => 'POW']],
    [7012, 'Comic Book Nacho Explosion', 'PHOTOCRAFT', 'DISPLAY_AD', 'CARTOON_COMIC', 'photocraft', 'comic_nacho.svg', ['style' => 'comic', 'title' => 'Nacho Boom!', 'sub' => 'Käse-Explosion', 'badge' => 'BOOM']],
    [7013, 'Cartoon Cinema Monster Shushing Phones', 'PHOTOCRAFT', 'DISPLAY_AD', 'CARTOON_COMIC', 'photocraft', 'comic_shush.svg', ['style' => 'comic', 'title' => 'Shhh!', 'sub' => 'Handys lautlos!', 'badge' => '']],
    [7014, 'Vintage 1950s Drive-In Poster', 'PHOTOCRAFT', 'DISPLAY_AD', 'RETRO_POSTER', 'photocraft', 'retro_drivein.svg', ['style' => 'retro', 'title' => 'Drive-In Double Feature', 'sub' => 'Klassiker-Nacht', 'badge' => '1950']],
    [7015, 'Art-Deco Midnight Horror Marathon', 'PHOTOCRAFT', 'DISPLAY_AD', 'RETRO_POSTER', 'photocraft', 'retro_horror.svg', ['style' => 'retro', 'title' => 'Midnight Horror', 'sub' => 'Marathon bis 3 Uhr', 'badge' => 'GRUSEL']],
    [7016, 'Glossy 3D Caramel Popcorn Tower', 'PHOTOCRAFT', 'DISPLAY_AD', '3D_STYLIZED', 'photocraft', '3d_popcorn.svg', ['style' => '3d', 'title' => 'Caramel Popcorn', 'sub' => 'Slushie-Tower', 'badge' => '3D']],
    [7017, '3D Golden VIP Ticket Burst', 'PHOTOCRAFT', 'VOUCHER_FLYER', '3D_STYLIZED', 'photocraft', '3d_ticket.svg', ['style' => '3d', 'title' => 'Golden Ticket', 'sub' => 'VIP-Erlebnis', 'badge' => 'VIP']],
    [7018, 'Macro Buttered Popcorn & Cola', 'PHOTOCRAFT', 'DISPLAY_AD', 'ULTRA_REALISTIC', 'photocraft', 'photo_popcorn_cola.svg', ['style' => 'photo', 'title' => 'Buttered Popcorn', 'sub' => 'Eiskalte Cola', 'badge' => '']],
    [7019, 'Luxury Red Velvet VIP Lounge', 'PHOTOCRAFT', 'DISPLAY_AD', 'ULTRA_REALISTIC', 'photocraft', 'photo_vip_lounge.svg', ['style' => 'photo', 'title' => 'Red Velvet Lounge', 'sub' => 'VIP-Recliner', 'badge' => '']],
    [7020, 'Dramatic 4K Laser Beam', 'PHOTOCRAFT', 'DISPLAY_AD', 'ULTRA_REALISTIC', 'photocraft', 'photo_laser_beam.svg', ['style' => 'photo', 'title' => '4K Laser', 'sub' => 'Dolby Atmos Sound', 'badge' => '']],
];

// 1) Write the 20 SVG files + register in brand_craft_assets.
craft_dir($mediaRoot . '/vectorcraft');
craft_dir($mediaRoot . '/photocraft');

$assetStmt = pdo()->prepare(
    'INSERT INTO brand_craft_assets
       (id, name, engine, target_channel, style_preset, asset_url, template_markup, config_json, is_active_default)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
     ON DUPLICATE KEY UPDATE
       name = VALUES(name), engine = VALUES(engine), target_channel = VALUES(target_channel),
       style_preset = VALUES(style_preset), asset_url = VALUES(asset_url), config_json = VALUES(config_json)'
);

$written = 0;
foreach ($assets as [$id, $name, $engine, $target, $preset, $dir, $file, $spec]) {
    $absDir = craft_dir($mediaRoot . '/' . $dir);
    @file_put_contents($absDir . '/' . $file, craft_svg($spec));
    $url = 'media/craft-assets/' . $dir . '/' . $file;
    $cfg = json_encode([
        'style'    => $spec['style'],
        'headline' => $spec['title'],
        'subline'  => $spec['sub'],
        'badge'    => $spec['badge'] ?? '',
        'brand'    => 'CINEHAUS',
    ], JSON_UNESCAPED_UNICODE);
    $tpl = in_array($target, ['TICKET_TEMPLATE', 'INVOICE_TEMPLATE', 'VOUCHER_FLYER'], true)
        ? '<!-- ' . $name . ' tokens: {{cinema_logo}} {{movie_title}} {{showtime}} {{auditorium}} '
            . '{{seat}} {{qr_code}} {{invoice_number}} {{invoice_total}} {{promo_banner}} -->'
        : null;
    $assetStmt->execute([$id, $name, $engine, $target, $preset, $url, $tpl, $cfg]);
    $written++;
}

// 2) Seed the default signage playlist (all 20 assets → playlist items 7101–7120).
$plStmt = pdo()->prepare(
    'INSERT INTO signage_playlist_items
       (id, title, media_type, media_url, craft_asset_id, duration_sec, sort_order, is_active)
     VALUES (?, ?, ?, NULL, ?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE title = VALUES(title), media_type = VALUES(media_type),
       craft_asset_id = VALUES(craft_asset_id), sort_order = VALUES(sort_order), is_active = VALUES(is_active)'
);
$plIds = [];
$i = 0;
foreach ($assets as [$id, $name, $engine, $target, $preset, $dir, $file, $spec]) {
    $plId = 7101 + $i;
    $mediaType = ($target === 'DISPLAY_AD') ? 'CRAFT_CAMPAIGN' : 'SPONSOR_SLIDE';
    $plStmt->execute([$plId, $name, $mediaType, $id, 10, $i]);
    $plIds[] = $plId;
    $i++;
}

// 3) Default Foyer screen (paired, ready for ?seite=display&screen=foyer-main).
pdo()->prepare(
    'INSERT INTO signage_screens
       (id, name, slug, is_paired, layout_mode, orientation, lead_time_min, grace_period_min, ticker_text, sync_version)
     VALUES (7201, ?, ?, 1, ?, ?, 15, 10, ?, 1)
     ON DUPLICATE KEY UPDATE name = VALUES(name), layout_mode = VALUES(layout_mode),
       orientation = VALUES(orientation), ticker_text = VALUES(ticker_text)'
)->execute([
    'Foyer Main Screen',
    'foyer-main',
    'FOYER_SPLIT',
    'LANDSCAPE',
    'Willkommen im CINEHAUS – Popcorn & Getränke an der Concession!',
]);

// 4) Assign the playlist items to the default screen.
$join = pdo()->prepare(
    'INSERT INTO signage_screen_playlists (screen_id, playlist_item_id, sort_order) VALUES (7201, ?, ?)
     ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order)'
);
foreach ($plIds as $s => $pid) {
    $join->execute([$pid, $s]);
}

printf("%d craft assets generated + registered (ID 7001-7020) into app/media/craft-assets/.\n", $written);
printf("Default playlist (7101-7120) + Foyer screen 'foyer-main' (7201) seeded.\n");
printf("Kiosk: index.php?seite=display&screen=foyer-main · Website promos: ?seite=api_public_display&action=web_promos\n");


