**Neue funktone/Silunetone/DEV**

  
  

****Dynamische Preisgestaltung (Dynamic Pricing):****

- In der Dokumentation (06_AI_and_Automation/02_dynamic_pricing_and_scheduling.md) bereits angedacht, aber noch ausbaubar: Automatische Ticketpreis-Anpassung nach Auslastung, Wochentag, Uhrzeit (Matinee vs. Spätvorstellung), Film-Aktualität (Startwoche vs. 4. Woche) oder Sitzplatz-Kategorie (Loge, Parkett, VIP-Recliner).
    

- ****Kunden-Wallet & Apple/Google Wallet-Pässe:****
    
    - Während sim-wallet-pass als Simulator schon konzipiert ist, fehlt im Kundenkonto oft die direkte Generierung von signierten .pkpass-Dateien (Apple Wallet) oder Google-Wallet-Links für gebuchte Tickets und den digitalen CineClub-Mitgliedsausweis.
        
- ****Kinogutscheine & Rabatt-Bundles (Cross-Selling):****
    
    - Kombi-Pakete beim Online-Kauf (z. B. „2 Tickets + Großes Popcorn + 2 Getränke“ mit automatischem Rabatt und getrenntem Steuersatz von 7 % für Speisen und 19 % für Getränke/Tickets).
        

****Jugendschutz- & FSK-Prüfungs-Workflow:****

- Automatische Hinweismeldungen am Einlass-Scanner und an der Kasse bei FSK-16/18-Vorstellungen (inkl. Prüfung des hinterlegten Ü18-Tokens im Kundenkonto oder „Muttizettel“-Vermerk).
    

  
  

  
  

**sim-tms-scheduler** ****(Theatre Management System / TMS):****

- Simuliert die automatische Playlist-Steuerung im Vorführraum (Ingest von DCP-Filmpaketen, Festplatten-Speicherplatz auf dem Kino-Server, Vorprogramm-Werbung und Synchronisation der Startzeiten mit dem Kinoplan).
    

- **sim-online-ticketing-aggregator** ****(Kino.de / Cinestar / Filmstarts-Schnittstelle):****
    
    - Simuliert externe Ticket-Portale, die per REST-API Spielzeiten abrufen und Sitzplatz-Kontingente blockieren oder buchen (inkl. typischer API-Timeouts und Doppelbuchungs-Konflikte).
        

****Sneak-Preview- & Überraschungsfilm-Modul:****

- Buchbare Vorstellungen ohne vorab bekannten Filmtitel, bei denen Gäste erst nach der Vorstellung über den gezeigten Film abstimmen können (inkl. automatischer Verknüpfung des Films im Nachgang für die Statistik).
    

- ****Barrierefreiheits- & Inklusions-Verwaltung (Greta & Starks / Rollstuhlplätze):****
    
    - Markierung von Rollstuhlplätzen inkl. automatischer Mitbuchung einer kostenlosen Begleitperson (B-Ausweis-Logik) sowie Kennzeichnung von Vorstellungen mit Audiodeskription, Untertiteln (OmU/OmeU) oder Induktionsschleife.
        

****Schicht-Tauschbörse für Mitarbeiter:****

- Erweiterung des „Mein Konto“-Bereichs: Mitarbeiter können eingeteilte Schichten zum Tausch anbieten; Kollegen mit derselben Qualifikation/Rolle können übernehmen, und die Schichtleitung genehmigt per Klick.
    

- ****Wartelisten- & Restplatz-Alarm:****
    
    - Wenn eine Vorstellung ausgebucht ist, können sich Kunden auf eine Warteliste setzen. Werden reservierte, aber nicht bezahlte Plätze automatisch freigegeben (ablaufende Sitzsperre), verschickt das System eine automatische Benachrichtigung.
        
- ****Gutschein- & Firmenkunden-Portal (B2B-Kontingente):****
    
    - Unternehmen oder Schulen können online ein Ticket-Kontingent (z. B. 50 Code-Gutscheine) auf Rechnung kaufen und im eigenen Firmen-Dashboard sehen, wie viele Codes bereits eingelöst wurden.
        

  
  

**sim-fsk-id-scanner** ****(Ausweisleser / Altersverifikation):****

