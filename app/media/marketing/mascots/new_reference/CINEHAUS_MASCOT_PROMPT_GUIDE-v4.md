# CINEHAUS — Master-Prompt & Charakter-Vorlage (Maskottchen: Luchs)

Dieses Dokument dient als technische und visuelle Referenz für die **AI Media Generation Toolbox** (`docs/toolbox/ai_toolbox/`) sowie externe Bild-KIs, um konsistente Maskottchen-Grafiken im **CINEHAUS / CineHouse Luxury-UI-Design** zu erzeugen.

---

## 1. Visuelle & Technische Spezifikationen

* **Charakter-Typ:** Anthropomorpher Luchs (aufrecht stehend auf zwei Beinen, freundlicher und professioneller 2D-Comic-Illustrationsstil).
* **Kleidung & Branding:** Maßgeschneiderter Kino-Anzug / Platzanweiser-Uniform in Mitternachtsblau mit Champagnergold-Paspeln, weißem Hemd, goldener Fliege und kleinem goldenem Einstecktuch. Kein Monokel.
* **Linienführung & Stil:** Saubere, geschlossene dunkle Konturen (Clean 2D Comic Line-Art), flache Cel-Shading-Farben ohne harte Schlagschatten, einheitliche Proportionen.
* **Farbpalette (Hex-Codes):**
  * **Hintergrund (Dark Slate):** `#1A222D`
  * **Anzug (Mitternachtsblau):** `#0F172A` / `#1E293B`
  * **Akzente & Ticket (Champagnergold):** `#D4AF37` / `#F3D06B`
  * **Hemd & Augenweiß:** `#F8FAFC`
  * **Fell (Hauptton Sandbraun/Ocker):** `#D99B66`
  * **Fell (Brust & Schnauze Creme):** `#F3E5D8`
  * **Konturen & Ohrpinsel:** `#111827`

---

## 2. Basis-Referenz-Sheet (4 Standard-Zustände)

Die Basis-Vorlage (`app/media/mascot/lynx_reference_sheet.png`) definiert vier Standard-Zustände für die Plattform:

| Position im Sheet | Pose & Requisit | Empfohlener Einsatzort in CINEHAUS |
| :--- | :--- | :--- |
| **Oben links** | Stehend, hält goldenes Kino-Ticket | **Startseite / Ticket-Buchung** (Begrüßung & Saalplan-Auswahl) |
| **Oben rechts** | Jubelnd, Daumen hoch + goldenes Ticket | **Buchungsbestätigung / CineClub** (Erfolgsmeldung & Treuepunkte) |
| **Unten links** | Nachdenklich mit Klemmbrett | **Management-AI-Chat / Admin-Suite** (Assistent für Auswertungen & Hilfe) |
| **Unten rechts** | Brustbild im goldenen Doppelring | **Favicon, Chat-Avatar & POS-Login** (Kompaktes UI-Profilbild) |

---

## 3. Erweitertes Event- & Themen-Sheet (6 Varianten)

Das erweiterte Referenz-Sheet (`app/media/mascot/lynx_events_sheet.png`) deckt saisonale Events, Sondervorstellungen und spezifische CINEHAUS-Module ab. Die freigestellten Einzel-PNGs liegen unter `app/media/mascot/`:

| Datei (`app/media/mascot/`) | Thema / Modul | Vorschau | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- |
| `lynx_01_usher.png` | **Basis / Platzanweiser** | ![Basis Platzanweiser](app/media/mascot/lynx_01_usher.png) | Startseite, Saalplan & Standard-Buchung |
| `lynx_02_gastronomy.png` | **Gastronomie & Bar** | ![Gastronomie und Bar](app/media/mascot/lynx_02_gastronomy.png) | Menü-Übersicht (`?seite=gastronomie`) & Snack-Upsell |
| `lynx_03_vip_gala.png` | **VIP-Gala & Premiere** | ![VIP Gala](app/media/mascot/lynx_03_vip_gala.png) | CineClub VIP-Bereich (`?seite=cineclub`) & Premieren |
| `lynx_04_horror.png` | **Horror & Halloween** | ![Horror Halloween](app/media/mascot/lynx_04_horror.png) | Horror-Nächte, Mystery-Previews & Halloween-Specials |
| `lynx_05_christmas.png` | **Weihnachten & Winter** | ![Weihnachten Winter](app/media/mascot/lynx_05_christmas.png) | Advents-Kino, Gutschein-Shop & Weihnachts-Events |
| `lynx_06_summer_3d.png` | **3D & Sommer-Open-Air** | ![3D Sommer Open Air](app/media/mascot/lynx_06_summer_3d.png) | 3D-Vorstellungen, Sommerkino & Familien-Specials |

