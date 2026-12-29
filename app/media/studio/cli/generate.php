<?php

/**
 * Rev. 108: Media Studio CLI - generation commands and the shared argument
 * parser (generate, edit, inpaint, upscale, status, health).
 */

declare(strict_types=1);

/**
 * @param list<string> $raw
 * @return array<string,mixed>
 */
function cli_parse_args(array $raw): array
{
    $out = ['_' => []];
    foreach ($raw as $token) {
        $token = (string)$token;
        if (str_starts_with($token, '--')) {
            $pair = explode('=', substr($token, 2), 2);
            $key  = $pair[0] ?? '';
            if ($key === '') {
                continue;
            }
            $out[$key] = array_key_exists(1, $pair) ? $pair[1] : true;
            continue;
        }
        $out['_'][] = $token;
    }
    return $out;
}

/** @param array<string,mixed> $args */
function cli_str(array $args, string $key, string $default = ''): string
{
    $value = $args[$key] ?? $default;
    if (is_string($value)) {
        return $value;
    }
    return $value === true ? '1' : $default;
}

/** @param array<string,mixed> $args */
function cli_flag(array $args, string $key): bool
{
    return isset($args[$key]) && $args[$key] !== 'false' && $args[$key] !== '0';
}

function cli_out(string $line): void
{
    fwrite(STDOUT, $line . "\n");
}

/** @param array<string,mixed> $data */
function cli_json(array $data): void
{
    $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    fwrite(STDOUT, (string)json_encode($data, $flags) . "\n");
}

/**
 * @param array<string,mixed> $args
 * @return array<string,mixed>
 */
function media_brief_from_args(array $args): array
{
    $brief = [];
    foreach (['subject', 'style', 'lighting', 'format', 'aspect', 'engine', 'name', 'model'] as $key) {
        $value = cli_str($args, $key);
        if ($value !== '') {
            $brief[$key] = $value;
        }
    }
    $seed = cli_str($args, 'seed');
    if ($seed !== '' && ctype_digit($seed)) {
        $brief['seed'] = (int)$seed;
    }
    if (cli_flag($args, 'no-refiner')) {
        $brief['refiner'] = false;
    }
    return $brief;
}

/**
 * @param array{ok:bool,data:array<string,mixed>,error:string} $plan
 * @param array<string,mixed> $args
 */
