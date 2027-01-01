# E2E Workflow Tests — realistic fake data

> Generated: 2027-01-01T16:39:22Z · 1:1 screenshot per step (API steps marked '(API)')

| WF | Step | Action | HTTP | Screenshot | Notes |
|---|---:|---|---:|---|---|
| WF-01 | 1 | Open registration page | 200 | shots/wf01_01_register_form.png | Zum Inhalt springen CineHouse Home Programm Galerie News Angebote Gastronomie & Shop Info Anmelden Registrieren  EN · En |
| WF-01 | 2 | Fill registration form (name=auditkunde2027, email=audit.kunde2027@example.org, passwort=***) | ok | shots/wf01_02_register_filled.png | filled |
| WF-01 | 3 | Submit registration | 200 | shots/wf01_03_register_result.png | Zum Inhalt springen CineHouse Home Programm Galerie News Angebote Gastronomie & Shop Info A auditkunde2027 Mein Konto Abmelden  EN · English Mein Konto Profil Buchungen & Reservierungen Gruppenkino CI |
| WF-02 | 1 | Fill login with new account (auditkunde2027) | ok | shots/wf02_01_login_filled.png | |
| WF-02 | 2 | Submit login (new account) | 200 | shots/wf02_02_after_login.png | logged_in=True authentik-server |
| WF-02 | 3 | Open account page as new account | 200 | shots/wf02_03_account.png | Zum Inhalt springen CineHouse Home Programm Galerie News Angebote Gastronomie & Shop Info Anmelden Registrieren  EN · English Zugriff verweigert (403) |
| WF-03 | 1 | Fill review form | ok | shots/wf03_01_review_filled.png | |
| WF-03 | 2 | Submit review | 200 | shots/wf03_02_review_result.png | Zum Inhalt springen CineHouse Home Programm Galerie News Angebote Gastronomie & Shop Info Anmelden Registrieren  EN · English Ihre Rezension Ihr Eintrag wurde gespeichert und ersch |
| WF-04 | 1 | Open admin_maintenance as super_admin | 200 | shots/wf04_01_maintenance.png | |
| WF-04 | 2 | Discover form fields | info | shots/wf04_02_form_fields.png | fields=[{"i":0,"ins":["csrf_token|hidden"]},{"i":1,"ins":["aktion|hidden","title|text","category|select-one","priority|select-one","scheduled_date|date"]}] |
| WF-04 | 3 | Submit maintenance task | 200 | shots/wf04_03_task_result.png | Die Website ist nicht erreichbar  Prüfe, ob „authentik-server“ einen Tippfehler enthält.  DNS_PROBE_FINISHED_NXDOMAIN Neu laden |
| WF-05 | 1 | Nextcloud WebDAV MKCOL /E2E-Audit-2027 | 201 | (API) | folder create |
| WF-05 | 2 | WebDAV PUT audit-test.txt | 201 | (API) | 35 bytes uploaded |
| WF-05 | 3 | WebDAV GET audit-test.txt | 200 | (API) | content=CINEHAUS E2E audit test file 2027-01-01 |
| WF-05 | 4 | WebDAV PROPFIND E2E-Audit-2027 | 207 | (API) | entries=2 |
| WF-05 | 5 | OCS create public share link | 200 | (API) | share_id=10848 token=Do8gDxsFWixd |
| WF-05 | 6 | OCS delete share 10848 | 200 | (API) | cleanup |
| WF-05 | 7 | WebDAV DELETE audit-test.txt | 204 | (API) | cleanup |
| WF-05 | 8 | WebDAV DELETE E2E-Audit-2027/ | 204 | (API) | cleanup |
| WF-06 | 1 | Dolibarr API POST /thirdparties | 200 | (API) | id=14 |
| WF-06 | 2 | Dolibarr API GET /thirdparties | 200 | (API) | count=5 |
| WF-06 | 3 | Dolibarr API GET /products | 200 | (API) | count=3 |
| WF-06 | 4 | Dolibarr API DELETE /thirdparties/14 | 200 | (API) | cleanup |
