# Konfiguration — Keys-Inventar (A-10)

> **Zweck:** Alle `Konfiguration`-Keys (`Schlüssel`/`Wert`) inkl. Setter/Reader/Default/UI-Seite inventarisieren.
> **Quellen (gelesen am 15.12.2026):** `kino/db.php` Z.317–332 (`konfiguration()`), `kino/sql/cinehausdb.sql` (14 `INSERT`-Blöcke: Z.405, 427, 438, 449, 1079, 1087, 1133, 1218, 1242, 1299, 1386, 1400, 1436, 1603), `kino/includes/*` (Reader/Wrapper), `kino/pages/*` (UI-Setter: `admin_system.php`, `admin_ai.php`, `admin_nextcloud.php`), `kino/cli/*`.
> **Status:** `[x]` G1-02 (A-10) erledigt — **76 Keys** erfasst.

## 1. Zugriffs-Mechanik

- `konfiguration(string $schluessel, string $default = '0'): string` (`kino/db.php` Z.317–332): liest `SELECT Schlüssel, Wert FROM Konfiguration` einmal pro Request (statischer Cache); Tabelle `Konfiguration` (`Schlüssel` PK, `Wert` TEXT, `Beschreibung`).
- Wrapper: `ki_config()` (`includes/ai.php` Z.91–94 → `konfiguration()`); `ImageBridge::config()` (`includes/image_bridge.php` Z.116–135, DB-first + Env-Fallback); `zahlung_sim_url()` (`includes/payments.php` Z.54–57 → `sim_<anbieter>_url`); `rss_quellen_liste()` (`includes/rss.php` Z.33–36 → `rss_quellen` / `rss_quellen_en`).
- Setter: `system_config_speichern()` (`pages/admin_system.php` Z.28–36, `INSERT ... ON DUPLICATE KEY UPDATE`); direkte `INSERT`s in `pages/admin_ai.php` Z.71/105/115, `pages/admin_nextcloud.php`, `dev_and_test/tes_seed/webhook_cron.php` Z.78, `cli/seed_sim_test_data.php` Z.74.

## 2. Kennzahlen

- **76 Keys** gesamt (direkt oder über Wrapper gelesen/gesetzt).
- **73** in `cinehausdb.sql` geseedet; **3** ohne SQL-Seed: `ki_system_prompt` (nur Admin-UI), `paypal_live_base_url` (nur Admin-UI), `rss_quellen_en` (nur Reader).
- **„gelesen, nie gesetzt" (1):** `rss_quellen_en` — gelesen in `includes/rss.php` Z.35, kein Seed/Setter gefunden.
- **„gesetzt, nie gelesen" (4):** `kasse_aktiv`, `kasse_zahlarten`, `kasse_provider`, `kasse_terminal_env` — nur Seed in `cinehausdb.sql` Z.1440–1443, kein Reader in `kino/`.
- **UI-Seiten:** `Verwaltung → System` (`admin_system.php`), `Verwaltung → KI` (`admin_ai.php`), `Verwaltung → Nextcloud` (`admin_nextcloud.php`); Rest nur SQL/CLI.

