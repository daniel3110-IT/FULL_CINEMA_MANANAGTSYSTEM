<?php

/**
 * Rev. 108: Media Studio CLI - presets, custom assets, comic tools and the
 * external creative tool handoff (Krita, Inkscape, GIMP, Photocraft).
 */

declare(strict_types=1);

/** @param array<string,mixed> $args */
function media_cli_presets(array $args): int
{
    $kind  = (string)($args['_'][0] ?? '');
    $kinds = $kind !== '' ? [$kind] : ['styles', 'lighting', 'formats'];
    $out   = [];
    foreach ($kinds as $item) {
        $doc = MediaPresetLibrary::doc($item);
        if ($doc === null) {
            fwrite(STDERR, "unknown preset kind: {$item}\n");
            return 1;
        }
        $out[$item] = $doc[$item] ?? [];
    }
    if (cli_flag($args, 'json')) {
        cli_json($out);
        return 0;
    }
    foreach ($out as $item => $rows) {
        cli_out('[' . $item . ']');
        foreach ((array)$rows as $row) {
            if (is_array($row)) {
                cli_out('  ' . str_pad((string)($row['id'] ?? ''), 24) . ' ' . (string)($row['label'] ?? ''));
            }
        }
    }
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_compose(array $args): int
{
    $brief = media_brief_from_args($args);
    if (empty($brief['subject'])) {
        fwrite(STDERR, "compose needs --subject=\"...\"\n");
        return 1;
    }
    $result = MediaPromptComposer::compose($brief);
    if (!$result['ok']) {
        fwrite(STDERR, $result['error'] . "\n");
        return 1;
    }
    cli_json($result['data']);
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_upload(array $args): int
{
    $file = cli_str($args, 'file');
    if ($file === '' || !is_file($file)) {
        fwrite(STDERR, "upload needs --file=/path/to/image --kind=base|logo|controlnet|...\n");
        return 1;
    }
    $result = (new MediaAssetLibrary())->import([
        'name'     => basename($file),
        'tmp_name' => $file,
        'size'     => (int)(filesize($file) ?: 0),
        'error'    => 0,
    ], cli_str($args, 'kind', 'base'));
    if (!$result['ok']) {
        fwrite(STDERR, $result['error'] . "\n");
        return 1;
    }
    cli_json($result['data']);
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_assets(array $args): int
{
    $rows = (new MediaAssetLibrary())->all(cli_str($args, 'kind'));
    if (cli_flag($args, 'json')) {
        cli_json(['assets' => $rows]);
        return 0;
    }
    foreach ($rows as $row) {
        cli_out(str_pad((string)($row['id'] ?? ''), 18) . ' ' . str_pad((string)($row['kind'] ?? ''), 16)
            . ' ' . (string)($row['file'] ?? ''));
    }
    if ($rows === []) {
        cli_out('(no custom assets)');
    }
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_comic(array $args): int
{
    $svg    = '';
    $layout = cli_str($args, 'layout');
    if ($layout !== '') {
        $result = MediaComicToolkit::panel_layout(
            $layout,
            (int)cli_str($args, 'width', '1200'),
            (int)cli_str($args, 'height', '1800'),
            (float)cli_str($args, 'gutter', '24')
        );
        if (!$result['ok']) {
            fwrite(STDERR, $result['error'] . "\n");
            return 1;
        }
        $svg = $result['data']['svg'];
    }
    $sheet = cli_str($args, 'sheet');
    if ($sheet !== '') {
        $result = MediaComicToolkit::storyboard_sheet(
            array_map('trim', explode('|', $sheet)),
            (int)cli_str($args, 'width', '1920'),
            (int)cli_str($args, 'height', '1080'),
            (int)cli_str($args, 'cols', '3')
        );
        if (!$result['ok']) {
            fwrite(STDERR, $result['error'] . "\n");
            return 1;
        }
        $svg = $result['data']['svg'];
    }
    $bubble = cli_str($args, 'bubble');
    if ($bubble !== '') {
        $svg = MediaComicToolkit::speech_bubble([
            'text'      => $bubble,
            'style'     => cli_str($args, 'style', 'speech'),
            'tail'      => cli_str($args, 'tail', ''),
            'x'         => (float)cli_str($args, 'x', '40'),
            'y'         => (float)cli_str($args, 'y', '40'),
            'w'         => (float)cli_str($args, 'w', '260'),
            'h'         => (float)cli_str($args, 'h', '120'),
            'font_size' => (float)cli_str($args, 'font-size', '20'),
        ]);
    }
    if (cli_flag($args, 'halftone')) {
        $svg .= MediaComicToolkit::halftone_pattern(
            'ch-halftone',
            (float)cli_str($args, 'cell', '8'),
            (float)cli_str($args, 'dot', '0.45')
        );
    }
    if (cli_flag($args, 'ink-outline')) {
        $svg .= MediaComicToolkit::ink_outline_filter('ch-ink-outline', (float)cli_str($args, 'strength', '1.2'));
    }
    if ($svg === '') {
        fwrite(STDERR, "comic needs --layout=..., --sheet=\"a|b|c\", --bubble=\"...\" or --halftone\n");
        return 1;
    }
    $out = cli_str($args, 'out');
    if ($out === '') {
        fwrite(STDOUT, $svg);
        return 0;
    }
    $export = MediaVectorPipeline::export_svg($svg, $out);
    if (!$export['ok']) {
        fwrite(STDERR, $export['error'] . "\n");
        return 1;
    }
    cli_out('wrote ' . $export['data']['path']);
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_open(array $args): int
{
    $tool  = cli_str($args, 'tool');
    $asset = cli_str($args, 'asset');
    if ($tool === '' || $asset === '') {
        fwrite(STDERR, "open needs --tool=krita|gimp|inkscape|photocraft --asset=media/...\n");
        return 1;
    }
    $options = ['layered' => !cli_flag($args, 'no-layered')];
    $result  = MediaExternalBridge::handoff($tool, $asset, $options);
    if (!$result['ok']) {
        fwrite(STDERR, $result['error'] . "\n");
        return 1;
    }
    cli_json($result['data']);
    if (!cli_flag($args, 'run')) {
        cli_out('launch: ' . implode(' ', $result['data']['argv']));
        return 0;
    }
    if (!media_spawn($result['data']['argv'])) {
        fwrite(STDERR, "launch failed: could not start the tool process\n");
        return 1;
    }
    cli_out('started ' . $tool);
    return 0;
}

/**
 * Start a GUI tool detached (no waiting, stdout/stderr discarded).
 *
 * @param list<string> $argv
 */
function media_spawn(array $argv): bool
{
    if (!function_exists('proc_open') || $argv === []) {
        return false;
    }
    $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $pipes = [];
    $spec  = [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']];
    $process = @proc_open($argv, $spec, $pipes);
    return is_resource($process);
}

/** @param array<string,mixed> $args */
function media_cli_reimport(array $args): int
{
    $result = MediaExternalBridge::reimport(20);
    if (!$result['ok']) {
        fwrite(STDERR, $result['error'] . "\n");
        return 1;
    }
    if ($result['data']['imported'] === []) {
        cli_out('no edited files found in open sessions');
        return 0;
    }
    cli_json($result['data']);
    return 0;
}
