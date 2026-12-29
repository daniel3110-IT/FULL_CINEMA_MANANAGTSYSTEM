<?php

/**
 * Rev. 108: Strict TEXT-ONLY template overlay renderer.
 *
 * HARD RULE: this file NEVER invokes ComfyUI, an LLM, or any AI image
 * generation. It only writes text layers on top of pre-generated static
 * base templates (.svg / .png / .jpg). Output: .svg / .png (text only).
 *
 * Field schema: {id,x,y,width,font_family,font_size,color,align,text}
 */

declare(strict_types=1);

/** Allowed font families -> system font file (whitelist, no injection). */
function text_overlay_fonts(): array
{
    return [
        'arial'   => '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        'dejavu'  => '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        'serif'   => '/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf',
        'mono'    => '/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf',
        'display' => '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
    ];
}

/** Validate + normalise one text field. @return array<string,mixed>|null */
function text_overlay_normalize_field(array $f): ?array
{
    $text = trim((string)($f['text'] ?? ''));
    if ($text === '') {
        return null;
    }
    $fonts = text_overlay_fonts();
    $family = (string)($f['font_family'] ?? 'arial');
    if (!isset($fonts[$family])) {
        $family = 'arial';
    }
    $align = in_array($f['align'] ?? 'left', ['left', 'center', 'right'], true) ? $f['align'] : 'left';
    $color = (string)($f['color'] ?? '#ffffff');
    if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $color) !== 1) {
        $color = '#ffffff';
    }
    return [
        'id'          => (string)($f['id'] ?? 'field'),
        'x'           => max(0, (int)($f['x'] ?? 0)),
        'y'           => max(0, (int)($f['y'] ?? 0)),
        'width'       => max(10, (int)($f['width'] ?? 200)),
        'font_family' => $family,
        'font_size'   => max(8, min(200, (int)($f['font_size'] ?? 24))),
        'color'       => $color,
        'align'       => $align,
        'text'        => mb_substr($text, 0, 400),
    ];
}

/** Resolve a safe base-template path under app/media/templates/. */
function text_overlay_resolve_base(string $relPath): ?string
{
    $relPath = ltrim($relPath, '/');
    if (str_contains($relPath, '..')) {
        return null;
    }
    $root = dirname(__DIR__);
    $full = $root . '/media/templates/' . $relPath;
    return is_file($full) ? $full : null;
}

/** Render text fields onto an SVG base, return rendered SVG string. */
function text_overlay_render_svg(string $svg, array $fields): string
{
    $injection = '';
    foreach ($fields as $f) {
        $nf = text_overlay_normalize_field($f);
        if ($nf === null) {
            continue;
        }
        $anchor = $nf['align'] === 'center' ? 'middle' : ($nf['align'] === 'right' ? 'end' : 'start');
        $x = $nf['x'];
        if ($nf['align'] === 'center') {
            $x = $nf['x'] + (int)($nf['width'] / 2);
        } elseif ($nf['align'] === 'right') {
            $x = $nf['x'] + $nf['width'];
        }
        $fontFamily = $nf['font_family'] === 'serif' ? 'Georgia, serif'
            : ($nf['font_family'] === 'mono' ? 'monospace' : 'Arial, Helvetica, sans-serif');
        $text = htmlspecialchars($nf['text'], ENT_QUOTES | ENT_XML1, 'UTF-8');
        $injection .= '<text x="' . $x . '" y="' . $nf['y'] . '"'
            . ' font-family="' . $fontFamily . '" font-size="' . $nf['font_size'] . '"'
            . ' fill="' . $nf['color'] . '" text-anchor="' . $anchor . '"'
            . ' data-overlay="' . htmlspecialchars($nf['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '">'
            . $text . '</text>';
    }
    $pos = strripos($svg, '</svg>');
    if ($pos === false) {
        return $svg . $injection;
    }
    return substr($svg, 0, $pos) . $injection . substr($svg, $pos);
}

/** Hex #rrggbb -> [r,g,b]. @return array{0:int,1:int,2:int} */
function text_overlay_hex_rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) < 6) {
        $hex = 'ffffff';
    }
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

/** Render text fields onto a raster base (.png/.jpg) using GD. @return string|false */
function text_overlay_render_raster(string $basePath, array $fields)
{
    if (!function_exists('imagecreatefrompng')) {
        return false;
    }
    $ext = strtolower(pathinfo($basePath, PATHINFO_EXTENSION));
    $img = ($ext === 'jpg' || $ext === 'jpeg') ? @imagecreatefromjpeg($basePath) : @imagecreatefrompng($basePath);
    if ($img === false) {
        return false;
    }
    $fonts = text_overlay_fonts();
    foreach ($fields as $f) {
        $nf = text_overlay_normalize_field($f);
        if ($nf === null) {
            continue;
        }
        $fontFile = $fonts[$nf['font_family']] ?? $fonts['arial'];
        $col = text_overlay_hex_rgb($nf['color']);
        $alloc = imagecolorallocate($img, $col[0], $col[1], $col[2]);
        if (is_file($fontFile)) {
            imagettftext($img, $nf['font_size'], 0, $nf['x'], $nf['y'], $alloc, $fontFile, $nf['text']);
        } else {
            imagestring($img, 5, $nf['x'], $nf['y'], $nf['text'], (int)$alloc);
        }
    }
    ob_start();
    imagepng($img);
    $out = (string)ob_get_clean();
    imagedestroy($img);
    return $out;
}

/**
 * Render overlay. @param array<int,array<string,mixed>> $fields
 * @return array{ok:bool,format:string,content:string,error:string}
 */
function text_overlay_render(string $baseRelPath, array $fields, string $format = 'svg'): array
{
    $base = text_overlay_resolve_base($baseRelPath);
    if ($base === null) {
        return ['ok' => false, 'format' => $format, 'content' => '', 'error' => 'base template not found'];
    }
    $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
    if ($ext === 'svg') {
        $svg = (string)file_get_contents($base);
        return ['ok' => true, 'format' => 'svg', 'content' => text_overlay_render_svg($svg, $fields), 'error' => ''];
    }
    if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
        $png = text_overlay_render_raster($base, $fields);
        if ($png === false) {
            return ['ok' => false, 'format' => 'png', 'content' => '', 'error' => 'GD unavailable or base unreadable'];
        }
        return ['ok' => true, 'format' => 'png', 'content' => $png, 'error' => ''];
    }
    return ['ok' => false, 'format' => $format, 'content' => '', 'error' => 'unsupported base format'];
}

/** List base templates under app/media/templates (relative paths). @return array<int,string> */
function text_overlay_list_templates(): array
{
    $root = dirname(__DIR__) . '/media/templates';
    if (!is_dir($root)) {
        return [];
    }
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file instanceof SplFileInfo && $file->isFile()) {
            $ext = strtolower($file->getExtension());
            if (in_array($ext, ['svg', 'png', 'jpg', 'jpeg'], true)) {
                $out[] = ltrim(str_replace($root, '', $file->getPathname()), '/');
            }
        }
    }
    sort($out);
    return $out;
}
