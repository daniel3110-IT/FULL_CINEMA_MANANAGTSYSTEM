# CINEHAUS — Master-Prompt & Charakter-Vorlage (Maskottchen: Luchs)

Dieses Dokument dient als technische und visuelle Referenz für die **AI Media Generation Toolbox** (`docs/toolbox/ai_toolbox/`) sowie externe Bild-KIs, um konsistente Maskottchen-Grafiken im **CINEHAUS / CineHouse Luxury-UI-Design** zu erzeugen.

---

## 1. Visuelle & Technische Spezifikationen

* **Charakter-Typ:** Anthropomorpher Luchs (aufrecht stehend auf zwei Beinen, freundlicher und professioneller 2D-Comic-Illustrationsstil; für Kinder- & Jugendbereiche optional in leicht kompakteren, ausdrucksstärkeren Junior-/Chibi-Proportionen).
* **Kleidung & Branding:**
  * **Klassische Kino-Uniform:** Maßgeschneiderter Kino-Anzug / Platzanweiser-Uniform in Mitternachtsblau mit Champagnergold-Paspeln, weißem Hemd, goldener Fliege und kleinem goldenem Einstecktuch.
  * **Freizeit- & Themen-Outfits (ohne Anzug):** Lässige, saisonale oder thematische Kleidung (Hoodie, Leinenhemd, Regie-Weste, Winter-Strickpullover) in den Markenfarben Mitternachtsblau, Champagnergold und Creme, damit die visuelle Zugehörigkeit zu CINEHAUS auch ohne Anzug erhalten bleibt.
  * **Wichtige Regel:** Kein Monokel.
* **Linienführung & Stil:** Saubere, geschlossene dunkle Konturen (Clean 2D Comic Line-Art), flache Cel-Shading-Farben ohne harte Schlagschatten, einheitliche Proportionen.
* **Farbpalette (Hex-Codes):**
  * **Hintergrund (Dark Slate):** `#1A222D`
  * **Hauptfarbe Kleidung (Mitternachtsblau):** `#0F172A` / `#1E293B`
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

## 4. Freizeit- & Themen-Outfits ohne Anzug (4 Casual-Varianten)

Das Casual-Sheet (`app/media/mascot/lynx_casual_outfits_sheet.png`) zeigt den Luchs außerhalb der klassischen Platzanweiser-Uniform in lässigen, saisonalen und kreativen Outfits:

| Position im Sheet | Datei (`app/media/mascot/`) | Outfit-Stil | Kleidung & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_casual_01_hoodie.png` | **Casual Streetwear & Hoodie** | Mitternachtsblauer Hoodie mit goldener Kordel, Jogger, Sneaker, Ticket & Becher | Late-Night-Kino, Fan-Shop (`?seite=fanshop`), Jugend- & Gaming-Events |
| **Oben rechts** | `lynx_casual_02_summer.png` | **Sommer-Leinen & Resort** | Offenes Creme-Leinenhemd, Navy-Shorts, Sandalen, Sonnenbrille & Mocktail | Open-Air-Sommerkino, Strand-/Park-Events & Ferienprogramm |
| **Unten links** | `lynx_casual_03_director.png` | **Film-Regisseur & Crew** | Creme-Regieweste mit Gold-Reißverschlüssen, Rollkragen, Cap, Megafon & Filmklappe | Filmfestivals, Behind-the-Scenes, Sneak-Previews & Regie-Specials |
| **Unten rechts** | `lynx_casual_04_winter.png` | **Cozy Winter-Strick** | Mitternachtsblauer Zopfmuster-Pullover mit Goldmuster, Kakao & Gutschein | Advents- & Winterkino, Gutschein-Aktionen & gemütliche Sonntags-Matineen |

---

## 5. Outdoor- & Pop-Up-Location-Sheet (4 Außen-Spielstätten)

Das Outdoor-Sheet (`app/media/mascot/lynx_outdoor_locations_sheet.png`) deckt mobile Pop-Up-Kinos, Open-Air-Spielstätten und besondere Außen-Locations ab:

| Position im Sheet | Datei (`app/media/mascot/`) | Event-Location / Pop-Up-Kino | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_outdoor_01_park.png` | **Park- & Wiesen-Open-Air** | Strohhut mit Goldband, zusammengerollte Picknickdecke & goldenes Ticket | Sommerkino im Park, Liegewiesen-Tickets & Picknick-Specials |
| **Oben rechts** | `lynx_outdoor_02_rooftop.png` | **Rooftop & Sunset-Lounge** | Goldrand-Sonnenbrille, gekühlter Mocktail & Skyline-Lichterkette | Dachterrassen-Kino, Sunset-Vorstellungen & After-Work-Events |
| **Unten links** | `lynx_outdoor_03_castle.png` | **Schlosshof & Historische Kulisse** | Abend-Umhang mit Goldborte, antike goldene Laterne & Event-Pass | Burg- & Schlosshof-Kino, Klassiker-Nächte & Kultur-Specials |
| **Unten rechts** | `lynx_outdoor_04_beach.png` | **Strand- & Seeufer-Kino** | Leichter Creme-Schal, hochgekrempelte Hosenbeine, Liegestuhl & Sommerdrink | Beach- & Seebühnen-Kino, Ferien-Pop-Ups & Sommer-Specials |