## 3. Allgemein & Betrieb (14)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| paar_zuschlag | SQL Z.406 | db.php Z.315, seats.php Z.122/282 | `4.00` | – (nur SQL) |
| oeffnung_zeit_text | SQL Z.1134, admin_system.php Z.133 | footer.php Z.45, admin_system.php Z.653 | Text | System → Öffnungszeiten |
| standort_info_text | SQL Z.1300, admin_system.php Z.136 | footer.php Z.52, receipt.php Z.107, admin_system.php Z.655 | Text | System → Öffnungszeiten/Standort |
| ki_aktiv | SQL Z.450, admin_system.php Z.156 | footer.php Z.8, ai.php `ki_aktiv()` Z.98–101 | `1` | System → Allgemein (Not-Aus) |
| ki_chat_vorschlaege | SQL Z.1137, admin_system.php Z.147 | chat_endpoint.php Z.41, admin_system.php Z.660 | JSON-Liste | System → Chat-Schnellfragen |
| verwaltung_bereiche | SQL Z.1437 | management.php Z.25 | JSON-Liste | – (nur SQL) |
| rss_quellen | SQL Z.438–442, admin_system.php Z.207/232/247 | admin_system.php Z.388, rss.php Z.36 | JSON (7 Feeds) | System → RSS-News |
| rss_quellen_en | — (**nie gesetzt**) | rss.php Z.35 (`configKey` bei locale=en) | leer | – (**OFFEN**) |
| rss_quellen_zusatz | SQL Z.442 (`[]`, retired) | rss.php Z.67 | `[]` | – (retired) |
| news_rss_url | SQL Z.428 (LEGACY, `''`) | rss.php Z.39 | leer | – (LEGACY) |
| news_rss_aktiv | SQL Z.429, admin_system.php Z.164 | rss.php Z.101, admin_system.php Z.163/257 | `1` | System → RSS-News |
| security_headers_aktiv | SQL Z.1401, admin_system.php Z.120 | security.php Z.20/30, api/index.php Z.314 | `1` | System → Security |
| security_hsts_aktiv | SQL Z.1402, admin_system.php Z.121 | security.php Z.21/56, api/index.php Z.318 | `0` | System → Security |
| security_csp_aktiv | SQL Z.1403, admin_system.php Z.122 | security.php Z.22/60, api/index.php Z.319 | `0` | System → Security |

## 4. Belege / Zahlung / Mail (29)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| firma_name | SQL Z.1243, admin_system.php Z.105 (Loop) | receipt.php Z.23, admin_system.php Z.563 | `CINEHAUS Kino- und Veranstaltungs-GmbH` | System → Belege |
| firma_strasse | SQL Z.1244, admin_system.php Z.105 | receipt.php Z.24, admin_system.php Z.566 | `Kinoweg 1` | System → Belege |
| firma_ort | SQL Z.1245, admin_system.php Z.105 | receipt.php Z.25, admin_system.php Z.569 | `61194 Nidderau` | System → Belege |
| firma_land | SQL Z.1246, admin_system.php Z.105 | receipt.php Z.26 | `DE` | System → Belege |
| firma_ust_id | SQL Z.1248, admin_system.php Z.105 | receipt.php Z.27, admin_system.php Z.574 | `''` | System → Belege |
| firma_steuernr | SQL Z.1247, admin_system.php Z.105 | receipt.php Z.28, admin_system.php Z.577 | `''` | System → Belege |
| firma_konto_iban | SQL Z.1249, admin_system.php Z.105 | receipt.php Z.29, admin_system.php Z.580 | `''` | System → Belege |
| rechnung_prefix | SQL Z.1250, admin_system.php Z.105 | numbers.php Z.78, admin_system.php Z.585 | `RE` | System → Belege |
| buchung_prefix | SQL Z.1251, admin_system.php Z.105 | numbers.php Z.59, admin_system.php Z.588 | `B` | System → Belege |
| kunden_prefix | SQL Z.1252, admin_system.php Z.105 | numbers.php Z.48, admin_system.php Z.591 | `K` | System → Belege |
| ust_satz_prozent | SQL Z.1253, admin_system.php Z.110 | numbers.php Z.96, receipt.php Z.147, admin_system.php Z.594 | `19` | System → Belege |
| zahlung_anbieter | SQL Z.1254, admin_system.php Z.60 | payments.php Z.186, receipt.php Z.225, members.php Z.120, admin_system.php Z.285 | `keine` | System → Bezahlung |
| zahlung_modus | SQL Z.1255, admin_system.php Z.61 | payments.php Z.187, members.php Z.123, admin_system.php Z.286 | `simulation` | System → Bezahlung |
| sim_paypal_url | SQL Z.1256, admin_system.php Z.65 (Loop) | payments.php Z.56 (`sim_<anbieter>_url`), admin_system.php Z.478 | `http://localhost:8181` | System → Bezahlung |
| sim_stripe_url | SQL Z.1257, admin_system.php Z.65 | payments.php Z.56, admin_system.php Z.481 | `http://localhost:8182` | System → Bezahlung |
| sim_kreditkarte_url | SQL Z.1258, admin_system.php Z.65 | payments.php Z.56, admin_system.php Z.484 | `http://localhost:8183` | System → Bezahlung |
| paypal_live_base_url | admin_system.php Z.65 (**kein SQL-Seed**) | payments.php Z.86, admin_system.php Z.488 | leer | System → Bezahlung |
| mail_modus | SQL Z.1259, admin_system.php Z.79 | mail.php Z.23, admin_system.php Z.287 | `simulation` | System → E-Mail |
| mail_sim_url | SQL Z.1260, admin_system.php Z.80 | mail.php Z.24, admin_system.php Z.518 | `http://localhost:8184` | System → E-Mail |
| mail_smtp_host | SQL Z.1261, admin_system.php Z.82 | mail.php Z.25, admin_system.php Z.523 | `''` | System → E-Mail |
| mail_smtp_port | SQL Z.1262, admin_system.php Z.83 | mail.php Z.26, admin_system.php Z.526 | `587` | System → E-Mail |
| mail_smtp_user | SQL Z.1263, admin_system.php Z.84 | mail.php Z.27, admin_system.php Z.529 | `''` | System → E-Mail |
| mail_smtp_pass_env | SQL Z.1264, admin_system.php Z.85 | mail.php Z.21, admin_system.php Z.532 | `''` | System → E-Mail |
| mail_absender | SQL Z.1265, admin_system.php Z.89 | mail.php Z.29, admin_system.php Z.537 | `noreply@cinehaus.example` | System → E-Mail |
| mail_absender_name | SQL Z.1266, admin_system.php Z.91 | mail.php Z.30, admin_system.php Z.540 | `CINEHAUS Kinokasse` | System → E-Mail |
| beleg_mail_aktiv | SQL Z.1267, admin_system.php Z.112 | receipt.php Z.257, admin_system.php Z.597 | `1` | System → Belege |
| beleg_pdf_aktiv | SQL Z.1268, admin_system.php Z.113 | receipt.php Z.221, admin_system.php Z.599 | `1` | System → Belege |
| mail_outbox_max_versuche | SQL Z.1219 | mail.php Z.224 | `5` | – (nur SQL) |
| mail_outbox_batch | SQL Z.1220 | mail.php Z.221 | `25` | – (nur SQL) |

