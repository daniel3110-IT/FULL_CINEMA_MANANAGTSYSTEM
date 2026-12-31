# 04 — Room Catalogue (Raumkatalog)

> Source of truth: `app/includes/gallery_rooms.php` → `vector_map_rooms()`.
> 35 rooms with DE/EN name, layer, floor, area, capacity, description, staff roles.

## Front of house (foh)

| Key | Name (DE / EN) | Fl | Area m² | Cap. | Staff role |
|---|---|---|---|---|---|
| entrance | Haupteingang & Windfang / Main entrance | eg | 96 | 80 | usher_guest_service |
| box_office | Kasse & Self-Service-Terminals | eg | 78 | 40 | boxoffice_sales |
| foyer | Hauptfoyer, Wartezone & Garderobe | eg | 410 | 320 | usher_guest_service, customer_support |
| wc_men | Herren-WC | eg | 38 | 12 | facility_logistics |
| wc_women | Damen-WC | eg | 42 | 14 | facility_logistics |
| wc_accessible | Barrierefreies WC | eg | 14 | 2 | facility_logistics |
| wc_baby | Wickelraum / Baby changing | eg | 12 | 2 | facility_logistics |

## Gastronomy & experience (gastro)

| Key | Name (DE / EN) | Fl | Area m² | Cap. | Staff role |
|---|---|---|---|---|---|
| concessions | Concessions, Popcorn & Gastro-Theke | eg | 120 | 40 | concessions_bar |
| prep_kitchen | Vorbereitungsküche & Kaltlager | eg | 64 | 10 | kitchen_stewarding |
| bar | Kino-Bar & Cocktail-Lounge | eg | 110 | 60 | concessions_bar |
| vip_lounge | VIP-Lounge & Premieren-Bar | eg | 84 | 30 | events_b2b_vip |
| merch_shop | Kino-Shop & Merchandising | eg | 70 | 25 | boxoffice_sales |
| arcade | Arcade, Gaming & Entertainment-Zone | eg | 62 | 35 | entertainment_host |
| kids_lounge | Clown- & Kinder-Lounge (Family-Zone) | eg | 68 | 30 | entertainment_host |

## Auditoria (halls)

| Key | Name (DE / EN) | Fl | Area m² | Cap. | Staff role |
|---|---|---|---|---|---|
| hall1 | Kinosaal 1 – IMAX Großsaal | eg | 480 | 420 | usher_guest_service, projection_media_tech |
| hall2 | Kinosaal 2 – Standard-Multiplex | eg | 300 | 180 | usher_guest_service, projection_media_tech |
| hall3 | Kinosaal 3 – Standard-Multiplex | eg | 300 | 170 | usher_guest_service, projection_media_tech |
| hall4 | Kinosaal 4 – Standard-Multiplex | eg | 280 | 150 | usher_guest_service, projection_media_tech |
| hall5 | Kinosaal 5 – VIP Luxury | eg | 230 | 64 | usher_guest_service, events_b2b_vip |
| acoustic_locks | Akustik- & Lichtschleusen | eg | 46 | 10 | usher_guest_service |

## Back of house (boh)

| Key | Name (DE / EN) | Fl | Area m² | Cap. | Staff role |
|---|---|---|---|---|---|
| loading_bay | Anlieferung & Laderampe | eg | 90 | 8 | facility_logistics |
| warehouse | Zentrallager & Kühlräume | eg | 110 | 10 | facility_logistics |
| staff_room | Pausenraum / Staff break room | eg | 40 | 20 | facility_logistics |
| staff_changing | Umkleiden / Staff changing | eg | 36 | 15 | facility_logistics |
| staff_wc | Personal-WC / Staff WC | eg | 16 | 4 | facility_logistics |
| theatre_office | Theaterleitung / Cinema management | eg | 34 | 6 | cinema_management |
| dispatch | Disposition / Dispatch | eg | 30 | 6 | cinema_management, customer_support |
| accounting_office | Buchhaltung / Accounting | eg | 30 | 6 | finance_controlling |
| cash_office | Kassenbüro / Cash office | eg | 24 | 4 | finance_controlling, boxoffice_sales |

## Technology (tech, upper floor OG)

| Key | Name (DE / EN) | Fl | Area m² | Cap. | Staff role |
|---|---|---|---|---|---|
| projection | Vorführraum & Bildwerfergang | og | 210 | 12 | projection_media_tech |
| server_room | Server- & IT-Raum | og | 60 | 5 | admin_it_compliance |
| hvac | HLK & Notstrom (UPS) | og | 70 | 4 | facility_logistics |

## Safety (safety)

| Key | Name (DE / EN) | Fl | Area m² | Cap. | Staff role |
|---|---|---|---|---|---|
| first_aid | Erste Hilfe / First-aid room | eg | 18 | 4 | safety_security_haccp |
| stairwell_north | Sicherheitstreppenhaus Nord | eg/og | 36 | 60 | safety_security_haccp |
| stairwell_south | Sicherheitstreppenhaus Süd | eg/og | 36 | 60 | safety_security_haccp |

## Legend icons (Rev. 108 map overlay)

Pictograms per room are mapped in `vector_map_icon()` (e.g. box_office → ticket,
concessions → popcorn, bar → bar, vip_lounge → vip, hall1–5 → film, arcade →
arcade, kids_lounge → kids, merch_shop → shop, wc_* → wc, first_aid → firstaid,
stairwell → exit, projection → projector, server_room → server, hvac → hvac).