---

## 4. CineClub & Loyalty-Sheet (4 Mitglieder-Motive)

Das CineClub-Sheet (`app/media/mascot/lynx_cineclub_sheet.png`) ergänzt den Mitgliederbereich (`?seite=cineclub` & **Mein Konto**) um Gamification- und Loyalty-Motive:

| Position im Sheet | Datei (`app/media/mascot/`) | CineClub-Funktion | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_club_01_birthday.png` | **Geburtstags-Bonus** | Schoko-Cupcake mit goldener Wunderkerze & Gutschein-Umschlag | Automatischer Geburtstags-Banner unter **Mein Konto** |
| **Oben rechts** | `lynx_club_02_referral.png` | **Freunde werben (2-für-1)** | Zwei gefächerte goldene Tickets & einladende Wink-Geste | Empfehlungs-Kachel („Freunde einladen & Punkte sammeln“) |
| **Unten links** | `lynx_club_03_sneak_vote.png` | **Sneak-Preview & Voting** | Goldener Mystery-Umschlag mit Stern & Stimmkarte | Mitglieder-Abstimmungen & geheime Vorpremieren |
| **Unten rechts** | `lynx_club_04_platinum.png` | **Platin-Meilenstein** | Jubelnd mit goldenem Kronen-Anstecker & Sternenregen | Status-Upgrade & Prämien-Stufe erreicht |

---

## 5. Kinder-, Familien- & Teen-Sheet (4 Zielgruppen-Motive)

Das Zielgruppen-Sheet (`app/media/mascot/lynx_kids_teens_sheet.png`) deckt Kindervorstellungen, Familientarife, Schulklassen sowie Anime- & Gaming-Abende ab:

| Position im Sheet | Datei (`app/media/mascot/`) | Zielgruppe / Event | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_kids_01_matinee.png` | **Kinderkino & Junior-Club** | Regie-Käppi in Marine/Gold, Kinder-Popcorn-Box & Junior-Pass | Kinder-Vorstellungen (FSK 0/6), Junior-Pass & Kids-Menü |
| **Oben rechts** | `lynx_kids_02_family.png` | **Familien-Sonntag & Gruppen** | Großes Familien-Snack-Tray, Getränke & goldene Luftballons | Familien-Tarife, Gruppenbuchungen & Wochenend-Specials |
| **Unten links** | `lynx_kids_03_teen_gaming.png` | **Teen Gaming & Anime-Night** | Over-Ear-Kopfhörer, Game-Controller & goldenes Kino-Ticket | Anime-Nächte, Gaming-Turniere im Saal & Teen-Events |
| **Unten rechts** | `lynx_kids_04_school.png` | **Schulkino & Jugend-Events** | Klassische Filmklappe, Stapel Schüler-Tickets & Daumen hoch | Schulklassen-Buchungen, Ferienkino & Jugend-Vorstellungen |

---

## 6. Kopierfertiger Master-Prompt (Englisch — für beste KI-Ergebnisse)

Nutze diesen Basis-Prompt zusammen mit einem der Referenzbilder (`lynx_reference_sheet.png`, `lynx_events_sheet.png`, `lynx_cineclub_sheet.png` oder `lynx_kids_teens_sheet.png` als Image-to-Image / Character-Reference) und ersetze den Platzhalter `[ACTION_OR_PROP]`:

```text
Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered full-body pose on a solid dark slate background (#1A222D), [ACTION_OR_PROP], zero text.
```

---

