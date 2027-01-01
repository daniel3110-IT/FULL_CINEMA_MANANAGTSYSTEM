# Workflow fixups — corrected selectors

> Generated: 2027-01-01T16:41:05Z · replaces wrong-button submits from workflows.md (WF-02/WF-04)

| WF | Step | Action | HTTP | Screenshot | Notes |
|---|---:|---|---:|---|---|
  fill login form: filled
| WF-02b | 1 | Clean-session login as auditkunde2027 | 200 | shots/wf02b_01_after_login.png | url=http://localhost:8081/index.php?seite=home title=Home – CINEHAUS out=False |
| WF-02b | 2 | Account page as auditkunde2027 | 200 | shots/wf02b_02_account.png | Zum Inhalt springen CineHouse Home Programm Galerie News Angebote Gastronomie & Shop Info A auditkunde2027 Mein Konto Abmelden  EN · English Mein Konto Profil B |
| WF-04b | 1 | Fill maintenance form (title=E2E-Audit Wartungsaufgabe, date=2027-01-05) | ok | shots/wf04b_01_form_filled.png | filled |
| WF-04b | 2 | Submit maintenance form (Speichern) | 400 | shots/wf04b_02_result.png | Zum Inhalt springen CineHouse  ⌘K Befehlspalette  EN · English S Super Admin Super Admin ← Zurück zur Cinema Website Start & Live ▾ Programm & Filme ▾ Vertrieb & Gäste ▾ Gastronomie & Shop ▾ Marketing & Event ▾ Personal  |
| W-07 | 1 | Submit header logout form (POST ?seite=logout) | 200 | shots/w07_01_after_logout_post.png | url=chrome-error://chromewebdata/ title=authentik-server |
