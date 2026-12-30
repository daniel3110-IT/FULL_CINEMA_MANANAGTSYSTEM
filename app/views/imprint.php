<?php

/**
 * View: imprint (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/imprint.php).
 */

?>
<h1 class="ch-title">Impressum</h1>

<?php
// Rev. 109: owner & site address come from the same Konfiguration as the footer
// and receipts (firma_name / firma_strasse / firma_ort) — no placeholder text.
$impName     = trim((string)konfiguration('firma_name', 'CINEHAUS Kino- und Veranstaltungs-GmbH'));
$impStrasse  = trim((string)konfiguration('firma_strasse', 'Altenhöferallee'));
$impOrt      = trim((string)konfiguration('firma_ort', '60438 Frankfurt-Nord-West'));
$impStandort = trim((string)konfiguration('standort_info_text', ''));
if ($impName === '')    { $impName = 'CINEHAUS Kino- und Veranstaltungs-GmbH'; }
if ($impStrasse === '') { $impStrasse = 'Altenhöferallee'; }
if ($impOrt === '')     { $impOrt = '60438 Frankfurt-Nord-West'; }
?>
<h2 class="ch-subtitle">Verantwortlich für den Inhalt dieser Webseite (Eigentümer):</h2>
<address>
    <strong><?= e($impName) ?></strong><br>
    <?= e($impStrasse) ?><br>
    <?= e($impOrt) ?>
</address>

<h2 class="ch-subtitle">Standort</h2>
<p>
    CINEHAUS – Kinostandort <strong>Frankfurt-Nord-West</strong><br>
    <?= e($impStrasse) ?>, <?= e($impOrt) ?>
    <?php if ($impStandort !== '') : ?>
        <br><small class="ch-text-muted"><?= e($impStandort) ?></small>
    <?php endif; ?>
</p>
<p>
    TICKET HOTLINE 01234 56789 <span class="ch-text-danger">*</span><br>
    <small class="ch-text-danger">* (0,30&nbsp;&euro; pro Minute aus dem Festnetz; maximal 0,60&nbsp;&euro; pro Minute aus den Mobilfunknetzen)</small>
</p>

<h2 class="ch-subtitle">Lage (OpenStreetMap)</h2>
<div class="ch-aspect ch-aspect--wide ch-mb">
    <iframe title="Karte: CINEHAUS Frankfurt-Nord-West (OpenStreetMap)" loading="lazy"
            src="https://www.openstreetmap.org/export/embed.html?bbox=8.620%2C50.168%2C8.648%2C50.181&amp;layer=mapnik&amp;marker=50.174%2C8.634"
            style="border:0" allowfullscreen
            referrerpolicy="no-referrer-when-downgrade"></iframe>
</div>
<p><a href="https://www.openstreetmap.org/?mlat=50.174&amp;mlon=8.634#map=15/50.174/8.634"
       rel="noopener" target="_blank">Größere Karte bei OpenStreetMap anzeigen</a></p>

<h2 class="ch-subtitle">Haftungsausschluss</h2>

<h3 class="ch-subsubtitle">1. Inhalt des Onlineangebotes</h3>
<p>Der Autor übernimmt keinerlei Gewähr für die Aktualität, Korrektheit, Vollständigkeit oder Qualität der bereitgestellten Informationen. Haftungsansprüche gegen den Autor, welche sich auf Schäden materieller oder ideeller Art beziehen, die durch die Nutzung oder Nichtnutzung der dargebotenen Informationen bzw. durch die Nutzung fehlerhafter und unvollständiger Informationen verursacht wurden, sind grundsätzlich ausgeschlossen, sofern seitens des Autors kein nachweislich vorsätzliches oder grob fahrlässiges Verschulden vorliegt. Alle Angebote sind freibleibend und unverbindlich. Der Autor behält es sich ausdrücklich vor, Teile der Seiten oder das gesamte Angebot ohne gesonderte Ankündigung zu verändern, zu ergänzen, zu löschen oder die Veröffentlichung zeitweise oder endgültig einzustellen.</p>
<hr>

<h3 class="ch-subsubtitle">2. Verweise und Links</h3>
<p>Bei direkten oder indirekten Verweisen auf fremde Webseiten (Hyperlinks), die außerhalb des Verantwortungsbereiches des Autors liegen, würde eine Haftungsverpflichtung ausschließlich in dem Fall in Kraft treten, in dem der Autor von den Inhalten Kenntnis hat und es ihm technisch möglich und zumutbar wäre, die Nutzung im Falle rechtswidriger Inhalte zu verhindern. Der Autor erklärt hiermit ausdrücklich, dass zum Zeitpunkt der Linksetzung keine illegalen Inhalte auf den zu verlinkenden Seiten erkennbar waren. Auf die aktuelle und zukünftige Gestaltung, die Inhalte oder die Urheberschaft der gelinkten/verknüpften Seiten hat der Autor keinerlei Einfluss. Deshalb distanziert er sich hiermit ausdrücklich von allen Inhalten aller gelinkten/verknüpften Seiten, die nach der Linksetzung verändert wurden. Diese Feststellung gilt für alle weiteren Zugriffe und für die Haftung für fremde Inhalte.</p>
<hr>

<h3 class="ch-subsubtitle">3. Urheber- und Leistungsschutzrechte</h3>
<p>Das veröffentlichte Angebot dieser Website ist durch das Urheberrecht geschützt. Das Copyright für veröffentlichte, vom Autor selbst erstellte Objekte bleibt allein beim Autor der Seiten. Eine Vervielfältigung oder Verwendung solcher Grafiken, Tondokumente, Videosequenzen und Texte in anderen elektronischen oder gedruckten Publikationen ist ohne ausdrückliche Zustimmung des Autors nicht gestattet.</p>
<hr>

<h3 class="ch-subsubtitle">4. Datenschutz</h3>
<p>Sofern innerhalb des Internetangebotes die Möglichkeit zur Eingabe persönlicher oder geschäftlicher Daten (E-Mailadressen, Namen, Anschriften) besteht, so erfolgt die Preisgabe dieser Daten seitens des Nutzers auf ausdrücklich freiwilliger Basis. Die Inanspruchnahme und Bezahlung aller angebotenen Dienste ist – soweit technisch möglich und zumutbar – auch ohne Angabe solcher Daten bzw. unter Angabe anonymisierter Daten oder eines Pseudonyms gestattet. Die Nutzung der im Rahmen des Impressums oder vergleichbarer Angaben veröffentlichten Kontaktdaten wie Postanschriften, Telefon- und Faxnummern sowie E-Mailadressen durch Dritte zur Übersendung von nicht ausdrücklich angeforderter Information ist nicht gestattet. Rechtliche Schritte gegen die Versender von sogenannten Spam-Mails bei Verstößen gegen dieses Verbot sind ausdrücklich vorbehalten.</p>
<hr>

<h3 class="ch-subsubtitle">5. Rechtswirksamkeit dieses Haftungsausschlusses</h3>
<p>Dieser Haftungsausschluss ist als Teil des Internetangebotes zu betrachten, von dem aus auf diese Seite verwiesen wurde. Sofern Teile oder einzelne Formulierungen dieses Textes der geltenden Rechtslage nicht, nicht mehr oder nicht vollständig entsprechen sollten, bleiben die übrigen Teile des Dokumentes in ihrem Inhalt und ihrer Gültigkeit davon unberührt.</p>