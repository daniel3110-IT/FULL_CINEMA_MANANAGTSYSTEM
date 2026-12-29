# 03 — Floor Plans (Grundrisse)

> **Rev. 109 — unified interactive map:** the floor plans are now the indoor
> levels (`gf`, `f1`, `f2`, `f3`, `b1`, `b2`, `b3`) of ONE interactive map
> rendered from `app/includes/interactive-map/map-data.php` via
> `app/includes/interactive-map/map-renderer.php`; assets live in
> `app/assets/interactive-map/` (css/js, every file < 350 lines).
> Employee view: `admin_site_map` (merged "Geländeplan & Grundrisse"), also
> embedded via `gallery_vector_map`, `facility_map` and `admin_facility`.
> Visitor view: `galerie` → tab `lageplan`. Spec: `docs/interactive_map/`.
>
> Legacy static SVGs (kept as archive/fallback): `app/assets/img/vector/cinema_floorplan_eg.svg`
> (1600×1060), `..._og.svg`; deterministic plans `app/maps/floor-plans/floorplan-*.svg`
> (generator `app/tools/generate_floor_plans.php`).

## Ground floor (EG / level 0)

Public cinema floor: foyer, experience zones, halls 1–5, back of house.

```
┌─────────────────────────────────────────────────────────────────────┐
│ BOH: Anlieferung │ Zentrallager │ Pausenraum │ Umkleiden │ Personal-WC │
├─────────────────────────────────────────────────────────────────────┤
│ SAFETY: Erste Hilfe │ Treppenhaus Nord/Süd                          │
├───────────────┬───────────────────────┬──────────────┬──────────────┤
│ FOH           │ GASTRO                │ HALLS        │              │
│ Haupteingang  │ Concessions/Popcorn   │ Saal 1 IMAX  │ Saal 2       │
│ Kasse         │ Vorbereitungsküche    │ (420 Plätze) │ (180)        │
│ Foyer (410 m²)│ Bar & Cocktail-Lounge │ Saal 3 (170) │ Saal 4 (150) │
│ WC M/W/A/Baby │ VIP-Lounge            │ Saal 5 VIP   │ Akustik-     │
│               │ Shop · Arcade · Kids  │ (64)         │ schleusen    │
├───────────────┴───────────────────────┴──────────────┴──────────────┤
│ BOH: Theaterleitung · Disposition · Buchhaltung · Kassenbüro        │
└─────────────────────────────────────────────────────────────────────┘
```

### Ground-floor room summary

| Key | Name (DE) | Layer | Area m² | Capacity |
|---|---|---|---|---|
| entrance | Haupteingang & Windfang | foh | 96 | 80 |
| box_office | Kasse & Self-Service-Terminals | foh | 78 | 40 |
| foyer | Hauptfoyer, Wartezone & Garderobe | foh | 410 | 320 |
| wc_men / wc_women | Herren-/Damen-WC | foh | 38 / 42 | 12 / 14 |
| wc_accessible / wc_baby | Barrierefreies WC / Wickelraum | foh | 14 / 12 | 2 / 2 |
| concessions | Concessions, Popcorn & Gastro-Theke | gastro | 120 | 40 |
| prep_kitchen | Vorbereitungsküche & Kaltlager | gastro | 64 | 10 |
| bar | Kino-Bar & Cocktail-Lounge | gastro | 110 | 60 |
| vip_lounge | VIP-Lounge & Premieren-Bar | gastro | 84 | 30 |
| merch_shop | Kino-Shop & Merchandising | gastro | 70 | 25 |
| arcade | Arcade, Gaming & Entertainment | gastro | 62 | 35 |
| kids_lounge | Clown- & Kinder-Lounge | gastro | 68 | 30 |
| hall1 | Kinosaal 1 – IMAX Großsaal | halls | 480 | 420 |
| hall2 | Kinosaal 2 – Standard | halls | 300 | 180 |
| hall3 | Kinosaal 3 – Standard | halls | 300 | 170 |
| hall4 | Kinosaal 4 – Standard | halls | 280 | 150 |
| hall5 | Kinosaal 5 – VIP Luxury | halls | 230 | 64 |
| acoustic_locks | Akustik- & Lichtschleusen | halls | 46 | 10 |
| loading_bay | Anlieferung & Laderampe | boh | 90 | 8 |
| warehouse | Zentrallager & Kühlräume | boh | 110 | 10 |
| staff_room / staff_changing / staff_wc | Pausenraum / Umkleiden / Personal-WC | boh | 40 / 36 / 16 | 20 / 15 / 4 |
| theatre_office / dispatch / accounting_office / cash_office | Verwaltung | boh | 34 / 30 / 30 / 24 | 6 / 6 / 6 / 4 |
| first_aid | Erste Hilfe | safety | 18 | 4 |
| stairwell_north / stairwell_south | Sicherheitstreppenhaus | safety | 36 / 36 | 60 / 60 |

## Upper floor (OG)

Projection gallery, IT/projection technology, HVAC/UPS.

| Key | Name (DE) | Layer | Area m² | Capacity |
|---|---|---|---|---|
| projection | Vorführraum & Bildwerfergang | tech | 210 | 12 |
| server_room | Server- & IT-Raum | tech | 60 | 5 |
| hvac | HLK & Notstrom (UPS) | tech | 70 | 4 |
| stairwell_north / south | Sicherheitstreppenhaus (OG) | safety | 36 / 36 | 60 |

## Basement (-1) — parking & technical

```
┌──────────────────────────────┬───────────────┬──────────────────┐
│ Parkhaus L1 (~35)            │ ELR-001 Elektro│ HVAC-001 Lüftung │
├──────────────────────────────┼───────────────┼──────────────────┤
│ Parkhaus L2 (~35)            │ STR-002 Lager  │ JAN-001 Hausmeister│
│  (Rampenanbindung 15%)       │ Aufzug/Treppe  │ Notausgang        │
└──────────────────────────────┴───────────────┴──────────────────┘
```

| Bereich | Kennung | Bemerkung |
|---|---|---|
| Parkhaus L1 / L2 | PKG-I-001 | ~70 Stellplätze, Rampe 15 %, Deckenhöhe ≥ 2.20 m |
| Elektro | ELR-001 | Hauptverteilung, USV |
| Lüftung | HVAC-001 | Klima/Kältemaschine |
| Techniklager | STR-002 | Ersatzteile, Werkzeug |
| Hausmeister | JAN-001 | Reinigung, Werkzeug |

## Safety (MVStättV)

- 2 fire-rated stairwells (north/south) with direct exterior exit.
- Acoustic & light locks (Dw ≥ 65 dB) at every auditorium entrance.
- First-aid room on the ground floor; escape-route layer on the interactive map.

## Related assets

| Asset | Path |
|---|---|
| EG interactive SVG | `app/assets/img/vector/cinema_floorplan_eg.svg` |
| OG interactive SVG | `app/assets/img/vector/cinema_floorplan_og.svg` |
| Basement/ground/floor1/floor2 SVG | `app/maps/floor-plans/floorplan-*.svg` |
| Generator | `app/tools/generate_floor_plans.php` |
| Admin viewers | `admin_floor_plans`, `admin_facility` |
