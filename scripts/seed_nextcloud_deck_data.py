"""German Deck board data: 4 boards, exact 4 status columns, real cards.

Columns per master plan: Noch nicht in Planung, In Planung, Aktuell,
Abgeschlossen.
"""
from __future__ import annotations

BOARD_COLORS = {
    "Marketing": "e50914",
    "Events": "f5c518",
    "Technik": "1f9bd1",
    "Verwaltung": "8e44ad",
}

COLUMNS = ["Noch nicht in Planung", "In Planung", "Aktuell", "Abgeschlossen"]

OLD_BOARD_TITLES = [
    "Marketing", "Events & Planung", "Technik",
    "Gastronomie & Hospitality", "Einlass & Gästeservice",
    "Führung & Verwaltung",
]

CARDS = {
    "Marketing": {
        "Noch nicht in Planung": [
            "Instagram-Kampagne zur Filmpremiere planen",
            "Kooperation mit lokaler Bäckerei prüfen",
        ],
        "In Planung": [
            "Newsletter-Ausgabe März erstellen",
            "Plakatflächen in Altona buchen",
        ],
        "Aktuell": [
            "Social-Media-Kalender Q1 abstimmen",
            "Pressemitteilung Sommeropenair entwerfen",
        ],
        "Abgeschlossen": [
            "Neues Kinoplakat final freigegeben",
            "Fotoshooting für Website beauftragt",
        ],
    },
    "Events": {
        "Noch nicht in Planung": [
            "Filmreihe „Klassiker unter Sternen“ skizzieren",
            "Kundenabend für Firmenkunden anfragen",
        ],
        "In Planung": [
            "Sommeropenair-Budget freigeben",
            "Saalplan Premiere Altona abstimmen",
        ],
        "Aktuell": [
            "Einladungen Filmpremiere versenden",
            "Catering für Premierenabend bestellen",
        ],
        "Abgeschlossen": [
            "Kickoff Sommeropenair durchgeführt",
            "Sicherheitsbriefing dokumentiert",
        ],
    },
    "Technik": {
        "Noch nicht in Planung": [
            "Digital-Signage-Konzept ausarbeiten",
            "Ersatzlampe für Projektor Saal 2 bestellen",
        ],
        "In Planung": [
            "Wartungsfenster KW 10 festlegen",
            "Umbau Saal 2 durchplanen",
        ],
        "Aktuell": [
            "Tonanlage Saal 1 kalibrieren",
            "Notlicht-Prüfung durchführen",
        ],
        "Abgeschlossen": [
            "Projektor-Firmware aktualisiert",
            "Ticket für defekten Verstärker geschlossen",
        ],
    },
    "Verwaltung": {
        "Noch nicht in Planung": [
            "Dienstplan April vorbereiten",
            "Archiv-Ordnungskonzept erstellen",
        ],
        "In Planung": [
            "Jahresabschluss 2025 vorbereiten",
            "Schulung Datenschutz terminieren",
        ],
        "Aktuell": [
            "Kassenbericht Woche 05 prüfen",
            "Reisekostenabrechnungen freigeben",
        ],
        "Abgeschlossen": [
            "Dienstplan Januar veröffentlicht",
            "Inventur Büro abgeschlossen",
        ],
    },
}