- Simuliert ein Ausweislesegerät an der Kasse oder am Einlass, das Geburtsdaten prüft (z. B. abgelaufener Ausweis, unter 16/18 Jahre, gültiger „Muttizettel“) und an das POS-System meldet.
    

**sim-gema-ffg-reporter** ****(Abgaben- & Filmförderungs-Schnittstelle):****

- Simuliert die monatliche Meldung der Netto-Ticketumsätze an die Filmförderungsanstalt (FFA) und GEMA (für Vorprogramm-Musik) inklusive Validierung der Meldeformate.
    

  
  

**sim-weather-traffic-api** ****(Wetter- & Auslastungs-Einflussfaktor):****

- Liefert simulierte Wetterdaten (z. B. Dauerregen am Wochenende vs. 32 °C Freibadwetter), um KI-Besucherprognosen (_Forecasting_) und dynamische Preisregeln unter verschiedenen Bedingungen zu testen.
    

- **sim-digital-menu-board** ****(Foyer-Preistafel & Ausverkauft-Sync):****
    
    - Simuliert die digitalen Bildschirme über der Snack-Theke, die automatisch „Ausverkauft“ anzeigen oder Alternativen bewerben, sobald ein Artikel im POS-Bestand auf 0 fällt.
        

  
  

****ilmfestival-, Marathon- & Double-Feature-Engine:****

- Buchung von zusammenhängenden Mehrteilern (z. B. _Herr der Ringe_-Triple-Feature oder lange Filmnächte) mit einem einzigen Kombi-Ticket, einem festen Stammplatz für alle drei Vorstellungen und automatischen Pausen-Zeitfenstern im Kinoplan.
    

- ****Trailer- & Vorprogramm-Manager (Werbedisposition):****
    
    - Verwaltung von Werbeblöcken und Trailern pro Vorstellung (FSK-geprüft: vor einem FSK-6-Film dürfen keine FSK-16-Trailer laufen), inklusive Berechnung der exakten Startzeit des Hauptfilms (_Feature Start Time_) für den Einlass und das _Cinema Control Center_.
        
- ****Kassensturz- & Tresor-Protokoll (Z-Bon-Erweiterung):****
    
    - Erweiterung des Kassensystems (admin_pos) beim Tagesabschluss: Zählprotokoll nach Münzen und Scheinen (Stückelung), automatische Differenzberechnung (Soll vs. Ist), Trinkgeld-Verbuchung und digitale Signatur durch die Schichtleitung (shift.handover).
        
- ****Gastronomie- & Sitzplatz-Service (In-Seat-Delivery für VIP-Säle):****
    
    - Gäste in VIP- oder Logen-Sälen können über einen QR-Code an der Armlehne während des Vorprogramms Snacks und Getränke nachbestellen, die vom Service-Personal direkt an Reihe und Platz gebracht werden.
        
- ****Schul- & Sondervorstellungs-Kalkulator (Mindestabnahme):****
    
    - Erweiterung der öffentlichen Gruppenkino-Route: Automatische Preisberechnung für geschlossene Vormittagsvorstellungen (z. B. Schulklassen ab 40 Personen mit vergünstigtem Schülerpreis und Freikarten für Begleitlehrer).
        
- ****Jugendschutz- & Sperrzeit-Wächter:****
    
    - Automatische Prüfung im Spielplan und beim Ticketkauf gemäß Jugendschutzgesetz (JuSchG): Warnung oder Buchungsblockade für Kinder/Jugendliche unter 16 bzw. 18 Jahren bei Spätvorstellungen, die nach 22:00 Uhr bzw. 24:00 Uhr enden.
        

  
  

  
  

- **sim-3d-glasses-recycler** ****(3D-Brillen-Ausgabe & Rückgabe-Zähler):****
    
    - Simuliert die automatische Zählung ausgegebener und zurückgegebener Mehrweg-3D-Brillen am Saalausgang samt Schwund-Warnung für die Inventur.
        

  
  

**sim-loyalty-kiosk-qr** ****(QR-Code- & NFC-Leser am Kiosk):****

- Simuliert das Scannen von digitalen CineClub-Mitgliedskarten oder Gutschein-Codes am Foyer-Terminal (inkl. ungültiger, abgelaufener oder bereits eingelöster Codes).
    

