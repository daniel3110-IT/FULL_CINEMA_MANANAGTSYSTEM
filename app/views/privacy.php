<?php

/**
 * View: privacy (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/privacy.php).
 */

?>
<h1 class="ch-title">Datenschutz</h1>

<div class="ch-stack">
    <section class="ch-card">
        <h2 class="ch-card__title">Welche Daten speisen wir?</h2>
        <ul class="ch-list">
            <li><strong>Konto (optional):</strong> E-Mail-Adresse (Login-Name),
                Anzeigename, Passwort als kryptischer Hash (argon2id).
                Kein Klartext-Passwort wird gespeichert.</li>
            <li><strong>Reservierungen:</strong> Name, E-Mail, gebuchte Sitze,
                Vorstellung – gespeichert nur zur Durchführung der Reservierung.</li>
            <li><strong>Gästebuch:</strong> von Ihnen freiwillig angegebener
                Name, E-Mail und Rezensionstext.</li>
            <li><strong>Technische Daten:</strong> beim Login werden E-Mail +
                IP-Adresse zeitlich begrenzt geloggt (Missbrauchsschutz/Rate-Limiting).</li>
        </ul>
    </section>

    <section class="ch-card">
        <h2 class="ch-card__title">Zweckbindung &amp; Aufbewahrung</h2>
        <p>Die Daten werden ausschließlich zur Bereitstellung der Kino-dienste
            (Reservierung, Konto, Gästebuch) verwendet – keine Weitergabe an Dritte,
            keine Werbung. Reservierungen bleiben als Historie erhalten; auf Antrag
            (löschung) werden Personenbezüge einer Reservierung anonymisiert
            (DSGVO-Auskunfts-/Löschrecht).</p>
        <p><strong>Aufbewahrung der Betriebs-/Logdaten</strong> (Rev. 46, G-6;
            automatisch bereinigt durch <code>cli/prune.php</code>):</p>
        <ul class="ch-list">
            <li>KI-Aufrufprotokoll (<code>KiLog</code>): 90 Tage</li>
            <li>REST-API-Zugriffslog (<code>ApiZugriff</code>): 30 Tage</li>
            <li>Login-Fehlversuche (<code>LoginVersuch</code>): 30 Tage</li>
            <li>KI-Chatverlauf (<code>ChatNachricht</code>): 30 Tage</li>
            <li>Idempotency-Keys (<code>ApiIdempotenz</code>): 1 Tag</li>
        </ul>
    </section>

    <section class="ch-card">
        <h2 class="ch-card__title">Ihre Rechte</h2>
        <p>Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17)
            und Einschränkung (Art. 18): Wenden Sie sich bitte an die im
            <a href="<?= e(seite('imprint')) ?>">Impressum</a> genannten Kontaktdaten.</p>
    </section>

    <section class="ch-card">
        <h2 class="ch-card__title">Cookies &amp; Sessions</h2>
        <p>Nur wenn Sie ein Konto anlegen: eine technische Session-Cookie
            (<code>httponly</code>, <code>SameSite=Lax</code>) für die Anmeldung.
            Keine Tracking-Cookies, keine externen CDN-Bibliotheken mehr
            (seit Rev. 5: vollständiges Eigenbau-Design).</p>
    </section>

    <section class="ch-card">
        <h2 class="ch-card__title">Einwilligungsbanner (Rev. 11)</h2>
        <p>Beim Erstbesuch fragen wir in einem Banner nach Ihrer Einwilligung für
            <strong>Notwendig</strong> (Betrieb: Session, Sitzplanung), <strong>Funktional</strong>,
            <strong>Statistik</strong> und <strong>Marketing</strong>. Ihre Wahl wird lokal
            (Browser-Speicher, 180 Tage) abgelegt und kann jederzeit über die Browser-Einstellungen
            widerrufen und neu abgefragt werden. Ohne Einwilligung laden wir keine externen
            Inhalte – eingebettete Trailer (z. B. YouTube) bleiben dann Link-Vorschauen.</p>
    </section>

    <section class="ch-card">
        <h2 class="ch-card__title">KI-Chat „Kinobot" (Rev. 9–11)</h2>
        <p>Im KI-Chat gestellte Fragen werden zur Verlaufs-Protokollierung gespeichert
            (Session-Bindung; bei angemeldetem Konto zusätzlich Ihrem Benutzerkonto zugeordnet).
            Die Kontakt-Anfrage („Mit einem Menschen sprechen") speichert Name, E-Mail und Nachricht
            zur Bearbeitung. Speicherdauer und Löschung auf Antrag: siehe „Zweckbindung &amp;
            Aufbewahrung" sowie Ihre Rechte unten. Der Chat weist darauf hin, dass er KI-gestützt ist.</p>
    </section>
</div>
