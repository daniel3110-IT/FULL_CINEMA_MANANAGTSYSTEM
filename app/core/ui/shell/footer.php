<?php

declare(strict_types=1);

// Rev. 71: Cinema Control Center standalone shell — close the minimal document (see header.php).
// Rev. 94: includes the login/logout routes of the control container.
$ccShellFooter = ((string)($aktiv ?? '')) === 'cinema_control'
    || (function_exists('app_modus') && app_modus() === 'control'
        && in_array((string)($aktiv ?? ''), ['login', 'logout'], true));
if ($ccShellFooter) {
    ?></main>
</body>
</html><?php
    return;
}

// Rev. 60A (T2.1): POS standalone shell — close the minimal document (see header.php).
// Rev. 94: includes the login/logout routes of the POS container.
$posShellFooter = in_array((string)($aktiv ?? ''), ['admin_pos', 'admin_pos_bon', 'kiosk'], true)
    || (function_exists('app_modus') && app_modus() === 'pos'
        && in_array((string)($aktiv ?? ''), ['login', 'logout'], true));
if ($posShellFooter) {
    ?></main>
</body>
</html><?php
    return;
}

// Rev. 39 (§5.1): include the chat widget only when the LLM integration is
// flagged ON, the AI kill-switch is on AND a provider is reachable.
// Thus in core-only operation (S0) NO chat icon appears and no
// additional network timeout is created (flag default = OFF).
$chatEinbinden = false;
// Rev. 115: the public customer chat widget is not served in the Management
// Center (admin container) — chat_status/chat_send are not in the admin route
// allowlist, so skipping the widget removes the recurring 404 poll.
$chatErlaubt = !(function_exists('app_modus') && app_modus() === 'admin');
if ($chatErlaubt && integration_enabled('llm') && konfiguration('ki_aktiv', '1') === '1') {
    // Rev. 57 (perf): release the session lock before the (cached) health probe
    // so concurrent requests of the same session are not queued behind it.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    require_once __DIR__ . '/../../../includes/llm_bridge.php';
    $chatEinbinden = (bool)((new LlmBridge())->health()['ok'] ?? false);
}
?>
</main>
<footer class="ch-footer">
    <nav class="ch-footer__nav"
         aria-label="<?= __t('Footer-Navigation (Sicherheitsnetz)', 'Footer navigation (safety net)') ?>">
        <a href="<?= e(seite('home')) ?>"><?= __t('Home', 'Home') ?></a> ·
        <a href="<?= e(seite('program')) ?>"><?= __t('Programm', 'Program') ?></a> ·
        <a href="<?= e(seite('gallery')) ?>"><?= __t('Galerie', 'Gallery') ?></a> ·
        <a href="<?= e(seite('news')) ?>"><?= __t('News', 'News') ?></a> ·
        <a href="<?= e(seite('specials')) ?>"><?= __t('Specials', 'Specials') ?></a> ·
        <a href="<?= e(seite('deals')) ?>"><?= __t('Deals', 'Deals') ?></a> ·
        <a href="<?= e(seite('vouchers')) ?>"><?= __t('Gutscheine', 'Vouchers') ?></a> ·
        <?php // Rev. 88: active state on the gastronomy footer links (header parity). ?>
        <?php $fa = static fn(string $ziel): string => (($aktiv ?? '') === $ziel)
            ? ' class="is-active" aria-current="page"' : ''; ?>
        <a href="<?= e(seite('gastronomie')) ?>"<?= $fa('gastronomie') ?>>
            <?= __t('Gastronomie', 'Gastronomy') ?>
        </a> ·
        <a href="<?= e(seite('bar')) ?>"<?= $fa('bar') ?>>
            <?= __t('Bar & Lounge', 'Bar & Lounge') ?>
        </a> ·
        <a href="<?= e(seite('snacks')) ?>"<?= $fa('snacks') ?>>
            <?= __t('Snacks &amp; Getränke', 'Snacks &amp; Drinks') ?>
        </a> ·
        <a href="<?= e(seite('seating_chart')) ?>"><?= __t('Saalplan', 'Seating chart') ?></a>
    </nav>
    <?php
    // Rev. P2 (UI-9): footer address driven from the Konfiguration (same source
    // as receipts/imprint) so it stays aligned with the configured location.
    $fussName    = trim((string)konfiguration('firma_name', 'CINEHAUS'));
    $fussStrasse = trim((string)konfiguration('firma_strasse', 'Altenhöferallee'));
    $fussOrt     = trim((string)konfiguration('firma_ort', '60438 Frankfurt-Nord-West'));
    if ($fussName === '') {
        $fussName = 'CINEHAUS';
    }
    $fussTeile = array_filter(
        [$fussName, $fussStrasse, $fussOrt],
        static fn(string $v): bool => $v !== ''
    );
    ?>
    <p class="ch-footer__kontakt"><?= e(implode(' · ', $fussTeile)) ?></p>
    <nav aria-label="<?= __t('Rechtliches', 'Legal') ?>">
        <a href="<?= e(seite('privacy')) ?>"><?= __t('Datenschutz', 'Privacy') ?></a> ·
        <a href="<?= e(seite('imprint')) ?>"><?= __t('Impressum', 'Imprint') ?></a> ·
        <a href="<?= e(seite('accessibility')) ?>"><?= __t('Barrierefreiheit', 'Accessibility') ?></a> ·
        <a href="<?= e(seite('reviews')) ?>"><?= __t('Rezensionen', 'Reviews') ?></a>
    </nav>
    <small id="copyright">&copy; CineHouse</small>
    <small class="ch-text-muted">Filmposter-Daten:
        <a href="https://www.themoviedb.org/" rel="noopener" target="_blank">TMDB</a>
        (This product uses the TMDB API but is not endorsed or certified by TMDB) –
        Attribution.</small>
    <?php // Rev. 25: Öffnungszeiten (Konfiguration, Admin-Interface → System) ?>
    <?php $oeffnungText = trim(konfiguration('oeffnung_zeit_text', '')); ?>
    <?php if ($oeffnungText !== '') : ?>
        <small class="ch-text-muted" id="oeffnungszeiten">
            <strong><?= __t('Öffnungszeiten', 'Opening hours') ?>:</strong> <?= e($oeffnungText) ?>
        </small>
    <?php endif; ?>
    <?php // Rev. 26/109/113: location note (Altenhöferallee) via konfiguration('standort_info_text') ?>
    <?php $standortText = trim(konfiguration('standort_info_text', '')); ?>
    <?php if ($standortText !== '') : ?>
        <small class="ch-text-muted" id="standort-hinweis">
            <strong><?= __t('Standort & Parken', 'Location & parking') ?>:</strong> <?= e($standortText) ?>
        </small>
    <?php endif; ?>
    <?php
    // Phase "Media": discreet ad footnote banner — one rotating web ad, public only.
    if (function_exists('app_modus') && in_array(app_modus(), ['public', 'all'], true)) {
        require_once __DIR__ . '/../../../includes/marketing_web_ads.php';
        echo renderMarketingAdFootnote();
    }
    ?>
</footer>
<?php
// Rev. 57 (perf): cache-busting via filemtime for all local JS assets.
$jsDir      = __DIR__ . '/../../../assets/js/';
$vCopyright = (int)(@filemtime($jsDir . 'copyright.js') ?: 1);
$vConsentJs = (int)(@filemtime($jsDir . 'consent.js') ?: 1);
$vMainJs    = (int)(@filemtime($jsDir . 'cinehaus.js') ?: 1);
$vRevealJs  = (int)(@filemtime($jsDir . 'reveal.js') ?: 1); // Rev. 84 (D1): scroll reveal
?>
<script src="assets/js/copyright.js?v=<?= $vCopyright ?>" defer></script>
<script src="assets/js/consent.js?v=<?= $vConsentJs ?>" defer></script>
<script type="module" src="assets/js/cinehaus.js?v=<?= $vMainJs ?>"></script>
<script src="assets/js/reveal.js?v=<?= $vRevealJs ?>" defer></script>
<?php if ($chatEinbinden) : ?>
<?php $vChatJs = (int)(@filemtime($jsDir . 'chat.js') ?: 1); ?>
<script type="module" src="assets/js/chat.js?v=<?= $vChatJs ?>"></script>
<?php endif; ?>
</body>
</html>
