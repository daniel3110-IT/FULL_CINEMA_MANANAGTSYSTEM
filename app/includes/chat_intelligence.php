<?php

/**
 * Chat intelligence layer (Rev. 108) — deterministic FAQ fast path.
 *
 * The cinema bot answers recurring questions directly from a curated intent
 * table (top-20 intents, DE/EN) BEFORE the expensive AI + RAG round-trip:
 *   - chat_intelligence_antwort() returns a reply when an intent matches,
 *     otherwise null → the AI flow takes over.
 *   - chat_intelligence_eskalation() provides the human-handover hint.
 * Defensive pattern: total functions — no throws, returns null/strings.
 */

declare(strict_types=1);

/**
 * Intent table: id, keyword substrings, DE/EN replies and an optional route.
 *
 * @return list<array{id:string,keys:list<string>,de:string,en:string,route:?string}>
 */
function chat_intelligence_absichten(): array
{
    return [
        ['id' => 'oeffnungszeiten', 'keys' => ['öffnungszeit', 'geöffnet', 'wann offen', 'opening hours', 'open today'],
            'de' => 'Wir haben Mo–Do 11:00–23:30, Fr–Sa 11:00–03:00 und So 11:00–23:30 geöffnet. '
                . 'Die Kasse schließt 30 Minuten nach Beginn der letzten Vorstellung.',
            'en' => 'We are open Mon–Thu 11:00–23:30, Fri–Sat 11:00–03:00 and Sun 11:00–23:30. '
                . 'The box office closes 30 minutes after the last screening starts.',
            'route' => 'home'],
        ['id' => 'parken', 'keys' => ['parken', 'parkplatz', 'parkhaus', 'parking', 'garage'],
            'de' => 'Direkt unter dem Kino liegt die Cinehaus-Garage (420 Plätze, 12 barrierefrei, '
                . '8 E-Ladestationen). Die ersten 3 Stunden kosten 2,50 € – Kinogäste erhalten '
                . '50 % Ermäßigung gegen Vorlage des Tickets.',
            'en' => 'The Cinehaus garage is directly beneath the cinema (420 spaces, 12 accessible, '
                . '8 EV chargers). The first 3 hours cost EUR 2.50 — cinema guests get 50 % off '
                . 'with a ticket.',
            'route' => 'faq'],
        ['id' => 'kontakt', 'keys' => ['telefon', 'kontakt', 'erreichbar', 'phone', 'contact'],
            'de' => 'Sie erreichen uns telefonisch Mo–Sa von 12:00 bis 18:00 Uhr unter 069 1234 5678 '
                . 'oder jederzeit über das Kontaktformular.',
            'en' => 'You can reach us by phone Mon–Sat from 12:00 to 18:00 at 069 1234 5678 '
                . 'or via the contact form at any time.',
            'route' => 'faq'],
        ['id' => 'online_buchung',
            'keys' => ['online buchen', 'wie buchen', 'reservieren', 'book online', 'how to book'],
            'de' => 'Online buchen: Film und Vorstellung wählen, Sitze im Saalplan anklicken, optional '
                . 'Snacks im Kombi-Builder ergänzen und bezahlen. Sie erhalten sofort QR-Ticket '
                . 'und Bestätigung per E-Mail.',
            'en' => 'To book online: pick film and showtime, click your seats on the seat map, '
                . 'optionally add snacks in the combo builder and pay. You get the QR ticket '
                . 'and confirmation by email instantly.',
            'route' => 'program'],
        ['id' => 'stornierung', 'keys' => ['stornier', 'umbuch', 'cancel', 'rebook'],
            'de' => 'Online gebuchte Tickets können bis 30 Minuten vor Vorstellungsbeginn kostenlos '
                . 'storniert werden – über den Link in der Bestätigungsmail. Umbuchungen sind '
                . 'an der Kasse bis 60 Minuten vorher möglich.',
            'en' => 'Online tickets can be cancelled free of charge up to 30 minutes before the start '
                . 'via the link in the confirmation email. Rebooking is possible at the box office '
                . 'up to 60 minutes before.',
            'route' => 'faq'],
        ['id' => 'sitzplatz', 'keys' => ['sitzplatz', 'saalplan', 'sitz auswählen', 'seat'],
            'de' => 'Jeder Saal hat einen interaktiven Sitzplan. Sitzklassen: Standard, Komfort, Loge '
                . '– Pärchensitze werden nur paarweise abgegeben (4 € Zuschlag pro Platz). '
                . 'Rollstuhlplätze sind markiert.',
            'en' => 'Every hall has an interactive seat map. Seat classes: Standard, Comfort, Loge — '
                . 'couple seats are sold in pairs only (EUR 4 surcharge per seat). '
                . 'Wheelchair spaces are marked.',
            'route' => 'faq'],
        ['id' => 'ermaessigung', 'keys' => ['ermäßig', 'rabatt', 'schüler', 'student', 'discount'],
            'de' => 'Schüler, Studierende und Azubis erhalten 20 % Rabatt auf Standard-Tickets gegen '
                . 'Nachweis. Senioren ab 65 zahlen ermäßigt im Seniorenkino mittwochs 14 Uhr. '
                . 'Rabatte sind nicht kombinierbar.',
            'en' => 'Pupils, students and trainees get 20 % off standard tickets with valid ID. '
                . 'Seniors 65+ pay reduced prices at the senior cinema Wednesdays 14:00. '
                . 'Discounts cannot be combined.',
            'route' => 'faq'],
        ['id' => 'gutschein', 'keys' => ['gutschein', 'voucher', 'geschenkkarte', 'gift card'],
            'de' => 'Gutscheine gibt es als Betrags- oder Prozentgutschein an der Kasse und online '
                . '(Format CH-XXXX-XXXX). Sie sind 3 Jahre gültig und werden im Kombi-Builder '
                . 'oder an der Kasse eingelöst.',
            'en' => 'Vouchers are available as value or percentage vouchers at the box office '
                . 'and online (format CH-XXXX-XXXX). Valid for 3 years and redeemable in the '
                . 'combo builder or at the box office.',
            'route' => 'vouchers'],
        ['id' => 'zahlung', 'keys' => ['bezahl', 'zahlung', 'paypal', 'kreditkarte', 'payment'],
            'de' => 'Wir akzeptieren PayPal, Kreditkarte (Visa/Mastercard), Debitkarte und im Kino '
                . 'Bargeld. Bei Offline-Zahlung bleibt Ihr Ticket bis 30 Minuten vor Beginn reserviert.',
            'en' => 'We accept PayPal, credit card (Visa/Mastercard), debit card and cash '
                . 'at the cinema. With offline payment your ticket is held until 30 minutes '
                . 'before the start.',
            'route' => 'faq'],
        ['id' => 'barrierefrei', 'keys' => ['barrierefrei', 'rollstuhl', 'wheelchair', 'accessible'],
            'de' => 'Alle Säle sind stufenlos per Aufzug erreichbar; in jedem Saal gibt es '
                . 'Rollstuhlplätze mit Begleitplatz. Hörunterstützung, Audiodeskription und '
                . 'Assistenzhunde sind bei uns selbstverständlich.',
            'en' => 'All halls are step-free via elevator; every hall has wheelchair spaces '
                . 'with companion seats. Hearing loops, audio description and assistance dogs '
                . 'are a matter of course.',
            'route' => 'accessibility'],
        ['id' => 'mitgliedschaft', 'keys' => ['mitglied', 'cineclub', 'membership', 'club'],
            'de' => 'Der CineClub kostet 4,90 € im Monat oder 49 € im Jahr – mit 15 % Ticketrabatt, '
                . 'Vorverkaufs-Zugang und Geburtstagsüberraschung. Jederzeit kündbar, '
                . 'ohne Mindestlaufzeit.',
            'en' => 'CineClub costs EUR 4.90 per month or EUR 49 per year — with 15 % ticket discount, '
                . 'pre-sale access and a birthday surprise. Cancel any time, no minimum term.',
            'route' => 'faq'],
        ['id' => 'treuepunkte', 'keys' => ['treuepunkt', 'punkte', 'loyalty', 'points'],
            'de' => 'Für jeden Euro Umsatz gibt es 10 Treuepunkte. Ab 100 Punkten lassen sich Prämien '
                . 'einlösen; Stufen: Bronze (0+), Silber (500+), Gold (1500+), Platin (4000+).',
            'en' => 'You earn 10 loyalty points per euro spent. Rewards start at 100 points; '
                . 'tiers: Bronze (0+), Silver (500+), Gold (1500+), Platinum (4000+).',
            'route' => 'faq'],
        ['id' => 'imax', 'keys' => ['imax'],
            'de' => 'Unser IMAX-Saal Violett hat eine über 20 m breite Leinwand, 80 Plätze und ein '
                . 'eigenes Soundsystem – 2D und 3D verfügbar (3D-Brillen-Pfand 1 €).',
            'en' => 'Our IMAX hall Violett features a screen over 20 m wide, 80 seats and a dedicated '
                . 'sound system — 2D and 3D available (EUR 1 3D glasses deposit).',
            'route' => 'faq'],
        ['id' => '3d', 'keys' => ['3d', 'dreidimensional'],
            'de' => '3D läuft ausschließlich im Saal Rot und im IMAX-Saal Violett. Die 3D-Brille kostet '
                . '1 € Pfand (Rückgabe am Ausgang); bei Empfindlichkeit empfehlen wir die '
                . '2D-Vorstellung.',
            'en' => '3D runs exclusively in hall Rot and the IMAX hall Violett. 3D glasses carry a '
                . 'EUR 1 deposit (returned at the exit); if you are sensitive we recommend the '
                . '2D screening.',
            'route' => 'faq'],
        ['id' => 'ton', 'keys' => ['dolby', 'atmos', 'tonformat', 'sound'],
            'de' => 'Die großen Säle Rot, Blau und der IMAX-Saal Violett haben Dolby Atmos mit '
                . 'Deckenlautsprechern; die übrigen Säle 7.1-Surround. Induktive Höranlagen '
                . 'stehen bereit.',
            'en' => 'The large halls Rot, Blau and the IMAX hall Violett feature Dolby Atmos with '
                . 'ceiling speakers; the other halls use 7.1 surround. Induction loops are available.',
            'route' => 'faq'],
        ['id' => 'snacks', 'keys' => ['popcorn', 'snack', 'getränk', 'nacho', 'drink', 'essen'],
            'de' => 'Über 60 Artikel an der Kinotheke: Popcorn in 3 Sorten, Nachos, Süßwaren, Eis und '
                . 'Getränke – plus Bar mit Cocktails und Fingerfood. Snacks können Sie im '
                . 'Kombi-Builder vorbestellen.',
            'en' => 'Over 60 items at the counters: popcorn in 3 flavours, nachos, sweets, ice cream '
                . 'and drinks — plus a bar with cocktails and finger food. Pre-order snacks '
                . 'in the combo builder.',
            'route' => 'snacks'],
        ['id' => 'allergene', 'keys' => ['allergen', 'laktose', 'gluten', 'allergy'],
            'de' => 'Alle Allergene stehen auf der Website, Speisekarte und an der Theke – z. B. Gluten '
                . 'in Brezeln, Milch in Nachos-Dip. Vegetarische, vegane und glutenfreie Optionen '
                . 'sind markiert.',
            'en' => 'All allergens are declared on the website, menu and at the counter — e.g. gluten '
                . 'in pretzels, milk in nacho dip. Vegetarian, vegan and gluten-free options are marked.',
            'route' => 'faq'],
        ['id' => 'geburtstag', 'keys' => ['geburtstag', 'birthday'],
            'de' => 'An Ihrem Geburtstag gibt es ein kleines Popcorn gratis (Mitgliedskarte/Ausweis '
                . 'zeigen) – und im Geburtsmonat einen 20-%-Snack-Menü-Gutschein. Geburtstagsfeiern '
                . 'organisieren wir ab 8 Kindern.',
            'en' => 'On your birthday you get a free small popcorn (show your membership card/ID) — '
                . 'plus a 20 % snack menu voucher in your birthday month. We organise birthday '
                . 'parties from 8 children.',
            'route' => 'faq'],
        ['id' => 'schulklasse', 'keys' => ['schulklasse', 'schule', 'school', 'klassenfahrt'],
            'de' => 'Für Schulklassen gibt es Vormittagsvorstellungen zu Gruppenpreisen und einen '
                . 'kostenlosen Kino-Workshop (Di/Do vormittags). Lehrkräfte begleiten kostenlos – '
                . 'bitte 7 Tage vorher reservieren.',
            'en' => 'School classes get morning screenings at group prices and a free cinema workshop '
                . '(Tue/Thu mornings). Teachers accompany free — please reserve 7 days ahead.',
            'route' => 'faq'],
        ['id' => 'open_air', 'keys' => ['open air', 'open-air', 'sommerkino', 'freiluft'],
            'de' => 'Im Sommer zeigen wir wöchentlich Klassiker unter freiem Himmel auf dem Kinoplatz '
                . '(Einlass 19:30 Uhr). Liegestühle können ausgeliehen werden; bei Regen geht es '
                . 'in den Saal Rot.',
            'en' => 'In summer we show classics weekly under the open sky at Kinoplatz (doors 19:30). '
                . 'Deck chairs can be rented; in case of rain we move to hall Rot.',
            'route' => 'faq'],
        ['id' => 'newsletter', 'keys' => ['newsletter', 'abbestellen', 'unsubscribe'],
            'de' => 'Den Newsletter können Sie jederzeit über den Abmeldelink am Ende jeder E-Mail '
                . 'oder in Mein Konto → Profil abbestellen. Buchungsbestätigungen sind davon '
                . 'unberührt.',
            'en' => 'You can unsubscribe from the newsletter at any time via the link at the end of '
                . 'every email or in My Account → Profile. Booking confirmations are unaffected.',
            'route' => 'faq'],
    ];
}

