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

Das erweiterte Referenz-Sheet (`app/media/mascot/lynx_events_sheet.png`) deckt saisonale Events, Sondervorstellungen und spezifische CINEHAUS-Module ab:

| Position im Sheet | Thema / Modul | Pose & Requisiten | Geplanter Einsatzort in CINEHAUS |
| :--- | :--- | :--- | :--- |
| **Oben links** | **Basis / Platzanweiser** | Klassischer Anzug mit goldenem Kino-Ticket | Startseite, Saalplan & Standard-Buchung |
| **Oben Mitte** | **Gastronomie & Bar** | Popcorn-Tüte (rot-gold) & Getränkebecher | Menü-Übersicht (`?seite=gastronomie`) & Snack-Upsell |
| **Oben rechts** | **VIP-Gala & Premiere** | Schwarzer Gala-Smoking, roter Teppich & goldener VIP-Pass | CineClub VIP-Bereich (`?seite=cineclub`) & Premieren |
| **Unten links** | **Horror & Halloween** | Laterne & Filmklappe mit leicht erschrockenem Blick | Horror-Nächte, Mystery-Previews & Halloween-Specials |
| **Unten Mitte** | **Weihnachten & Winter** | Rote Samtfliege, Nikolausmütze & Geschenkbox | Advents-Kino, Gutschein-Shop & Weihnachts-Events |
| **Unten rechts** | **3D & Sommer-Open-Air** | Retro-3D-Brille, hochgekrempelte Ärmel & Daumen hoch | 3D-Vorstellungen, Sommerkino & Familien-Specials |

---

## 4. Kopierfertiger Master-Prompt (Englisch — für beste KI-Ergebnisse)

Nutze diesen Basis-Prompt zusammen mit dem Referenzbild (`lynx_reference_sheet.png` oder `lynx_events_sheet.png` als Image-to-Image / Character-Reference) und ersetze den Platzhalter `[ACTION_OR_PROP]`:

```text
Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered full-body pose on a solid dark slate background (#1A222D), [ACTION_OR_PROP], zero text.
```

---

## 5. Fertige Prompt-Bausteine für Module & Events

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

---

## 6. CLI-Beispiele für die CINEHAUS AI Media Toolbox

### Beispiel 1: Gastronomie-Motiv aus Basis-Vorlage
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_reference_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, wearing a tailored midnight navy blue cinema usher suit with champagne gold trim, white shirt, and gold bow tie, no monocle. Clean dark comic line art, flat cel-shaded colors, centered full-body pose on a solid dark slate background (#1A222D), holding a classic striped cinema popcorn bucket and a drink, zero text."
```

### Beispiel 2: 3D- / Sommer-Special aus Event-Vorlage
```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_events_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears (#111827), wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white shirt, gold bow tie, and gold pocket square, no monocle. Detailed fur shading, clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered full-body pose on a solid dark slate background (#1A222D), wearing retro red-and-cyan 3D glasses with rolled-up suit sleeves, giving a cheerful thumbs-up, zero text."
```