## 5. KI / Bildgenerierung (13)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| ki_endpoint | SQL Z.451, admin_ai.php Z.35 | ki_config (ai.php Z.91) / llm_bridge | `http://localhost:11434/v1` | KI |
| ki_modell | SQL Z.452, admin_ai.php Z.36 | ki_config / llm_bridge | `qwen4-35b-a2b` | KI |
| ki_api_key_env | SQL Z.453, admin_ai.php Z.37 | llm_bridge.php Z.213, ki_config | `''` | KI |
| ki_temperature | SQL Z.454, admin_ai.php Z.38 | ki_config | `0.7` | KI |
| ki_max_tokens | SQL Z.455, admin_ai.php Z.39 | ki_config | `1024` | KI |
| ki_rag_topk | SQL Z.456, admin_ai.php Z.40 | ki_config | `4` | KI |
| ki_provider_typ | SQL Z.460, admin_ai.php Z.44 | ki_config | `lokal` | KI |
| ki_api_key | SQL Z.461, admin_ai.php Z.67 (verschlüsselt) | ki_config / llm_bridge | `''` | KI |
| ki_embedding_modell | SQL Z.1080, admin_ai.php Z.41 | ki_config | `''` (leer = ki_modell) | KI |
| ki_system_prompt | admin_ai.php Z.42 (**kein SQL-Seed**) | admin_ai.php Z.141/287, ki_config | leer | KI |
| comfyui_provider | SQL Z.463, admin_ai.php Z.89 | image_bridge.php Z.86 (`config()`), ki_config | `auto` | KI (Bildgenerator) |
| comfyui_url | SQL Z.464, admin_ai.php Z.92 | image_bridge.php Z.92, ki_config | `''` | KI (Bildgenerator) |
| comfyui_api_key | SQL Z.465, admin_ai.php Z.112 (verschlüsselt) | image_bridge.php Z.66, ki_config | `''` | KI (Bildgenerator) |

