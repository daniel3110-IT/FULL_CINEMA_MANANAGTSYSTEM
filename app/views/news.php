<?php

/**
 * View: news (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/news.php).
 */

declare(strict_types=1);

?>
<?php if ($newsModus === 'detail') : ?>
        <article class="ch-card">
            <p class="ch-text-muted">
                <span class="ch-badge"><?= e($eintrag['category']) ?></span>
                <?= e(date('d.m.Y', strtotime((string)$eintrag['published_at']))) ?>
                · <?= e(i18n_relativ((string)$eintrag['published_at'])) ?>
            </p>
            <h1 class="ch-title"><?= e($titel) ?></h1>
            <div><?= nl2br(e($text)) ?></div>
            <p class="ch-mb">
                <a class="ch-btn" href="<?= e(seite('news')) ?>">&larr; <?= __t('Zurück zu allen News', 'Back to all news') ?></a>
            </p>
        </article>
<?php else : ?>
    <h1 class="ch-title"><?= __t('News', 'News') ?></h1>
    <p class="ch-text-muted ch-mb">
        <?= __t(
            'Wichtige Infos rund um das CINEHAUS – Premieren, Specials und Haus News.',
            'Important information about CINEHAUS – premieres, specials and house news.'
        ) ?>
    </p>
    <?php
    // Rev. 107: localized RSS feed link (respects the active UI language).
    $rssFeedLang = in_array((string)($_GET['lang'] ?? ''), ['de', 'en'], true)
        ? (string)$_GET['lang'] : i18n_sprache();
    ?>
    <p class="ch-mb">
        <a class="ch-btn ch-btn--small" target="_blank" rel="noopener"
           href="<?= e(seite('news_rss', ['lang' => $rssFeedLang])) ?>">
            RSS · <?= e(__t('News-Feed', 'News feed')) ?> (<?= e(strtoupper($rssFeedLang)) ?>)
        </a>
    </p>

    <?php
    // Rev. 108: search & filter (keyword, category, date range).
    // Rev. 116: collapsible via native details/summary (no JS) — stays open while
    // filters are active so the applied filter values remain visible.
    $newsFilterActive = $newsSearchParam !== '' || $newsCategoryParam !== ''
        || $newsDateFrom !== '' || $newsDateTo !== '';
    ?>
    <details class="ch-card ch-mb"<?= $newsFilterActive ? ' open' : '' ?>>
        <summary class="ch-card__title">
            <?= icon('search') ?> <?= __t('Suche & Filter', 'Search & filters') ?>
            <?php if ($newsFilterActive) : ?>
                <span class="ch-badge"><?= e(__t('Filter aktiv', 'Filters active')) ?></span>
            <?php endif; ?>
        </summary>
        <form method="get" action="index.php" role="search">
            <input type="hidden" name="seite" value="news">
            <div class="ch-form-grid">
                <label class="ch-field">
                    <span><?= __t('Suche', 'Search') ?></span>
                    <input class="ch-input" type="search" name="search" maxlength="120"
                           value="<?= e($newsSearchParam) ?>"
                           placeholder="<?= e(__t('Stichwort, z. B. Premiere', 'Keyword, e.g. premiere')) ?>">
                </label>
                <label class="ch-field">
                    <span><?= __t('Kategorie', 'Category') ?></span>
                    <select class="ch-input" name="category">
                        <option value=""><?= __t('Alle Kategorien', 'All categories') ?></option>
                        <?php foreach ($validNewsCategories as $cat) : ?>
                            <option value="<?= e($cat) ?>"
                                <?= $newsCategoryParam === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="ch-field">
                    <span><?= __t('Von (Datum)', 'From (date)') ?></span>
                    <input class="ch-input" type="date" name="date_from" value="<?= e($newsDateFrom) ?>">
                </label>
                <label class="ch-field">
                    <span><?= __t('Bis (Datum)', 'To (date)') ?></span>
                    <input class="ch-input" type="date" name="date_to" value="<?= e($newsDateTo) ?>">
                </label>
            </div>
            <p class="ch-mb">
                <button class="ch-btn ch-btn--primary" type="submit"><?= __t('Suchen', 'Search') ?></button>
                <?php if ($newsFilterActive) : ?>
                    <a class="ch-btn" href="<?= e(seite('news')) ?>">
                        <?= __t('Filter zurücksetzen', 'Reset filters') ?></a>
                <?php endif; ?>
            </p>
        </form>
    </details>
    <?php foreach ($newsErrors as $newsError) : ?>
        <div class="ch-alert ch-alert--error" role="alert"><?= e($newsError) ?></div>
    <?php endforeach; ?>
    <?php if ($newsFilterActive) : ?>
        <p class="ch-text-muted ch-mb">
            <?= e(__t('Ergebnisse:', 'Results:')) ?> <strong><?= (int)$newsTotal ?></strong>
            <?php if ($newsSearchParam !== '') : ?>
                <?= e(__t('für', 'for')) ?> „<?= e($newsSearchParam) ?>“
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php // Rev. 57: two-column split view — left: internal news articles · right: RSS feed. ?>
    <div class="ch-news-split">
        <section class="ch-news-split__news" aria-label="<?= e(__t('News-Beiträge', 'News articles')) ?>">
            <?php if ($eintraege === []) : ?>
                <p>
                    <?php if ($newsFilterActive || $newsErrors !== []) : ?>
                        <?= __t('Keine Beiträge für die gewählten Filter gefunden.',
                            'No articles found for the selected filters.') ?>
                    <?php else : ?>
                        <?= __t('Derzeit keine News vorhanden.', 'No news at the moment.') ?>
                    <?php endif; ?>
                </p>
            <?php else : ?>
                <div class="ch-grid ch-grid--filme">
                    <?php foreach ($eintraege as $n) :
                        $titel = news_feld($n, 'title');
                        $text  = news_feld($n, 'text');
                        $kuerze = news_summary($n);
                        ?>
                        <article class="ch-card ch-card--film">
                            <p class="ch-text-muted">
                                <span class="ch-badge"><?= e($n['category']) ?></span>
                                <?= e(i18n_relativ((string)$n['published_at'])) ?>
                            </p>
                            <h2 class="ch-card__title"><?= e($titel) ?></h2>
                            <p class="ch-text-muted"><?= e($kuerze) ?></p>
                            <p class="ch-mb">
                            <small class="ch-text-muted"><?= e(date(
                                'd.m.Y',
                                strtotime((string)$n['published_at'])
                            )) ?></small>
                            </p>
                            <a class="ch-btn ch-btn--primary"
                               href="<?= e(seite('news', ['news' => (int)$n['id']])) ?>">
                                <?= __t('Weiterlesen', 'Read more') ?>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php // Rev. 108: pagination (20 per page, capped at 50 results). ?>
                <?php
                $newsPages = (int)ceil(min($newsTotal, 50) / $newsPerPage);
                if ($newsPages > 1) :
                    $pageBase = ['search' => $newsSearchParam, 'category' => $newsCategoryParam,
                        'date_from' => $newsDateFrom, 'date_to' => $newsDateTo];
                    ?>
                    <nav class="ch-mb" aria-label="<?= e(__t('Seiten', 'Pages')) ?>">
                        <?php if ($newsPage > 1) : ?>
                            <?php $prevUrl = seite('news', $pageBase + ['page' => $newsPage - 1]); ?>
                            <a class="ch-btn ch-btn--small" href="<?= e($prevUrl) ?>">&larr;
                                <?= __t('Zurück', 'Previous') ?></a>
                        <?php endif; ?>
                        <?php for ($p = max(1, $newsPage - 2); $p <= min($newsPages, $newsPage + 2); $p++) : ?>
                            <a class="ch-btn ch-btn--small<?= $p === $newsPage ? ' ch-btn--primary' : '' ?>"
                               href="<?= e(seite('news', $pageBase + ['page' => $p])) ?>"><?= $p ?></a>
                        <?php endfor; ?>
                        <?php if ($newsHasMore) : ?>
                            <?php $nextUrl = seite('news', $pageBase + ['page' => $newsPage + 1]); ?>
                            <a class="ch-btn ch-btn--small" href="<?= e($nextUrl) ?>">
                                <?= __t('Weiter', 'Next') ?> &rarr;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <aside class="ch-news-split__rss" aria-label="<?= e(__t('RSS-Feed', 'RSS feed')) ?>">
        <?php if ($rssMeldungen !== []) : ?>
            <!-- Rev. 21 (R4): Live-News aus dem konfigurierten RSS-Feed (server-seitig,
                 Cache 60 min). Links öffnen in neuem Tab; kein Tracking durch uns. -->
            <h2 class="ch-subtitle"><?= e(__t('Aktuelle Meldungen aus dem Netz', 'Latest news from the web')) ?></h2>
            <p class="ch-text-muted ch-mb">
                <?= __t(
                    'Automatisch eingebundene News per RSS (server-seitiger Abruf, 60-Minuten-Cache).',
                    'Automatically integrated news via RSS (server-side fetch, 60-minute cache).'
                ) ?>
            </p>
            <ul class="ch-stack">
                <?php foreach ($rssMeldungen as $meldung) : ?>
                    <li class="ch-card" style="margin:0 0 0.75rem 0;">
                        <p class="ch-text-muted" style="margin:0 0 0.25rem 0;">
                            <?php if ($meldung['datum'] !== '' && strtotime($meldung['datum']) !== false) : ?>
                                <span class="ch-badge"><?= e(date('d.m.Y H:i', strtotime($meldung['datum']))) ?></span>
                            <?php endif; ?>
                        </p>
                        <a href="<?= e($meldung['link']) ?>" target="_blank" rel="noopener nofollow"
                           class="ch-card__title"><?= e($meldung['titel']) ?></a>
                        <?php if ($meldung['beschreibung'] !== '') : ?>
                            <p class="ch-text-muted" style="margin:0.25rem 0 0;"><?= e($meldung['beschreibung']) ?>…</p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        </aside>
    </div><!-- /.ch-news-split -->
<?php endif; ?>
