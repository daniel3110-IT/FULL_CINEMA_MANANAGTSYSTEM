<?php

/**
 * Partial: Admin-Interface → System → RSS-News (Master + Quellen-Pflege)
 * (extracted from admin_system.php – Phase II S2-005 split, keeps the
 * host view under the 350-line cap). Controller variables live in scope.
 */

declare(strict_types=1);
?>
<!-- ===== RSS-News: Master + Quellen-Pflege ===== -->
<details class="ch-card ch-mb" id="sys-rss" open>
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('mail') ?> <?= e(__t('RSS-News-Feed (öffentliche News-Seite)', 'RSS news feed (public news page)')) ?>
        <span class="ch-badge ch-badge--<?= $rssMasterAktiv ? 'ok' : 'storniert' ?>">
            <?= $rssMasterAktiv ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?>
        </span>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Master-Schalter für den Abschnitt „Aktuelle Meldungen aus dem Netz“ sowie Pflege',
            'Master switch for the “Latest news from the web” section and maintenance'
        )) ?>
        <?= e(__t(
            'der Feed-Quellen (beliebig viele). Abruf erfolgt server-seitig mit 60-Minuten-',
            'of feed sources (any number). Fetching is server-side with a 60-minute'
        )) ?>
        <?= e(__t(
            'Cache; eine ausgefallene Quelle blendet sich automatisch aus. Der alte einzelne',
            'cache; a failed source hides itself automatically. The old single'
        )) ?>
        <?= e(__t(
            'Feed (Rev. 21,',
            'feed (Rev. 21,'
        )) ?> <code>news_rss_url</code>) <?= e(__t(
            'läuft automatisch als',
            'automatically runs as'
        )) ?>
        <?= e(__t(
            '„Standard-Feed“ weiter, solange hier noch keine eigene Quelle gepflegt ist.',
            '“standard feed” as long as no own source is maintained here yet.'
        )) ?>
    </p>
    <form method="post" action="<?= e(seite('admin_system')) ?>" class="ch-mb">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="rss_master_toggle">
        <?php if ($rssMasterAktiv) : ?>
            <button class="ch-btn ch-btn--danger" type="submit"
                    onclick="return confirm('<?= e(__t(
                        'RSS-News-Sektion wirklich deaktivieren?',
                        'Really disable the RSS news section?'
                    )) ?>');">
                <?= icon('close') ?> <?= e(__t('RSS-News deaktivieren', 'Disable RSS news')) ?>
            </button>
        <?php else : ?>
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= icon('check') ?> RSS-News aktivieren
            </button>
        <?php endif; ?>
    </form>

    <?php if ($rssBearbeitung !== null) : ?>
        <!-- Bearbeitung einer bestehenden Quelle -->
        <section class="ch-card ch-mb">
            <h2 class="ch-card__title"><?= e(__t(
                'Feed-Quelle bearbeiten:',
                'Edit feed source:'
            )) ?> <?= e($rssBearbeitung['name']) ?></h2>
            <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="rss_quelle_speichern">
                <input type="hidden" name="quelle_id" value="<?= (int)$rssBearbeitung['id'] ?>">
                <div class="ch-form-row">
                    <div class="ch-field"><label class="ch-label"><?= e(__t(
                        'Name (max. 60 Zeichen)',
                        'Name (max. 60 characters)'
                    )) ?></label>
                        <input class="ch-input" name="name" maxlength="60"
                               value="<?= e($rssBearbeitung['name']) ?>"></div>
                    <div class="ch-field"><label class="ch-label"><?= e(__t('Feed-URL *', 'Feed URL *')) ?></label>
                        <input class="ch-input" name="url" type="url" maxlength="255" required
                               value="<?= e($rssBearbeitung['url']) ?>"
                               placeholder="https://www.tagesschau.de/xml/rss2/"></div>
                </div>
                <p><label><input type="checkbox" name="aktiv" <?= $rssBearbeitung['aktiv'] ? 'checked' : '' ?>>
                    Quelle aktiv (Meldungen werden eingebunden)</label></p>
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
                    'Quelle speichern',
                    'Save source'
                )) ?></button>
                <a class="ch-btn" href="<?= e(seite('admin_system')) ?>"><?= icon('close') ?><?= e(__t(
                    'Abbrechen',
                    'Cancel'
                )) ?></a>
            </form>
        </section>
    <?php else : ?>
        <!-- Vorhandene Quellen -->
        <?php if ($rssQuellen === []) : ?>
            <p class="ch-text-muted">Noch keine eigene Feed-Quelle gepflegt
                (der Legacy-Feed aus Rev. 21 läuft ggf. noch als „Standard-Feed").</p>
        <?php else : ?>
            <div class="ch-table-scroll">
                <table class="ch-table">
                    <thead><tr><th><?= e(__t(
                        'Name',
                        'Name'
                    )) ?></th><th><?= e(__t(
                        'Feed-URL',
                        'Feed URL'
                    )) ?></th><th><?= e(__t(
                        'Status',
                        'Status'
                    )) ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rssQuellen as $q) : ?>
                        <tr>
                            <?php $chRssLegacy =
                                in_array(trim(konfiguration('rss_quellen', '')), ['', '[]'], true); ?>
                            <td><?= e($q['name']) ?><?php if ($chRssLegacy) : ?>
                                <br><small class="ch-text-muted"><?= e(__t(
                                    '(Legacy-Quelle aus Rev. 21)',
                                    '(legacy source from Rev. 21)'
                                )) ?></small>
                                <?php endif; ?></td>
                            <td><code><?= e($q['url']) ?></code></td>
                            <td><span class="ch-badge ch-badge--<?= $q['aktiv'] ? 'ok' : 'storniert' ?>">
                                    <?= $q['aktiv'] ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?></span></td>
                            <td class="ch-table__aktionen">
                                <!-- Einzeln umschalten: ein Klick genügt -->
                                <form method="post" action="<?= e(seite('admin_system')) ?>" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rss_quelle_toggle">
                                    <input type="hidden" name="quelle_id" value="<?= (int)$q['id'] ?>">
                                    <?php $chToggleCls = $q['aktiv'] ? 'ch-btn--danger' : 'ch-btn--primary'; ?>
                                    <button class="ch-btn ch-btn--small <?= $chToggleCls ?>" type="submit">
                                        <?= $q['aktiv'] ? __t(
                                            'Deaktivieren',
                                            'Deactivate'
                                        ) : __t(
                                            'Aktivieren',
                                            'Activate'
                                        ) ?>
                                    </button>
                                </form>
                                <a class="ch-btn ch-btn--small"
                                   href="<?= e(seite('admin_system', ['rss_edit' => (int)$q['id']])) ?>">
                                    <?= icon('edit') ?><?= e(__t(
                                       'Bearbeiten',
                                       'Edit'
                                   )) ?></a>
                                <form method="post" action="<?= e(seite('admin_system')) ?>" style="display:inline"
                                      onsubmit="return confirm('Feed-Quelle „<?= e($q['name']) ?>“ <?= e(__t(
                                          'wirklich löschen?',
                                          'really delete?'
                                      )) ?>');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rss_quelle_loeschen">
                                    <input type="hidden" name="quelle_id" value="<?= (int)$q['id'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                        <?= icon('trash') ?><?= e(__t(
                                        'Löschen',
                                        'Delete'
                                    )) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Neue Quelle hinzufügen -->
        <section class="ch-card ch-mb" style="margin-top:1rem;">
            <h2 class="ch-card__title"><?= e(__t('Neue Feed-Quelle hinzufügen', 'Add new feed source')) ?></h2>
            <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="rss_quelle_speichern">
                <div class="ch-form-row">
                    <div class="ch-field"><label class="ch-label"><?= e(__t(
                        'Name (optional, leer = Domain)',
                        'Name (optional, empty = domain)'
                    )) ?></label>
                        <input class="ch-input" name="name" maxlength="60" placeholder="<?= e(__t(
                            'z. B. Tagesschau',
                            'e.g. Tagesschau'
                        )) ?>"></div>
                    <div class="ch-field"><label class="ch-label"><?= e(__t('Feed-URL *', 'Feed URL *')) ?></label>
                        <input class="ch-input" name="url" type="url" maxlength="255" required
                               placeholder="https://www.tagesschau.de/xml/rss2/"></div>
                </div>
                <p><label><input type="checkbox" name="aktiv" checked> <?= e(__t(
                    'sofort aktiv schalten',
                    'activate immediately'
                )) ?></label></p>
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t(
                    'Quelle hinzufügen',
                    'Add source'
                )) ?></button>
            </form>
        </section>
    <?php endif; ?>
</details>
