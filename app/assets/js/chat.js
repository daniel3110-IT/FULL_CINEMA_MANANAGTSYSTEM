// CINEHAUS-Kinobot (Rev. 10): modernes Chat-UI – schwebendes Dock-Icon unten
// rechts auf ALLEN Seiten, Slide-over-Panel mit Prompt-Chips, sichtbarem
// Arbeits-Status („Durchsucht Wissensdatenbank…"), Stopp-/Neu-Generieren-Button,
// Quellen-Chips der Wissensbasis und Handover-Button „Mit einem Menschen
// sprechen". Kein Framework, ES-Modul; Styles: assets/css/chat.css (Tokens).
(async function () {
    // Rev. 72 (Slice 1): Kassensystem (POS) is a bot-free zone — the CINEHAUS-Bot
    // widget, its scripts and UI hooks must NEVER appear in the POS workspace.
    // Abort BEFORE any network call or DOM insert (defense in depth: footer.php
    // already skips chat.js for the standalone POS shell).
    if (document.querySelector('[data-pos-root]') || document.body.classList.contains('ch-pos-body')) {
        return;
    }

    // Rev. 71 (Slice 2): bilingual UI strings via <html lang> (de default, en active).
    const CH_EN = (document.documentElement.lang || 'de').toLowerCase().indexOf('en') === 0;
    const L = (de, en) => (CH_EN ? en : de);

    let status;
    try {
        const res = await fetch('index.php?seite=chat_status', { credentials: 'same-origin' });
        if (!res.ok) { return; }
        status = await res.json();
    } catch (err) {
        return;   // Endpunkt nicht erreichbar → Widget bleibt unsichtbar.
    }
    if (!status || !status.aktiv) { return; }   // ki_aktiv=0 → kein Icon.

    // Schnellaktionen (Prompt-Chips/Starterfragen) statt leerem Eingabefeld.
    const CHIPS = [
        'Was läuft heute?',
        'Preise & Sitzklassen',
        'Öffnungszeiten',
        'Wie reserviere ich?',
        'Snacks & Menüs'
    ];

    // --- Dock-Button ------------------------------------------------------------
    const knopf = document.createElement('button');
    knopf.type = 'button';
    knopf.className = 'ch-chat-knopf';
    knopf.setAttribute('aria-label', 'KI-Chat mit dem CINEHAUS-Bot öffnen');
    knopf.setAttribute('aria-expanded', 'false');
    // AI-Icon: eigenes SVG (Sprechblase + KI-Funklen, assets/img/cinema_assets/chat/ai-chat.svg)
    // mit kleinem "KI"-Zusatz-Badge (Styles: chat.css).
    knopf.innerHTML = '<img class="ch-chat-knopf-svg" src="assets/img/cinema_assets/chat/ai-chat.svg" alt="" '
        + 'aria-hidden="true">'
        + '<span class="ch-chat-knopf-ai" aria-hidden="true">KI</span>';

    // --- Slide-over-Panel -------------------------------------------------------
    const panel = document.createElement('section');
    panel.className = 'ch-chat-panel is-geschlossen';
    // Rev. P2 (UI-8): modale Dialog-Semantik fuer die Fokus-Falle.
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'true');
    panel.setAttribute('aria-label', 'Chat mit dem CINEHAUS-Bot');
    panel.innerHTML = `
        <header class="ch-chat-kopf">
            <strong>CINEHAUS-Bot</strong>
            <small>KI-gestützt · ohne Gewähr</small>
            <button type="button" class="ch-chat-schliessen" aria-label="Chat schließen">×</button>
        </header>
        <p class="ch-chat-status" role="status" aria-live="polite" hidden></p>
        <div class="ch-chat-log" role="log" aria-live="polite"></div>
        <div class="ch-chat-chips" aria-label="Schnellfragen"></div>
        <div class="ch-chat-aktionen">
            <button type="button" class="ch-btn ch-btn--small ch-chat-stopp" hidden>Stopp</button>
            <button type="button" class="ch-btn ch-btn--small ch-chat-neu" hidden>Neu generieren</button>
            <button type="button" class="ch-btn ch-btn--small ch-chat-mensch"
                    title="Persönliche Hilfe im selben Gespräch – das Team antwortet meist am nächsten Tag">
                    Mit einem Menschen sprechen</button>
        </div>
        <form class="ch-chat-kontakt is-geschlossen">
            <label class="ch-visually-hidden" for="ch-chat-kontakt-name">Dein Name</label>
            <input id="ch-chat-kontakt-name" name="name" maxlength="150" placeholder="Dein Name" required>
            <label class="ch-visually-hidden" for="ch-chat-kontakt-email">Deine E-Mail-Adresse</label>
            <input id="ch-chat-kontakt-email" name="email" type="email" maxlength="254" placeholder="Deine E-Mail-Adresse" required>
            <label class="ch-visually-hidden" for="ch-chat-kontakt-nachricht">Deine Anfrage</label>
            <textarea id="ch-chat-kontakt-nachricht" name="nachricht" rows="2" maxlength="1000"
                      placeholder="Worum geht's? Das Team meldet sich meist am nächsten Tag." required></textarea>
            <button class="ch-btn ch-btn--primary ch-btn--small" type="submit">Anfrage senden</button>
        </form>
        <form class="ch-chat-formular">
            <label class="ch-visually-hidden" for="ch-chat-frage">Frage an den CINEHAUS-Bot</label>
            <input id="ch-chat-frage" name="frage" autocomplete="off" maxlength="500" placeholder="Frage stellen …" required>
            <button class="ch-btn ch-btn--primary" type="submit">Senden</button>
        </form>`;
    document.body.append(knopf, panel);

    const log        = panel.querySelector('.ch-chat-log');
    const statusFeld = panel.querySelector('.ch-chat-status');
    const chipBox    = panel.querySelector('.ch-chat-chips');
    const eingabe    = panel.querySelector('#ch-chat-frage');
    const form       = panel.querySelector('.ch-chat-formular');
    const stoppKnopf = panel.querySelector('.ch-chat-stopp');
    const neuKnopf   = panel.querySelector('.ch-chat-neu');

    let laufenderAbort = null;   // AbortController der laufenden Anfrage
    let letzteFrage    = '';     // Für „Neu generieren".

    // --- Öffnen/Schließen -------------------------------------------------------
    knopf.addEventListener('click', function () {
        const offen = !panel.classList.toggle('is-geschlossen');
        knopf.setAttribute('aria-expanded', offen ? 'true' : 'false');
        if (offen) {
            if (log.childElementCount === 0) {
                blase('bot', 'Hallo! Ich bin der CINEHAUS-Bot – rund um die Uhr für dich da. '
                    + 'Frag mich zum Filmprogramm, zu Preisen, Öffnungszeiten oder zur Reservierung. '
                    + 'Für persönliche Hilfe gibt es den Knopf „Mit einem Menschen sprechen".');
            }
            eingabe.focus();
        }
    });
    panel.querySelector('.ch-chat-schliessen').addEventListener('click', function () {
        panel.classList.add('is-geschlossen');
        knopf.setAttribute('aria-expanded', 'false');
        knopf.focus();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !panel.classList.contains('is-geschlossen')) {
            panel.classList.add('is-geschlossen');
            knopf.setAttribute('aria-expanded', 'false');
            knopf.focus();
        }
    });

    // Rev. P2 (UI-8): Fokus-Falle – Tab/Shift+Tab zirkulieren innerhalb des
    // offenen Chat-Panels, damit der Tastaturfokus nicht in die Seite entweicht.
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Tab' || panel.classList.contains('is-geschlossen')) {
            return;
        }
        const fokussierbar = Array.prototype.slice.call(
            panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), '
                + 'textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )
        ).filter(function (el) { return el.offsetParent !== null; });
        if (fokussierbar.length === 0) {
            return;
        }
        const erster = fokussierbar[0];
        const letzter = fokussierbar[fokussierbar.length - 1];
        if (event.shiftKey && document.activeElement === erster) {
            event.preventDefault();
            letzter.focus();
        } else if (!event.shiftKey && document.activeElement === letzter) {
            event.preventDefault();
            erster.focus();
        }
    });

    /** Chat-Blase anhängen; bei Bot-Antworten optional Quellen-Chips + Intent-Aktion. */
    function blase(wer, text, quellen, aktion) {
        const p = document.createElement('p');
        p.className = 'ch-chat-nachricht ch-chat-nachricht--' + wer;
        p.textContent = text;
        log.append(p);
        if (wer === 'bot' && Array.isArray(quellen) && quellen.length > 0) {
            const box = document.createElement('div');
            box.className = 'ch-chat-quellen';
            for (const titel of quellen) {
                const chip = document.createElement('span');
                chip.className = 'ch-chat-quellen-chip';
                chip.textContent = '\u{1F4C4} ' + titel;
                box.append(chip);
            }
            log.append(box);
        }
        /* Rev. 46 (H-9): strukturierte Aktion als Link-Chip (Whitelist-Typen). */
        if (wer === 'bot' && aktion && typeof aktion === 'object'
                && typeof aktion.url === 'string'
                && ['kombi_vorschlag', 'reservierung_start'].indexOf(aktion.typ) !== -1) {
            const box = document.createElement('p');
            box.className = 'ch-chat-aktion';
            const link = document.createElement('a');
            link.className = 'ch-chat-chip';
            link.href = aktion.url;
            link.textContent = (typeof aktion.label === 'string' && aktion.label !== '')
                ? aktion.label
                : 'Öffnen';
            box.append(link);
            log.append(box);
        }
        log.scrollTop = log.scrollHeight;
        return p;
    }

    /** Dezente Statuszeile (sichtbarer Denk-/Tool-Status). */
    function statusZeile(text) {
        statusFeld.hidden = text === '';
        statusFeld.textContent = text;
    }

    /** Prompt-Chips einmalig unterbringen. */
    function chipsAnzeigen() {
        chipBox.innerHTML = '';
        for (const frage of CHIPS) {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'ch-chat-chip';
            chip.textContent = frage;
            chip.addEventListener('click', function () { senden(frage); });
            chipBox.append(chip);
        }
    }
    chipsAnzeigen();

    /* Rev. 25 (Kundenwunsch): administratorgesteuerte Schnellfragen nachladen
     * (Admin-Interface → System → Chat-Schnellfragen). Bei Fehler oder leerer Liste
     * bleiben die eingebauten Standard-Chips stehen. */
    (async function vorschlaegeLaden() {
        try {
            const res = await fetch('index.php?seite=chat_vorschlaege', { credentials: 'same-origin' });
            if (!res.ok) { return; }
            const daten = await res.json();
            const liste = Array.isArray(daten && daten.vorschlaege) ? daten.vorschlaege.filter(Boolean) : [];
            if (liste.length === 0) { return; }
            chipBox.innerHTML = '';
            for (const frage of liste.slice(0, 8)) {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'ch-chat-chip';
                chip.textContent = frage;
                chip.addEventListener('click', function () { senden(frage); });
                chipBox.append(chip);
            }
        } catch (err) { /* Fallback: eingebaute CHIPS bleiben aktiv */ }
    })();

    /** Detect active locale from <html lang> attribute (Rev. 43). */
    function aktuelleSprache() {
        var htmlLang = document.documentElement.lang || 'de';
        return htmlLang.substring(0, 2) === 'en' ? 'en' : 'de';
    }

    /** Frage senden: sichtbarer Status, abbrechbar, Quellen-Chips auswerten. */
    async function senden(frage) {
        frage = String(frage ?? eingabe.value).trim();
        if (frage === '' || laufenderAbort !== null) { return; }
        eingabe.value = '';
        chipBox.hidden = true;
        neuKnopf.hidden = true;
        letzteFrage = frage;
        blase('benutzer', frage);
        const wartet = blase('bot', '…');
        wartet.classList.add('is-wartet');
        statusZeile(aktuelleSprache() === 'en' ? 'Searching knowledge base …' : 'Durchsucht Wissensdatenbank …');

        laufenderAbort = new AbortController();
        stoppKnopf.hidden = false;
        stoppKnopf.onclick = function () {
            if (laufenderAbort !== null) { laufenderAbort.abort(); }
        };

        try {
            // Nach 1,2 s auf den zweiten Arbeits-Schritt umschalten.
            const statusTimer = setTimeout(function () {
                statusZeile('Antwort wird erzeugt …');
            }, 1200);
            const res = await fetch('index.php?seite=chat_send', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ frage: frage, csrf: status.csrf, locale: aktuelleSprache() }),
                signal: laufenderAbort.signal
            });
            clearTimeout(statusTimer);
            const daten = await res.json().catch(function () { return null; });
            wartet.remove();
            statusZeile('');
            if (!res.ok || !daten || typeof daten.antwort !== 'string') {
                blase('bot', daten && daten.fehler ? daten.fehler : 'Der Bot ist gerade nicht erreichbar.');
            } else {
                blase('bot', daten.antwort, daten.quellen, daten.aktion);
                neuKnopf.hidden = false;
            }
        } catch (err) {
            wartet.remove();
            statusZeile('');
            if (err && err.name === 'AbortError') {
                blase('bot', 'Abgebrochen.');
                neuKnopf.hidden = false;
            } else {
                blase('bot', 'Verbindungsproblem – bitte später erneut versuchen.');
            }
        } finally {
            laufenderAbort = null;
            stoppKnopf.hidden = true;
            stoppKnopf.onclick = null;
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        senden();
    });
    neuKnopf.addEventListener('click', function () {
        if (letzteFrage !== '') { senden(letzteFrage); }
    });

    // --- Handover: „Mit einem Menschen sprechen" (Rev. 10) ----------------------
    // Klappt ein Inline-Formular (Name/E-Mail/Nachricht) aus; die Anfrage landet
    // über chat_kontakt im Admin-Interface (Gästebuch). Läuft auch bei ki_aktiv=0.
    const menschKnopf = panel.querySelector('.ch-chat-mensch');
    const kontaktForm = panel.querySelector('.ch-chat-kontakt');
    menschKnopf.addEventListener('click', function () {
        const auf = !kontaktForm.classList.toggle('is-geschlossen');
        if (auf) { kontaktForm.querySelector('#ch-chat-kontakt-name').focus(); }
    });
    kontaktForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        const payload = {
            name:      kontaktForm.querySelector('#ch-chat-kontakt-name').value.trim(),
            email:     kontaktForm.querySelector('#ch-chat-kontakt-email').value.trim(),
            nachricht: kontaktForm.querySelector('#ch-chat-kontakt-nachricht').value.trim(),
            csrf:      status.csrf
        };
        try {
            const res = await fetch('index.php?seite=chat_kontakt', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const erg = await res.json().catch(function () { return null; });
            if (res.ok && erg && typeof erg.hinweis === 'string') {
                kontaktForm.classList.add('is-geschlossen');
                kontaktForm.reset();
                blase('bot', erg.hinweis);
            } else {
                blase('bot', erg && erg.fehler ? erg.fehler : 'Die Anfrage konnte nicht gesendet werden.');
            }
        } catch (err) {
            blase('bot', 'Verbindungsproblem – bitte später erneut versuchen.');
        }
    });
})();