****Filmkopien- & Saal-Logistik (Interlock- & Festplatten-Planer):****

- Wenn ein Film zeitgleich oder leicht zeitversetzt in mehreren Sälen läuft („Mehrsaal-Filme“ im Kinoplan), prüft das System automatisch, ob genügend DCP-Kopien bzw. KDM-Schlüssel für alle zugewiesenen Server vorhanden sind, und warnt bei Hardware-Konflikten.
    

- ****Abonnement- & Stempelkarten-Verwaltung (CinePass-Regelwerk):****
    
    - Erweiterung der Mitgliedschaften: Sperrfristen für Top-Blockbuster in der Startwoche (_No-Free-Tickets_-Sperre der Verleiher), Aufpreise für 3D/Dolby Atmos/VIP-Sitze bei Flatrate-Pässen und automatische Einlösung nach 10 gesammelten Kinobesuchen.
        

****Reinigungs- & Turnaround-Zeiten-Rechner im Kinoplan:****

- Automatische Berechnung der benötigten Reinigungspause zwischen zwei Vorstellungen basierend auf der Saalgröße und den verkauften Tickets (z. B. 15 Min. bei 30 Gästen vs. 35 Min. bei ausverkauftem 400-Plätze-Saal) mit Warnung im Gantt-Zeitplan bei zu knappen Wechseln.
    

- ****Kunden-Feedback- & Saal-Mängelmelder (QR-Code im Saal):****
    
    - Gäste können nach dem Film per QR-Code auf dem Ticket oder am Sitzplatz blitzschnell bewerten (Bild, Ton, Temperatur, Sauberkeit) – bei kritischen Meldungen (z. B. „Ton asynchron“ oder „Getränk verschüttet“) erscheint sofort ein Alarm im _Cinema Control Center_.
        

****Gutschein-Design-Generator (Print@Home PDF):****

- Kunden können beim Online-Kauf eines Geschenkgutscheins ein Anlass-Motiv (Geburtstag, Weihnachten, Date-Night) und einen persönlichen Grußtext wählen, woraus das System ein druckfertiges PDF mit QR-Code erzeugt.
    

**sim-popcorn-warmer-inventory** ****(Lagerbestands- & Schwund-Simulator):****

- Simuliert den Verbrauch von Rohwaren (Mais, Öl, Sirup, Becher) im Verhältnis zu den verkauften POS-Artikeln und meldet Abweichungen (Schwund/Überportionierung) an das ERP-System.
    

**sim-peak-load-premiere** ****(Mitternachtspremieren-Stresstest):****

- Ein kombiniertes Last-Szenario für den sim_hub, das gleichzeitig 2.000 Online-Zugriffe auf den Saalplan, 500 parallele Sitzplatz-Reservierungen, 4 aktive POS-Kassen und 300 Drehkreuz-Scans innerhalb von 5 Minuten abfeuert.
    

****Bar- & Kassen-Trinkgeld-Verteilung (Tip-Pool-Rechner):****

- Ergänzung zur Zeiterfassung: Erfasstes Trinkgeld aus EC-Zahlungen (sim-tip-jar) und Bar-Abschlüssen wird automatisch anteilig nach geleisteten Schichtstunden auf das anwesende Service- und Kassenpersonal aufgeteilt.
    

****Lehrkräften- & Presse-Akkreditierungs-Portal:****

- Eigener Verifizierungs-Workflow für Filmjournalisten, Lehrer (für Schulkinowochen) und Filmkritiker, die darüber kostenlose Sichtungs- oder Begleitkarten anfordern können.
    

- ****Automatisches Sitzplatz-Abstands- & Puffer-System:****
    
    - Konfigurierbare Saalregeln (z. B. „Einzelplätze vermeiden“ – das System verhindert Buchungen, bei denen genau ein einzelner isolierter Sitzplatz zwischen zwei Gruppen übrig bleibt, um die Auslastung zu maximieren).
        
- ****Mehrwert- & Treuepunkte-Shop (CineCoins-Einlösung):****
    
    - Ausbau der CineCoins: Kunden können gesammelte Punkte direkt im Warenkorb gegen Sachprämien (Filmplakate, limitierte Popcorn-Eimer, Freigetränke) eintauschen, inklusive Bestandsabbuchung an der Theke.
        

  
  

