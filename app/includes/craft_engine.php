<?php

/**
 * Rev. 107: Pre-integrated VectorCraft & PhotoCraft engine (Tier-1, stdlib only).
 * craft_svg()/craft_save() build deterministic branded SVGs under
 * app/media/craft-assets/; craft_copy() returns cheeky DE/EN slogans.
 */

declare(strict_types=1);

if (!function_exists('craft_svg')) {
    /** Build a deterministic branded SVG (1280x720) for a style spec. */
    function craft_svg(array $s): string
    {
        $w = 1280;
        $h = 720;
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $title = $esc($s['title'] ?? '');
        $sub   = $esc($s['sub'] ?? '');
        $badge = $esc($s['badge'] ?? '');
        $style = (string)($s['style'] ?? 'vector');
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
            $bw = 36 + mb_strlen((string)($s['badge'] ?? '')) * 15;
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
            . $deco . "\n" . $badgeSvg . "\n"
            . '<text x="72" y="336" font-family="Georgia, serif" font-weight="700" font-size="68" '
            . 'fill="' . $fg . '">' . $title . '</text>' . "\n"
            . '<text x="74" y="404" font-family="Arial, Helvetica, sans-serif" font-size="32" '
            . 'fill="' . $accent . '">' . $sub . '</text>' . "\n"
            . '<text x="72" y="666" font-family="Arial, Helvetica, sans-serif" font-weight="700" '
            . 'font-size="34" fill="' . $accent . '">CINEHAUS</text>' . "\n"
            . '</svg>' . "\n";
    }

    /** Write an SVG into app/media/craft-assets/<dir>/ and return the web path. */
    function craft_save(string $dir, string $file, array $spec): ?string
    {
        $dir = preg_replace('/[^a-z0-9\-]/', '', strtolower($dir)) ?: 'vectorcraft';
        $file = preg_replace('/[^a-z0-9._\-]/', '', strtolower($file)) ?: ('craft_' . time() . '.svg');
        if (!str_ends_with($file, '.svg')) {
            $file .= '.svg';
        }
        $absDir = dirname(__DIR__) . '/media/craft-assets/' . $dir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0775, true);
        }
        if (@file_put_contents($absDir . '/' . $file, craft_svg($spec)) === false) {
            return null;
        }
        return 'media/craft-assets/' . $dir . '/' . $file;
    }
    /** Cheeky cinema slogans/headlines in DE + EN. @return list<string> */
    function craft_copy(string $locale = 'de'): array
    {
        $de = [
            'Popcorn ist kein Snack – er ist ein Lebensgefühl.',
            'Handys auf lautlos, Popcorn auf laut!',
            'Ein Ticket, tausend Emotionen – Kino pur.',
            'Nachos mit Käse: Liebe auf den ersten Crunch.',
            'Heute schon gelächelt? Wir hätten da einen Film.',
            'Großes Kino beginnt mit einem kleinen Knall – und einer Tüte Popcorn.',
            'Kein Streaming schlägt das Knistern im Saal.',
            'Zwei Stunden Urlaub für den Kopf – ab in den Saal!',
        ];
        $en = [
            'Popcorn is not a snack — it is a state of mind.',
            'Phones on silent, popcorn on loud!',
            'One ticket, a thousand emotions — pure cinema.',
            'Nachos with cheese: love at first crunch.',
            'Smiled today yet? We happen to have a movie for that.',
            'Big cinema starts with a little bang — and a bag of popcorn.',
            'No streaming beats the crackle in the auditorium.',
            'A two-hour holiday for your head — into the hall!',
        ];
        return $locale === 'en' ? $en : $de;
    }
}