/**
 * Deterministic FAQ fast path. Returns a reply when an intent matches with at
 * least one keyword; null → caller falls through to the regular AI flow.
 *
 * @return array{reply:string,intent:string,confidence:float,quellen:list<string>}|null
 */
function chat_intelligence_antwort(string $frage, string $locale = 'de'): ?array
{
    $text = mb_strtolower(trim($frage));
    if (mb_strlen($text) < 3) {
        return null;
    }
    $beste = null;
    $besterTreffer = 0;
    foreach (chat_intelligence_absichten() as $absicht) {
        $treffer = 0;
        $laenge = 0;
        foreach ($absicht['keys'] as $key) {
            if (str_contains($text, $key)) {
                $treffer++;
                $laenge += mb_strlen($key);
            }
        }
        if ($treffer > 0 && ($treffer > $besterTreffer
                || ($treffer === $besterTreffer && $laenge > ($beste['laenge'] ?? 0)))) {
            $beste = ['absicht' => $absicht, 'laenge' => $laenge];
            $besterTreffer = $treffer;
        }
    }
    if ($beste === null) {
        return null;
    }
    $absicht = $beste['absicht'];
    return [
        'reply'      => $locale === 'en' ? $absicht['en'] : $absicht['de'],
        'intent'     => $absicht['id'],
        'confidence' => min(1.0, 0.6 + $besterTreffer * 0.2),
        'quellen'    => ['FAQ: ' . ($locale === 'en' ? 'Knowledge base' : 'Wissensbasis')],
    ];
}

/** Human-handover hint when neither fast path nor AI can answer. */
function chat_intelligence_eskalation(string $locale = 'de'): string
{
    return $locale === 'en'
        ? 'I could not answer that confidently. Use the contact form ("Talk to a human") '
            . 'or write to info@cinehaus.example — our team replies within one working day.'
        : 'Das konnte ich nicht sicher beantworten. Nutze das Kontaktformular '
            . '(„Mit einem Menschen sprechen“) oder schreibe an info@cinehaus.example – '
            . 'unser Team antwortet innerhalb eines Werktages.';
}
