<?php

/**
 * Rev. 108: Seed script — marketing demo data (Dev/Test only, idempotent).
 * Run: php dev_and_test/tes_seed/seed_marketing.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../app/db.php';

$pdo = pdo();
$pdo->beginTransaction();
try {
    // Campaigns (5)
    $camps = [
        ['Horror Night Oktober', 'active', '2026-10-01', '2026-10-31', 8, ['web', 'lobby', 'preshow', 'social']],
        ['Summer Blockbuster', 'completed', '2026-06-01', '2026-08-31', 5, ['web', 'lobby', 'social', 'email']],
        ['Christmas Classics', 'draft', '2026-12-01', '2026-12-31', 6, ['web', 'lobby', 'email', 'print']],
        ['Kids Matinee Weekend', 'active', '2026-12-01', '2027-03-31', 4, ['web', 'social', 'whatsapp']],
        ['VIP Premiere Gala', 'draft', '2027-03-01', '2027-03-31', 9, ['web', 'lobby', 'preshow', 'print']],
    ];
    $ins = $pdo->prepare(
        'INSERT INTO marketing_campaigns (name, status, start_date, end_date, priority, target_channel, target_audience)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($camps as $c) {
        $ins->execute([$c[0], $c[1], $c[2], $c[3], $c[4], json_encode($c[5]), json_encode(['genre' => '', 'event_type' => ''])]);
    }

    // Ads (8) referencing Tier-1 generated assets
    $ads = [
        ['FizzPop Logo', 'poster', 'marketing/ads/fake-brands/logo-fizzpop.svg', ['web', 'lobby'], 5],
        ['CineCrunch Banner', 'banner', 'marketing/ads/fake-brands/banner-cinecrunch-horizontal.svg', ['web'], 4],
        ['TempusLux Poster', 'poster', 'marketing/ads/fake-brands/logo-tempuslux.svg', ['lobby', 'preshow'], 6],
        ['RetroVision Banner', 'banner', 'marketing/ads/fake-brands/banner-retrovision-horizontal.svg', ['web', 'social'], 3],
        ['KinoPerle Sponsor', 'commercial', 'marketing/ads/fake-brands/logo-kino-perle.svg', ['web', 'lobby'], 2],
        ['CINEHAUS Lynx Mascot', 'poster', 'marketing/mascots/reference-templates/mascot-owl-reference-front.svg', ['web', 'social'], 7],
        ['Horror Night Key Art', 'poster', 'marketing/poster-001-horror-night.svg', ['web', 'lobby'], 8],
        ['VIP Gala Banner', 'banner', 'marketing/ads/web-banners/vip-gala.svg', ['web'], 9],
    ];
    $insAd = $pdo->prepare(
        'INSERT INTO marketing_ads (title, type, media_path, assign_channel, enabled, priority, start_date, end_date)
         VALUES (?, ?, ?, ?, 1, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY))'
    );
    foreach ($ads as $a) {
        $insAd->execute([$a[0], $a[1], $a[2], json_encode($a[3]), $a[4]]);
    }

    // Promo codes (6)
    $codes = [
        ['CH-MKT-HORROR10', 'discount_pct', 10.00, 100],
        ['CH-MKT-COMBO5', 'combo_deal', 5.00, 200],
        ['CH-MKT-KIDS2FOR1', 'combo_deal', 0.00, 50],
        ['CH-MKT-VIP20', 'discount_fixed', 20.00, 30],
        ['CH-MKT-FREEPOP', 'free_item', 0.00, 500],
        ['CH-MKT-CLASSICS15', 'discount_pct', 15.00, 80],
    ];
    $insCode = $pdo->prepare(
        'INSERT IGNORE INTO promo_codes (code, type, value, usage_limit, valid_from, valid_until, active)
         VALUES (?, ?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 180 DAY), 1)'
    );
    foreach ($codes as $c) {
        $insCode->execute($c);
    }

    // Social posts (4)
    $insSoc = $pdo->prepare(
        "INSERT INTO social_posts (platform, caption, hashtags, aspect_ratio, status) VALUES (?, ?, ?, ?, 'draft')"
    );
    $insSoc->execute(['instagram_reels', 'Horror Night is coming - save your seat!', '#cinehaus #horrornight', '9:16']);
    $insSoc->execute(['facebook_post', 'Kids Matinee weekend - family fun!', '#kids #matinee', '1:1']);
    $insSoc->execute(['tiktok', 'Behind the scenes of the projection booth', '#cinema #bts', '9:16']);
    $insSoc->execute(['youtube_shorts', 'VIP Premiere Gala teaser', '#vip #premiere', '9:16']);

    // Email campaign (1)
    $pdo->prepare(
        "INSERT INTO email_campaigns (name, subject_line, body_template, recipient_filter, status)
         VALUES (?, ?, ?, ?, 'draft')"
    )->execute([
        'Weekly Programme', 'Diese Woche im CINEHAUS',
        '<h1>Hallo {{cinema_name}}</h1><p>{{program_this_week}}</p>', json_encode(['segment' => 'opt_in']),
    ]);

    // Messenger broadcast (1)
    $pdo->prepare(
        "INSERT INTO messenger_broadcasts (message_text, deep_link, target_audience, status, opt_in_required)
         VALUES (?, ?, ?, 'draft', 1)"
    )->execute(['Sneak Preview heute 20:15! Jetzt Tickets sichern.', '/program', json_encode(['segment' => 'opt_in'])]);

    $pdo->commit();
    echo "seed_marketing: campaigns=5 ads=8 promos=6 social=4 email=1 broadcast=1 OK\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_marketing failed: ' . $e->getMessage() . "\n");
    exit(1);
}
