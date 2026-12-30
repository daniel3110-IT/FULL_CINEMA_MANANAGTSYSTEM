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

## 2. Referenz-Sheet & Einsatzorte im System

Die Basis-Vorlage (`image_b59ZXb.png`) definiert vier Standard-Zustände für die Plattform:

| Position im Sheet | Pose & Requisit | Empfohlener Einsatzort in CINEHAUS |
| :--- | :--- | :--- |
| **Oben links** | Stehend, hält goldenes Kino-Ticket | **Startseite / Ticket-Buchung** (Begrüßung & Saalplan-Auswahl) |
| **Oben rechts** | Jubelnd, Daumen hoch + goldenes Ticket | **Buchungsbestätigung / CineClub** (Erfolgsmeldung & Treuepunkte) |
| **Unten links** | Nachdenklich mit Klemmbrett | **Management-AI-Chat / Admin-Suite** (Assistent für Auswertungen & Hilfe) |
| **Unten rechts** | Brustbild im goldenen Doppelring | **Favicon, Chat-Avatar & POS-Login** (Kompaktes UI-Profilbild) |

---

## 3. Kopierfertiger Master-Prompt (Englisch — für beste KI-Ergebnisse)

Nutze diesen Basis-Prompt zusammen mit dem Referenzbild (`image_b59ZXb.png` als Image-to-Image / Character-Reference) und ersetze den Platzhalter `[ACTION_OR_PROP]`:

```text
Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, wearing a tailored midnight navy blue cinema usher suit (#0F172A) with champagne gold trim (#D4AF37), crisp white dress shirt, gold bow tie, and gold pocket square, no monocle. Warm sandy brown fur (#D99B66) with cream chest (#F3E5D8) and dark tufted ears. Clean dark comic line art, flat cel-shaded colors, consistent character proportions, centered pose on a solid dark slate background (#1A222D), [ACTION_OR_PROP], zero text.
```

---

## 4. Fertige Prompt-Bausteine für weitere CINEHAUS-Module

Kopiere den Master-Prompt und füge an der Stelle `[ACTION_OR_PROP]` einen der folgenden Bausteine ein:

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

---

## 5. CLI-Beispiel für die CINEHAUS AI Media Toolbox

```bash
python -m docs.toolbox.ai_toolbox generate \
  --type image \
  --preset mascot_square \
  --reference app/media/mascot/lynx_reference_sheet.png \
  --prompt "Modern 2D comic mascot illustration based on the exact character design in the reference sheet: friendly anthropomorphic lynx standing upright on two legs, wearing a tailored midnight navy blue cinema usher suit with champagne gold trim, white shirt, and gold bow tie, no monocle. Clean dark comic line art, flat cel-shaded colors, centered full-body pose on a solid dark slate background (#1A222D), holding a classic striped cinema popcorn bucket and a drink, zero text."
```
