<?php

/**
 * generate_ai_images.php – CLI tool (Rev. 32): decorative imagery, poster
 * placeholders and icon artwork via the ImageBridge provider chain.
 *
 * Usage:
 *   php app/tools/generate_ai_images.php --list          show built-in job list
 *   php app/tools/generate_ai_images.php --run           generate all jobs (idempotent)
 *   php app/tools/generate_ai_images.php --run --force   regenerate existing files
 *   php app/tools/generate_ai_images.php --probe         test provider reachability
 *
 * Env (project .env or dev_and_test/docker_containers/.env – never global OS env):
 *   KINO_IMG_PROVIDER, KINO_IMG_BASE_URL, KINO_IMG_WIDTH/HEIGHT, KINO_IMG_TIMEOUT
 *
 * Offline-safe: without any local AI runtime the tool still writes the
 * project-original SVG placeholder and exits 0 (report lists provider).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/image_bridge.php';

/** Built-in jobs: slug, target dir (under app/assets/img/), prompt. */
function image_jobs(): array
{
    $base = __DIR__ . '/../assets/img';
    return [
        ['slug' => 'hero_mtz', 'dir' => $base . '/content',
         'prompt' => 'elegant art-deco cinema facade at night, golden light, '
             . 'Main-Taunus-Zentrum Sulzbach mood'],
        ['slug' => 'lounge_evening', 'dir' => $base . '/content',
         'prompt' => 'luxury cinema lounge with velvet recliners, '
             . 'warm ambient lighting, cocktails'],
        ['slug' => 'bar_counter', 'dir' => $base . '/content',
         'prompt' => 'stylish cinema bar counter, cocktails and finger food, '
             . 'dark wood and brass'],
        ['slug' => 'poster_generic_drama', 'dir' => $base . '/posters',
         'prompt' => 'abstract drama poster artwork, silhouette in rain, '
             . 'moody blue tones, no text'],
        ['slug' => 'poster_generic_comedy', 'dir' => $base . '/posters',
         'prompt' => 'abstract comedy poster artwork, bright geometric '
             . 'shapes, playful yellow palette, no text'],
        ['slug' => 'icon_wallet', 'dir' => $base . '/icons',
         'prompt' => 'minimalist ticket wallet icon, single line art, '
             . 'gold on dark'],
        ['slug' => 'icon_parking', 'dir' => $base . '/icons',
         'prompt' => 'minimalist parking icon, single line art, gold on dark'],
    ];
}

$opts = getopt('', ['list', 'run', 'force', 'probe', 'help']);
// Rev. 45: isset($opts['list'], $opts['run'], $opts['probe']) checked ALL three flags
// at once – so every single call (--list/--run/--probe) landed in "Usage".
if (
    isset($opts['help'])
    || (!isset($opts['list']) && !isset($opts['run']) && !isset($opts['probe']))
) {
    echo "Usage: php generate_ai_images.php --list|--run[--force]|--probe\n";
    exit(1);
}

$bridge = new ImageBridge();

if (isset($opts['list'])) {
    foreach (image_jobs() as $job) {
        echo str_pad($job['slug'], 26), basename($job['dir']), '  ', $job['prompt'], "\n";
    }
    exit(0);
}

if (isset($opts['probe'])) {
    // Probe: try a tiny generation into a temp dir; report the winning provider.
    $probe = $bridge->generate('probe image, minimal', sys_get_temp_dir(), 'cinehaus_probe');
    echo $probe['ok']
        ? 'OK provider=' . $probe['provider'] . ' file=' . $probe['path'] . "\n"
        : 'PROBE FAILED: ' . $probe['error'] . "\n";
    exit($probe['ok'] ? 0 : 2);
}

// --- --run: generate all jobs, idempotent unless --force ---
$force = isset($opts['force']);
$ok = 0;
$skipped = 0;
foreach (image_jobs() as $job) {
    $target = $job['dir'] . '/' . $job['slug'] . '_ai.png';
    $placeholder = $job['dir'] . '/' . $job['slug'] . '_placeholder.svg';
    if (!$force && (file_exists($target) || file_exists($placeholder))) {
        echo "SKIP  {$job['slug']} (exists; use --force to regenerate)\n";
        $skipped++;
        continue;
    }
    $result = $bridge->generate($job['prompt'], $job['dir'], $job['slug']);
    if ($result['ok']) {
        echo 'DONE  ' . str_pad($job['slug'], 26) . ' provider=' . $result['provider']
            . '  ' . basename($result['path']) . "\n";
        $ok++;
    } else {
        echo "FAIL  {$job['slug']}: {$result['error']}\n";
    }
}
echo "\nReport: {$ok} generated, {$skipped} skipped.\n";
exit(0); // offline-safe: placeholder counts as success