## 6. REST-API / Webhooks (3)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| api_token_env | SQL Z.1081 | api/index.php Z.40, admin_api.php Z.24 | `KINO_API_TOKEN` | API & Sync (read-only Anzeige) |
| webhook_secret_env | SQL Z.1082 | webhooks.php Z.19, admin_api.php Z.148 | `KINO_WEBHOOK_SECRET` | API & Sync (read-only Anzeige) |
| webhook_last_run | SQL Z.1083, dev_and_test/tes_seed/webhook_cron.php Z.78 | dev_and_test/tes_seed/webhook_cron.php Z.27 | `''` | – (nur CLI) |

## 7. Kombi / Snacks (2)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| kombi_rabatt_prozent | SQL Z.1088 | snacks.php Z.122 | `0` | – (nur SQL) |
| kombi_rabatt_ab | SQL Z.1089 | snacks.php Z.123 | `3` | – (nur SQL) |

## 8. Mitgliederprogramm (6)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| mitglied_aktiv | SQL Z.1387 | members.php Z.23 | `1` | – (nur SQL) |
| mitglied_preis_monat | SQL Z.1388, cli/seed_bulk.php Z.152, cli/seed_personal.php Z.154 | members.php Z.45 | `4.90` | – (nur SQL/CLI) |
| mitglied_preis_jahr | SQL Z.1389, cli/seed_bulk.php Z.151, cli/seed_personal.php Z.152 | members.php Z.46 | `49.00` | – (nur SQL/CLI) |
| mitglied_rabatt_prozent | SQL Z.1390 | members.php Z.53 | `15` | – (nur SQL) |
| mitglied_vorteile | SQL Z.1391–1393 | members.php Z.218 | JSON-Liste | – (nur SQL) |
| mitglied_angebote | SQL Z.1394–1396 | members.php Z.198 | JSON-Liste | – (nur SQL) |

## 9. Nextcloud (5)

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| nextcloud_aktiv | SQL Z.1604, admin_nextcloud.php Z.38 | nextcloud_client.php Z.47, admin_nextcloud.php Z.133 | `0` | Nextcloud |
| nextcloud_url | SQL Z.1605, admin_nextcloud.php Z.39 | nextcloud_client.php Z.34, admin_nextcloud.php Z.105/139 | `http://localhost:8080` | Nextcloud |
| nextcloud_user_env | SQL Z.1606, admin_nextcloud.php Z.40 | nextcloud_client.php Z.35, admin_nextcloud.php Z.149 | `''` | Nextcloud |
| nextcloud_app_password_env | SQL Z.1607, admin_nextcloud.php Z.41 | nextcloud_client.php Z.36, admin_nextcloud.php Z.154 | `''` | Nextcloud |
| nextcloud_sync_pfad | SQL Z.1608, admin_nextcloud.php Z.42 | nextcloud_client.php Z.39, admin_nextcloud.php Z.143 | `/remote.php/dav/files` | Nextcloud |

## 10. Kasse (4) — gesetzt, nie gelesen

| Key | gesetzt in | gelesen in | Default | UI-Seite |
|---|---|---|---|---|
| kasse_aktiv | SQL Z.1440 | — (**kein Reader in `kino/`**) | `1` | – (**OFFEN**) |
| kasse_zahlarten | SQL Z.1441 | — | `["bar","ec"]` | – (**OFFEN**) |
| kasse_provider | SQL Z.1442 | — | `eigen` | – (**OFFEN**) |
| kasse_terminal_env | SQL Z.1443 | — | `''` | – (**OFFEN**) |

## 11. Abnahme G1-02

- [x] Jeder der **76** Keys hat ≥ 1 Beleg (SQL-Seed und/oder Setter/Reader-Fundstelle mit Datei:Zeile).
- [x] „gelesen, nie gesetzt" markiert: `rss_quellen_en`.
- [x] „gesetzt, nie gelesen" markiert: `kasse_aktiv`, `kasse_zahlarten`, `kasse_provider`, `kasse_terminal_env`.
- [x] Anzahl dokumentiert: 76 Keys (73 SQL-geseedet, 3 ohne Seed).