---

## 6. Gastronomie-, Bar- & Restaurant-Sheet (4 Genuss-Motive)

Das Gastronomie-Sheet (`app/media/mascot/lynx_gastronomy_sheet.png`) deckt die CineHouse Lounge-Bar, die klassische Snack-Theke, das Fine-Dining-Restaurant sowie das Tagescafé ab (`?seite=gastronomie`):

| Position im Sheet | Datei (`app/media/mascot/`) | Bereich / Modul | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_gastro_01_bar.png` | **Lounge & Cocktail-Bar** | Schwarz-goldene Barkeeper-Weste, Cocktail-Shaker & Kristall-Schale | Lounge-Bar-Karte, Abend-Specials & Pre-Show-Drinks |
| **Oben rechts** | `lynx_gastro_02_snacks.png` | **Klassische Snack-Theke** | Bistro-Schürze mit Goldpaspel, frisches Popcorn & Nachos mit Käsedip | Kino-Snack-Menü, Saal-Bestellung & Kombi-Deals |
| **Unten links** | `lynx_gastro_03_restaurant.png` | **CineHouse Restaurant & Fine Dining** | Weiße Kochmütze mit Goldrand, Silber-Cloche-Platte & edler Tropfen | CineHouse Restaurant, Dinner-&-Movie-Pakete & Tischreservierung |
| **Unten rechts** | `lynx_gastro_04_cafe.png` | **Café, Patisserie & Dessert** | Serviertablett mit Cappuccino (Latte Art) & Schoko-Dessert | Tagescafé, Nachmittags-Vorstellungen & Dessert-Karte |

---

## 7. CineClub & Loyalty-Sheet (4 Mitglieder-Motive)

Das CineClub-Sheet (`app/media/mascot/lynx_cineclub_sheet.png`) ergänzt den Mitgliederbereich (`?seite=cineclub` & **Mein Konto**) um Gamification- und Loyalty-Motive:

| Position im Sheet | Datei (`app/media/mascot/`) | CineClub-Funktion | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_club_01_birthday.png` | **Geburtstags-Bonus** | Schoko-Cupcake mit goldener Wunderkerze & Gutschein-Umschlag | Automatischer Geburtstags-Banner unter **Mein Konto** |
| **Oben rechts** | `lynx_club_02_referral.png` | **Freunde werben (2-für-1)** | Zwei gefächerte goldene Tickets & einladende Wink-Geste | Empfehlungs-Kachel („Freunde einladen & Punkte sammeln“) |
| **Unten links** | `lynx_club_03_sneak_vote.png` | **Sneak-Preview & Voting** | Goldener Mystery-Umschlag mit Stern & Stimmkarte | Mitglieder-Abstimmungen & geheime Vorpremieren |
| **Unten rechts** | `lynx_club_04_platinum.png` | **Platin-Meilenstein** | Jubelnd mit goldenem Kronen-Anstecker & Sternenregen | Status-Upgrade & Prämien-Stufe erreicht |

