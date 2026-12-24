<?php

/**
 * View: accessibility (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/accessibility.php).
 */

?>
<h1 class="ch-title">Barrierefreiheit</h1>
<p class="ch-text-muted ch-mb">
    CINEHAUS soll von möglichst vielen Menschen genutzt werden können.
    Diese Seite beschreibt den aktuellen Stand – eine vollständige WCAG-2.1-Konformität
    wird noch nicht Beansprucht; Rückmeldungen sind willkommen
    (Kontakt im <a href="<?= e(seite('imprint')) ?>">Impressum</a>).
</p>

<h2 class="ch-subtitle">Umgesetzte Maßnahmen</h2>
<ul class="ch-list">
    <li><strong>Sprunglink</strong> „Zum Inhalt springen" am Seitenanfang (Tastatur: erster Tab-Stopp).</li>
    <li><strong>Vollständige Tastatur-Bedienbarkeit:</strong> Navigation, Sitzplan-Auswahl und Formulare
        ohne Maus nutzbar; sichtbare Fokus-Stile.</li>
    <li><strong>Semantisches Markup:</strong> landmarks (header/nav/main/footer), heading-Hierarchie,
        <code>aria-current</code> in der Navigation, <code>aria-live</code> für Preisanzeigen.</li>
    <li><strong>Kontraste:</strong> helles Textfarbschema auf dunklem Grund (Design-System-Tokens),
        Farben werden nie als einziges Informationsmittel genutzt (z. B. Sitzplan-Legende mit Text).</li>
    <li><strong>Alternativtexte:</strong> posters, Icons (decorative via <code>aria-hidden</code>) und
        iframe-Titel.</li>
    <li><strong>Keine automatischen Movements/Carousels</strong> ohne Anhaltbarkeit; Skripte degradieren
        ohne JS (Formulare funktionieren server-seitig).</li>
</ul>

<h2 class="ch-subtitle">Bekannte Einschränkungen</h2>
<ul class="ch-list">
    <li>Der interaktive Sitzplan ist visualisierungsstark; eine rein listenbasierte
        Alternative (z. B. Tischansicht) ist in Planung.</li>
    <li>Eingebettete YouTube-Trailer folgen externen Barrierefreiheits-Richtlinien
        (werden nur geladen, wenn ein Trailer hinterlegt ist – <code>loading="lazy"</code>).</li>
</ul>