## 7. Fertige Prompt-Bausteine für Module, Events, CineClub & Zielgruppen

Kopiere den Master-Prompt und füge an der Stelle `[ACTION_OR_PROP]` einen der folgenden Bausteine ein:

### System-Module
* **Gastronomie & Bar (`?seite=gastronomie`):**
  `holding a classic red-and-gold striped cinema popcorn bucket in one hand and a cold drink cup with a straw in the other hand, welcoming smile`
* **POS-Kasse & Zahlung (`?seite=admin_pos`):**
  `standing behind a sleek modern point-of-sale touchscreen terminal, pointing friendly towards the screen`
* **CineClub VIP-Bereich (`?seite=cineclub`):**
  `holding a glowing golden VIP membership card with a small crown emblem, proud and friendly expression`
* **System-Wartung / 404-Fehlerseite:**
  `holding a golden film reel and a small wrench with a polite, apologetic shrug expression`
* **AI-Chat & Datenanalyse (Management-Suite):**
  `holding a glowing holographic cinema analytics chart tablet, attentive and helpful expression`

### Saisonale Events & Sondervorstellungen
* **Horror- & Halloween-Event:**
  `holding a vintage golden lantern and a movie clapperboard with a playful startled expression`
* **Weihnachts- & Winter-Special:**
  `wearing a red velvet bow tie and a small Santa hat with gold trim, holding a golden gift box`
* **3D- & Sommer-Open-Air-Special:**
  `wearing retro red-and-cyan 3D glasses with rolled-up suit sleeves, giving a cheerful thumbs-up`
* **VIP-Gala & Filmpremiere:**
  `wearing a black-and-gold gala tuxedo on a small red carpet strip, holding a glowing golden VIP crown card`

### CineClub & Loyalty-Programme (`?seite=cineclub`)
* **Geburtstags-Bonus:**
  `holding a small luxury chocolate birthday cupcake with a glowing golden sparkler candle in one paw and a champagne gold gift voucher envelope in the other, warm celebratory smile`
* **Freunde werben (2-für-1 / Referral):**
  `holding two golden cinema tickets fanned out in one paw while beckoning welcomingly with the other paw, cheerful inviting expression`
* **Mitglieder-Voting / Sneak-Preview:**
  `holding a sleek champagne gold mystery envelope with a subtle embossed star emblem and a small cinema ballot card, curious and excited expression`
* **Platin-Meilenstein / Status-Upgrade:**
  `celebrating joyfully with both paws raised, wearing a small golden crown pin on his lapel, surrounded by small floating golden stars and sparkles`

### Kinder-, Familien- & Teen-Events
* **Kinderkino & Junior-Club:**
  `wearing a playful miniature gold-and-navy paper director's cap, holding a kids-sized popcorn box with a cute smiling sticker and a golden pass, warm encouraging smile`
* **Familien-Sonntag & Gruppen:**
  `holding a large colorful family snack tray with multiple drink cups and a bunch of golden balloons in one paw, joyful welcoming wave with the other paw`
* **Teen Gaming & Anime-Night:**
  `wearing sleek wireless over-ear headphones around his neck and holding a glowing modern game controller alongside a golden cinema ticket, cool friendly grin`
* **Schulkino & Jugend-Events:**
  `holding a classic movie director's clapperboard and a stack of golden student passes with a thumbs-up, energetic approachable expression`

---

## 8. CLI-Beispiele für die CINEHAUS AI Media Toolbox

### Beispiel 1: CineClub Geburtstags-Bonus aus CineClub-Vorlage
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_cineclub_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, centered full-body pose on a solid dark slate background (#1A222D), holding a small luxury chocolate birthday cupcake with a glowing golden sparkler candle in one paw and a champagne gold gift voucher envelope in the other, warm celebratory smile, zero text."
```

### Beispiel 2: Teen Gaming & Anime-Night aus Zielgruppen-Vorlage
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_kids_teens_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, centered full-body pose on a solid dark slate background (#1A222D), wearing sleek wireless over-ear headphones around his neck and holding a glowing modern game controller alongside a golden cinema ticket, cool friendly grin, zero text."
```