---

## 8. Kinder-, Familien- & Teen-Sheet — Klassisch (4 Zielgruppen-Motive)

Das klassische Zielgruppen-Sheet (`app/media/mascot/lynx_kids_teens_sheet.png`) nutzt die regulären Maskottchen-Proportionen für Familientarife, Schulklassen sowie Gaming- & Anime-Abende:

| Position im Sheet | Datei (`app/media/mascot/`) | Zielgruppe / Event | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_kids_01_matinee.png` | **Kinderkino & Junior-Club** | Regie-Käppi in Marine/Gold, Kinder-Popcorn-Box & Junior-Pass | Kinder-Vorstellungen (FSK 0/6), Junior-Pass & Kids-Menü |
| **Oben rechts** | `lynx_kids_02_family.png` | **Familien-Sonntag & Gruppen** | Großes Familien-Snack-Tray, Getränke & goldene Luftballons | Familien-Tarife, Gruppenbuchungen & Wochenend-Specials |
| **Unten links** | `lynx_kids_03_teen_gaming.png` | **Teen Gaming & Anime-Night** | Over-Ear-Kopfhörer, Game-Controller & goldenes Kino-Ticket | Anime-Nächte, Gaming-Turniere im Saal & Teen-Events |
| **Unten rechts** | `lynx_kids_04_school.png` | **Schulkino & Jugend-Events** | Klassische Filmklappe, Stapel Schüler-Tickets & Daumen hoch | Schulklassen-Buchungen, Ferienkino & Jugend-Vorstellungen |

---

## 9. Kinder- & Jugendfreundliches Junior-Sheet — Verspielter Cartoon-Stil (4 Motive)

Das Junior-Sheet (`app/media/mascot/lynx_junior_friendly_sheet.png`) setzt auf größere, ausdrucksstärkere Augen, weichere Gesichtsproportionen, dynamische Sprung- und Jubelposen sowie verspielte Requisiten speziell für jüngere Kinogäste und Teens:

| Position im Sheet | Datei (`app/media/mascot/`) | Zielgruppe / Einsatzbereich | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- | :--- |
| **Oben links** | `lynx_junior_01_birthday.png` | **Kindergeburtstag & Party-Paket** | Party-Hütchen in Marine/Gold, übergroße Popcorn-Tüte, Konfetti & goldene Sterne | Kindergeburtstags-Buchung, Party-Specials & Kids-Club |
| **Oben rechts** | `lynx_junior_02_adventure.png` | **Junior-Kinoabenteuer** | Bunte 3D-Brille auf der Stirn, leuchtende Taschenlampe & goldenes Ticket | Kinder-Vorstellungen (FSK 0/6), Ferienkino & Abenteuer-Filme |
| **Unten links** | `lynx_junior_03_teen_hangout.png` | **Jugend- & Teen-Treff** | Over-Ear-Kopfhörer, hochgekrempelte Ärmel, Peace-Zeichen & Slush-Eis | Jugend-Vorstellungen (FSK 12/16), Anime-Abende & Teen-Specials |
| **Unten rechts** | `lynx_junior_04_rewards.png` | **Junior-Prämien & Meilensteine** | Freudiger Luftsprung mit Sternenmünzen & fliegenden Kino-Tickets | Stempelkarte, Junior-Belohnungen & erfolgreich abgeschlossene Kinobesuche |

---

## 10. Kopierfertige Master-Prompts (Englisch — für beste KI-Ergebnisse)

### Variante A: Klassischer Kino-Anzug (Standard-Stil)
Nutze diesen Basis-Prompt zusammen mit `lynx_reference_sheet.png`, `lynx_events_sheet.png`, `lynx_outdoor_locations_sheet.png`, `lynx_gastronomy_sheet.png`, `lynx_cineclub_sheet.png` oder `lynx_kids_teens_sheet.png`:

```text
Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered full-body pose on a solid dark slate background (#1A222D), [ACTION_OR_PROP], zero text.
```

### Variante B: Freizeit- & Themen-Outfits (ohne Anzug)
Nutze diesen Basis-Prompt zusammen mit `lynx_casual_outfits_sheet.png`, um den Luchs in moderner Alltagskleidung, Sommer- oder Wintermode im CINEHAUS-Farbschema zu generieren:

```text
Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing [CASUAL_OUTFIT_AND_PROPS] in the CINEHAUS luxury color palette (midnight navy #0F172A, champagne gold #D4AF37, cream #F3E5D8), no suit, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered full-body pose on a solid dark slate background (#1A222D), zero text.
```

### Variante C: Kinder- & Jugendfreundlicher Junior-Stil (Verspielt / Chibi-Proportionen)
Nutze diesen Basis-Prompt zusammen mit `lynx_junior_friendly_sheet.png` für besonders einladende, energiegeladene Motive für Kinder und Jugendliche:

```text
Vibrant, extra kid-friendly and youth-oriented 2D comic mascot illustration based on the anthropomorphic lynx mascot in the reference sheet, adapted into a slightly cuter, younger, more energetic chibi-proportioned 2D cartoon style with bigger expressive eyes, dynamic playful poses, and softer friendly features. Warm sandy brown fur (#D99B66), cream chest and muzzle (#F3E5D8), dark tufted ears (#111827), midnight navy blue cinema jacket (#0F172A) with champagne gold trim (#D4AF37) and gold bow tie, no monocle. Clean dark comic line art, flat cel-shaded colors, centered pose on a solid dark slate background (#1A222D), [JUNIOR_ACTION_OR_PROP], zero text.
```

---

## 11. Fertige Prompt-Bausteine nach Kategorie

### Freizeit- & Themen-Outfits ohne Anzug (für Variante B: `[CASUAL_OUTFIT_AND_PROPS]`)
* **Casual Streetwear & Hoodie (Fan-Shop / Late-Night):**
  `a modern midnight navy oversized hoodie with champagne gold drawstrings and a small gold cinema emblem on the chest, dark joggers, and stylish sneakers, holding a golden ticket and a soda cup with a relaxed, friendly smile`
* **Sommer-Leinen & Resort (Open-Air / Ferien):**
  `a breezy cream-and-gold unbuttoned linen shirt over a white tee, rolled-up navy chino shorts, and leather sandals, holding sunglasses and a tropical mocktail, cheerful sunny expression`
* **Film-Regisseur & Crew (Festival / Sneak-Preview):**
  `a vintage cream utility vest with gold zippers over a black turtleneck, dark cargo pants, and a backwards navy cap, holding a classic film clapperboard and megaphone, enthusiastic creative expression`
* **Cozy Winter-Strick (Adventskino / Gutscheine):**
  `a chunky midnight navy cable-knit sweater with champagne gold geometric patterns, dark trousers, and warm boots, holding a steaming mug of hot cocoa with marshmallows and a golden gift voucher, warm cozy smile`

### System-Module (für Variante A: `[ACTION_OR_PROP]`)
* **Gastronomie & Bar Allgemein (`?seite=gastronomie`):**
  `holding a classic red-and-gold striped cinema popcorn bucket in one hand and a cold drink cup with a straw in the other hand, welcoming smile`
* **POS-Kasse & Zahlung (`?seite=admin_pos`):**
  `standing behind a sleek modern point-of-sale touchscreen terminal, pointing friendly towards the screen`
* **CineClub VIP-Bereich (`?seite=cineclub`):**
  `holding a glowing golden VIP membership card with a small crown emblem, proud and friendly expression`
* **System-Wartung / 404-Fehlerseite:**
  `holding a golden film reel and a small wrench with a polite, apologetic shrug expression`
* **AI-Chat & Datenanalyse (Management-Suite):**
  `holding a glowing holographic cinema analytics chart tablet, attentive and helpful expression`

### Outdoor- & Pop-Up-Locations (für Variante A)
* **Park- & Wiesen-Open-Air:**
  `wearing his midnight navy suit with rolled-up sleeves and a casual straw boater hat with a gold ribbon, holding a rolled-up picnic blanket under one arm and a golden ticket in the other, cheerful sunny smile`
* **Rooftop & Sunset-Lounge:**
  `wearing stylish gold-rimmed aviator sunglasses perched on his forehead over his midnight navy suit, holding a chilled mocktail glass and pointing welcomingly toward a small silhouette of a city skyline with string lights behind his feet, relaxed evening vibe`
* **Schlosshof & Historische Kulisse:**
  `wearing a draped midnight navy and gold-trimmed evening cloak over his usher suit, holding an ornate vintage golden lantern and a golden event pass, dignified yet friendly expression`
* **Strand- & Seeufer-Kino:**
  `wearing a lightweight cream linen scarf over his midnight navy suit with rolled-up trousers, standing next to a mini wooden deckchair and holding a cold tropical drink with a straw, happy summer evening grin`
* **Autokino / Drive-In Special:**
  `holding a classic drive-in speaker box and a golden car-pass ticket, leaning cheerfully with a welcoming wave`

### Gastronomie, Bar & Restaurant (`?seite=gastronomie`, für Variante A)
* **Lounge & Cocktail-Bar:**
  `wearing a sleek black-and-gold bartender vest over his crisp white shirt and gold bow tie, expertly shaking a champagne gold cocktail shaker with a crystal coupe glass beside him, charming confident smile`
* **Klassische Snack-Theke (Popcorn & Nachos):**
  `wearing the midnight navy usher suit with a small gold-trimmed bistro apron, holding a fresh red-and-gold striped popcorn box and warm crispy nachos with cheese dip, welcoming smile`
* **CineHouse Restaurant & Fine Dining:**
  `wearing a pristine white chef's toque hat with gold trim over his midnight navy suit, presenting a silver cloche platter with gourmet cinema tapas and a bottle of sparkling drink, proud hospitable gesture`
* **Café, Patisserie & Dessert:**
  `wearing the midnight navy suit with gold trim, serving a tray with a freshly brewed cappuccino with latte art and a decadent chocolate dessert, warm friendly expression`

### Saisonale Events & Sondervorstellungen (für Variante A)
* **Horror- & Halloween-Event:**
  `holding a vintage golden lantern and a movie clapperboard with a playful startled expression`
* **Weihnachts- & Winter-Special:**
  `wearing a red velvet bow tie and a small Santa hat with gold trim, holding a golden gift box`
* **3D- & Sommer-Open-Air-Special:**
  `wearing retro red-and-cyan 3D glasses with rolled-up suit sleeves, giving a cheerful thumbs-up`
* **VIP-Gala & Filmpremiere:**
  `wearing a black-and-gold gala tuxedo on a small red carpet strip, holding a glowing golden VIP crown card`

### CineClub & Loyalty-Programme (`?seite=cineclub`, für Variante A)
* **Geburtstags-Bonus:**
  `holding a small luxury chocolate birthday cupcake with a glowing golden sparkler candle in one paw and a champagne gold gift voucher envelope in the other, warm celebratory smile`
* **Freunde werben (2-für-1 / Referral):**
  `holding two golden cinema tickets fanned out in one paw while beckoning welcomingly with the other paw, cheerful inviting expression`
* **Mitglieder-Voting / Sneak-Preview:**
  `holding a sleek champagne gold mystery envelope with a subtle embossed star emblem and a small cinema ballot card, curious and excited expression`
* **Platin-Meilenstein / Status-Upgrade:**
  `celebrating joyfully with both paws raised, wearing a small golden crown pin on his lapel, surrounded by small floating golden stars and sparkles`

### Kinder-, Familien- & Teen-Events (für Variante A)
* **Kinderkino & Junior-Club:**
  `wearing a playful miniature gold-and-navy paper director's cap, holding a kids-sized popcorn box with a cute smiling sticker and a golden pass, warm encouraging smile`
* **Familien-Sonntag & Gruppen:**
  `holding a large colorful family snack tray with multiple drink cups and a bunch of golden balloons in one paw, joyful welcoming wave with the other paw`
* **Teen Gaming & Anime-Night:**
  `wearing sleek wireless over-ear headphones around his neck and holding a glowing modern game controller alongside a golden cinema ticket, cool friendly grin`
* **Schulkino & Jugend-Events:**
  `holding a classic movie director's clapperboard and a stack of golden student passes with a thumbs-up, energetic approachable expression`

### Kinder- & Jugendfreundlicher Junior-Stil (für Variante C: `[JUNIOR_ACTION_OR_PROP]`)
* **Kindergeburtstag & Party-Paket:**
  `wearing a cute navy-and-gold striped party cone hat, hugging a giant overflowing popcorn tub with floating confetti and golden stars, beaming wide happy smile`
* **Junior-Kinoabenteuer:**
  `wearing oversized colorful 3D cinema glasses perched playfully on his forehead, holding a glowing golden magic flashlight and a golden ticket with an excited, curious wide-eyed expression`
* **Jugend- & Teen-Treff:**
  `wearing trendy wireless headphones over his ears and casual rolled-up sleeves on his navy jacket, doing a cool peace sign with one paw while holding a slushie drink with a colorful straw in the other`
* **Junior-Prämien & Meilensteine:**
  `jumping joyfully in mid-air with paws up, surrounded by floating golden star coins and cinema tickets, super enthusiastic cheerful grin`

---

## 12. CLI-Beispiele für die CINEHAUS AI Media Toolbox

### Beispiel 1: Casual Streetwear & Hoodie (ohne Anzug)
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_casual_outfits_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a modern midnight navy oversized hoodie with champagne gold drawstrings and a small gold cinema emblem on the chest, dark joggers, and stylish sneakers, holding a golden ticket and a soda cup with a relaxed, friendly smile, in the CINEHAUS luxury color palette (midnight navy #0F172A, champagne gold #D4AF37, cream #F3E5D8), no suit, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered full-body pose on a solid dark slate background (#1A222D), zero text."
```

### Beispiel 2: Outdoor Schlosshof & Historische Kulisse
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_outdoor_locations_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a draped midnight navy and gold-trimmed evening cloak over his usher suit, crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, centered full-body pose on a solid dark slate background (#1A222D), holding an ornate vintage golden lantern and a golden event pass, dignified yet friendly expression, zero text."
```

### Beispiel 3: Kindergeburtstag & Party-Paket (Kinderfreundlicher Junior-Stil)
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_junior_friendly_sheet.png \
  --prompt "Vibrant, extra kid-friendly and youth-oriented 2D comic mascot illustration based on the anthropomorphic lynx mascot in the reference sheet, adapted into a slightly cuter, younger, more energetic chibi-proportioned 2D cartoon style with bigger expressive eyes, dynamic playful poses, and softer friendly features. Warm sandy brown fur (#D99B66), cream chest and muzzle (#F3E5D8), dark tufted ears (#111827), midnight navy blue cinema jacket (#0F172A) with champagne gold trim (#D4AF37) and gold bow tie, no monocle. Clean dark comic line art, flat cel-shaded colors, centered pose on a solid dark slate background (#1A222D), wearing a cute navy-and-gold striped party cone hat, hugging a giant overflowing popcorn tub with floating confetti and golden stars, beaming wide happy smile, zero text."
```