****Schichtplan-Automatik nach Besucherprognose (KI-Staffing):****

- Verknüpfung der KI-Besucherprognose (_Forecasting_) mit der Dienstplanung: Das System berechnet anhand der erwarteten Ticketverkäufe, wie viele Kassen- und Thekenkräfte pro Stunde benötigt werden, und warnt bei Unterbesetzung.
    

****Autokino- & Open-Air-Modus:****

- Spezielle Saal-Logik für Sommerkino oder Autokinos: Buchung pro Stellplatz/Fahrzeug statt Einzelsitz, UKW-Frequenz-Anzeige auf dem Ticket, wetterabhängige Storno-/Verschiebe-Automatik bei Sturmwarnung und mobile Snack-Bestellung ans Auto.
    

**sim-hvac-air-quality-zones** ****(Mehrzonen-Lüftungs- & Wärmerückgewinnung):****

- Simuliert die zentrale Gebäudeleittechnik (GLT): Steuerung von Frischluftklappen, Wärmerückgewinnung zwischen einem voll besetzten großen Saal und einem leeren kleinen Saal sowie Frostschutz-Schaltungen.
    

**sim-pos-scale-weight-check** ****(Waagen- & Selbstbedienungs-Süßwaren-Check):****

- Simuliert eine an das Kassensystem angeschlossene Eichwaage für lose Süßwaren (_Pick & Mix_), die das Gewicht direkt an den POS-Warenkorb überträgt.
    

**sim-tse-fiskaly-cloud** ****(Cloud-TSE REST-API Mock):****

- Simuliert eine zertifizierte Cloud-TSE (wie Fiskaly oder Swissbit Cloud) mit echter Transaktions-Logik: startTransaction, updateTransaction (bei Warenkorb-Änderungen) und finishTransaction – inklusive kryptografischer Signatur-Zähler, Seriennummern und QR-Code-Daten für den Kassenbon.
    

**sim-pos-sumup-zvt** ****(EC-Kartenterminal / ZVT-Protokoll-Simulator):****

- Ergänzt die Zahlungssimulatoren um ein echtes stationäres Kartenterminal-Protokoll (ZVT / OPI) mit interaktiver Web-UI: Sie können am Bildschirm „Karte stecken“, „Kontaktlos/Apple Pay“, „PIN falsch“, „Karte gesperrt“ oder „Kassenschnitt durchführen“ klicken.
    

**sim-sms-whatsapp-gateway** ****(2FA- & Ticket-Versand-Container):****

- Ergänzt den bestehenden stalwart-mail-Container um ein lokales Web-Postfach für SMS und WhatsApp-Nachrichten (z. B. für 2-Faktor-Codes beim Admin-Login, Ticket-Links per WhatsApp oder kurzfristige Vorstellungs-Absagen).
    

  
  

  
  

**#############################################**

Das ist eine hervorragende Architektur-Idee, die perfekt zu Ihrem bestehenden dev_and_test/-Konzept passt: Anstatt auf dem Handy zu testen, läuft ein ****eigenständiger Docker-Container als interaktiver Smartphone-Simulator****, den Sie bequem im Browser am PC öffnen und bedienen können.

So lässt sich dieses Konzept nahtlos in CINEHAUS integrieren:

  
  

**1. Architektur: Der Smartphone-Simulator-Container (****sim-smartphone-client****)**