function media_run_or_preview(array $plan, array $args): int
{
    if (!$plan['ok']) {
        fwrite(STDERR, 'plan failed: ' . $plan['error'] . "\n");
        return 1;
    }
    $data = $plan['data'];
    if (cli_flag($args, 'dry-run')) {
        cli_out('template: ' . $data['template']);
        cli_out('target:   ' . $data['target']['dir'] . '/' . $data['target']['name'] . '.'
            . $data['target']['ext']);
        cli_out('params:   ' . implode(', ', array_keys($data['params'])));
        cli_out('prompt:   ' . (string)$data['preview']['prompt']);
        cli_out('negative: ' . (string)$data['preview']['negative']);
        return 0;
    }
    $result = MediaStudio::runner()->run($data);
    if (!$result['ok']) {
        fwrite(STDERR, 'run failed: ' . $result['error'] . "\n");
        return 1;
    }
    cli_json($result['data']);
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_generate(array $args): int
{
    $brief = media_brief_from_args($args);
    if (empty($brief['subject'])) {
        fwrite(STDERR, "generate needs --subject=\"...\"\n");
        return 1;
    }
    $controlImage = cli_str($args, 'controlnet-image');
    if ($controlImage !== '') {
        $control = [
            'strength'      => (float)cli_str($args, 'controlnet-strength', '0.55'),
            'start_percent' => (float)cli_str($args, 'controlnet-start', '0.0'),
            'end_percent'   => (float)cli_str($args, 'controlnet-end', '0.65'),
        ];
        if (cli_str($args, 'controlnet-model') !== '') {
            $control['model'] = cli_str($args, 'controlnet-model');
        }
        return media_run_or_preview(MediaStudioReferences::controlnet($brief, $controlImage, $control), $args);
    }
    $reference = cli_str($args, 'ipadapter-image');
    if ($reference !== '') {
        $options = [
            'ipadapter_model' => cli_str($args, 'ipadapter-model'),
            'weight'          => (float)cli_str($args, 'ipadapter-weight', '0.8'),
            'weight_type'     => cli_str($args, 'ipadapter-weight-type', 'linear'),
        ];
        return media_run_or_preview(MediaStudioReferences::ipadapter($brief, $reference, $options), $args);
    }
    return media_run_or_preview(MediaStudio::plan_generate($brief), $args);
}

/** @param array<string,mixed> $args */
function media_cli_edit(array $args): int
{
    $image = cli_str($args, 'image');
    if ($image === '') {
        fwrite(STDERR, "edit needs --image=media/...\n");
        return 1;
    }
    $brief       = media_brief_from_args($args);
    $instruction = cli_str($args, 'instruction', cli_str($args, 'prompt'));
    if ($instruction !== '') {
        $brief['subject'] = $instruction;
    }
    if (empty($brief['subject'])) {
        fwrite(STDERR, "edit needs --instruction=\"...\"\n");
        return 1;
    }
    $strength = cli_str($args, 'strength');
    if ($strength !== '' && is_numeric($strength)) {
        $brief['strength'] = (float)$strength;
    }
    return media_run_or_preview(MediaStudio::plan_edit($image, $brief), $args);
}

/** @param array<string,mixed> $args */
function media_cli_inpaint(array $args): int
{
    $image  = cli_str($args, 'image');
    $prompt = cli_str($args, 'prompt', cli_str($args, 'instruction'));
    if ($image === '' || $prompt === '') {
        fwrite(STDERR, "inpaint needs --image=media/... --prompt=\"...\"\n");
        return 1;
    }
    $sourceAbs = MediaStudio::media_file($image);
    if ($sourceAbs === null) {
        fwrite(STDERR, "image not found under app/media: {$image}\n");
        return 1;
    }
    $size   = @getimagesize($sourceAbs);
    $width  = (int)($size[0] ?? 0);
    $height = (int)($size[1] ?? 0);
    if ($width < 8 || $height < 8) {
        fwrite(STDERR, "image dimensions unreadable - cannot size the mask\n");
        return 1;
    }
    $maskSource = cli_str($args, 'mask', 'auto');
    if (str_starts_with($maskSource, 'auto')) {
        $format  = MediaPresetLibrary::format(cli_str($args, 'mask-format', 'poster_cinema_2x3'));
        $maskDoc = MediaMaskCanvas::auto_subject($format, $width, $height);
    } else {
        $maskFile = str_starts_with($maskSource, '/')
            ? $maskSource : MediaStudio::app_root() . '/' . ltrim($maskSource, '/');
        $loaded   = is_file($maskFile)
            ? MediaMaskCanvas::from_json((string)file_get_contents($maskFile))
            : ['ok' => false, 'data' => [], 'error' => 'mask file not found: ' . $maskSource];
        $maskDoc  = $loaded['ok'] ? $loaded['data'] : null;
        if ($maskDoc === null) {
            fwrite(STDERR, (string)$loaded['error'] . "\n");
            return 1;
        }
    }
    if ($maskDoc === null) {
        fwrite(STDERR, "mask document could not be prepared\n");
        return 1;
    }
    $feather = cli_str($args, 'feather');
    if ($feather !== '' && ctype_digit($feather)) {
        $maskDoc = MediaMaskCanvas::set_feather($maskDoc, (int)$feather);
    }
    $brief            = media_brief_from_args($args);
    $brief['subject'] = $prompt;
    return media_run_or_preview(MediaStudio::plan_inpaint($image, $brief, $maskDoc), $args);
}

/** @param array<string,mixed> $args */
function media_cli_upscale(array $args): int
{
    $image = cli_str($args, 'image');
    if ($image === '') {
        fwrite(STDERR, "upscale needs --image=media/...\n");
        return 1;
    }
    $options = [];
    if (cli_str($args, 'model') !== '') {
        $options['model'] = cli_str($args, 'model');
    }
    if (cli_str($args, 'name') !== '') {
        $options['name'] = cli_str($args, 'name');
    }
    return media_run_or_preview(MediaStudio::plan_upscale($image, $options), $args);
}

/** @param array<string,mixed> $args */
function media_cli_status(array $args): int
{
    $jobId = cli_str($args, 'job');
    if ($jobId !== '') {
        $status = MediaStudio::runner()->status($jobId);
        if (!$status['ok']) {
            fwrite(STDERR, $status['error'] . "\n");
            return 1;
        }
        cli_json($status['data']);
        return 0;
    }
    foreach ((new MediaJobStore())->all(20) as $job) {
        cli_out(str_pad((string)($job['id'] ?? ''), 26) . ' '
            . str_pad((string)($job['state'] ?? ''), 8) . ' ' . (string)($job['template'] ?? ''));
    }
    return 0;
}

/** @param array<string,mixed> $args */
function media_cli_health(array $args): int
{
    $client = new MediaComfyClient();
    $health = $client->health();
    if (!$health['ok']) {
        fwrite(STDERR, 'comfyui: ' . $health['error'] . "\n");
        return 1;
    }
    $version = (string)($health['data']['version'] ?? '');
    cli_out('endpoint: ' . $client->base() . ' · version ' . ($version !== '' ? $version : 'unknown'));
    $assess = MediaVramProfile::assess(['devices' => $health['data']['devices']]);
    if ($assess['ok']) {
        cli_json($assess['data']);
    }
    return 0;
}