- ****Eigenständiger Container (******dev_and_test/services/sim_smartphone/******):**** Ein schlanker Container (z. B. Alpine + Python/Nginx oder Chromium-Kiosk-Frame auf Port 9033), der im Browser eine ****realistische Smartphone-Ansicht (Rahmen, Notch, Touch-Steuerung, iOS/Android-Profil)**** darstellt.
    
- ****Zwei umschaltbare Modi per Tab:****
    
    - ****Kunden-Modus („Mein Konto“ & Wallet):**** Lädt die echte CINEHAUS-Website (http://web:80) in einem mobilen Viewport (z. B. 390×844 px) und fügt simulierte Smartphone-Hardware hinzu.
        
    - ****Mitarbeiter-Modus (Staff-App):**** Zeigt die mobile Mitarbeiter-Ansicht (Ticket-Scanner, Stempeluhr, Dienstplan, Saal-Mängelmelder) mit simulierten Hardware-Sensoren.
        
- ****Direkte Ansteuerung der CINEHAUS-Webseite:**** Der Simulator greift über die echte REST-API (/api/v1/...) und die regulären Web-Routen (?seite=mein_konto, ?seite=admin_scan) auf die Hauptanwendung zu – genau so, wie es ein echtes Smartphone tun würde.
    

  
  

**2. Simulierte Smartphone-Hardware & Funktionen im Container**

Über eine Steuerungsleiste neben dem virtuellen Handy-Bildschirm können Sie im Browser folgende Aktionen per Klick auslösen:

- ****Virtuelle Kamera (QR-Code-Injection):**** Statt einer echten Handykamera wählen Sie per Dropdown ein Test-Ticket aus der Datenbank (z. B. _Gültiges Ticket_, _Bereits gescannt_, _FSK-18 ohne Verifizierung_, _Abgelaufener Gutschein_), und das virtuelle Smartphone „scannt“ diesen QR-Code direkt in die Web-App.
    
- ****Biometrie- & Passkey-Button:**** Simuliert einen erfolgreichen oder fehlgeschlagenen Fingerabdruck-/Face-ID-Scan für den Ein-Klick-Login in „Mein Konto“.
    
- ****Netzwerk-Schalter (5G / Funkloch / Flugmodus):**** Kappt per Klick die Verbindung des virtuellen Handys zum CINEHAUS-Server, um zu testen, ob offline gespeicherte Tickets im Wallet angezeigt und Stempelzeiten nach Wiederverbindung sauber synchronisiert werden.
    
- ****Standort- & Kino-WLAN-Toggle:**** Schaltet zwischen „Im Kino-WLAN / GPS vor Ort“ und „Zuhause“ um, damit Sie testen können, ob das mobile Einstempeln für Mitarbeiter außerhalb des Kinos korrekt blockiert wird.
    
- ****Push-Benachrichtigungs-Vorschau:**** Zeigt eingehende Web-Push-Nachrichten (z. B. _„Film startet in 30 Min. in Saal 2“_ oder _„Schichttausch genehmigt“_) als realistisches Sperrbildschirm-Banner auf dem virtuellen Handy an.
    

  
  

**3. Einbindung in Ihr bestehendes CINEHAUS-System**

- ****Docker-Profil &**** **stack_registry.json******:**** Der Container wird unter der Gruppe mobile oder foyer registriert (127.0.0.1:9033) und erscheint automatisch im ****Control Center GUI**** (Quick Launch) sowie im neuen **sim_hub.php**.
    
- ****Steuerung über das Cinema Control Center:**** Vom Admin-Bereich (?seite=cinema_control) aus können Sie per Knopfdruck Test-Push-Nachrichten an das simulierte Kunden- oder Mitarbeiter-Handy senden und die Reaktion live verfolgen.
    

Möchten Sie, dass ich für diesen **sim-smartphone-client******-Container**** eine ****fertige technische Spezifikation (******SPEC_sim_smartphone_client.md******)**** inklusive Docker-Konfiguration, Port-Zuordnung, API-Endpunkten und UI-Aufbau im exakten Stil Ihres 00_OPEN_TOPICS-Ordners erstelle?

#########################
ldap, lam, autentik al wirejk togethet 
autentik ldap s wort to gehten st single singe onn (sso) ind  webseidallnextcloud  talwart-mail  nvoice-ninja dolibarr ap in on app login in  wih ldap acconut automatic in all apps ait logimn wen app changes
stalwart-mail - all ldap account mila (for ldap account createn) (doamen: cinehaus.local)
 stalwart-mail   integart  automatci with nextcloud  /( work withe nextcloud- mail  lsfrondend)
 
inkvoice docken conter dont nee anymore
#########################

Dockunenatonan akuelleren werwitern





README.md -Y funktoneunsagn entefern

eigdn dtändif Feache.md mit augleiser hgruppen der dunhteon simlestone dev umbeung /Rpduungebung etebelisch