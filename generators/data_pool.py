"""Authentic German (de_DE) name pools for a cinema and event business.

No placeholder names ("Max Mustermann", "Musterfirma") — every entry is a
realistic German company, person or street name.
"""
from __future__ import annotations

# --------------------------------------------------- B2B partner companies ---
FILM_DISTRIBUTORS = [
    "Nordlicht Filmverleih GmbH",
    "Alsterlicht Filmvertrieb GmbH",
    "Hanseatische Filmverleih KG",
    "Elbe Film Distribution GmbH",
    "Kranich Filmverleih GmbH",
    "Möwenblick Filmvertrieb e.K.",
    "Hafencity Filmverleih GmbH",
    "Lichtspiel Filmvertrieb GmbH",
    "Nebelhorn Film GmbH",
    "Rheinlust Filmverleih GmbH",
]

CATERING_COMPANIES = [
    "ElbCatering Hamburg GmbH",
    "Goldmarie Eventcatering GmbH",
    "Hafenküche Catering & Events e.K.",
    "Alster Genüsse GmbH",
    "Speicherstadt Catering GmbH",
    "Nordsee Delikatessen Service e.K.",
]

EVENT_AGENCIES = [
    "Eventwerk Hamburg GmbH",
    "Lichtblick Veranstaltungsmanagement GmbH",
    "NordEvent Agentur e.K.",
    "Hanseatic Events & More GmbH",
    "Szene Altona Veranstaltungs GmbH",
]

TECH_SERVICES = [
    "KinoTech Nord GmbH",
    "Projektionsdienst Altona e.K.",
    "Licht & Ton Hamburg GmbH",
    "CinemaSound Systems GmbH",
]

# ------------------------------------------------ B2C corporate bookers ------
B2C_COMPANIES = [
    "Alster & Partner Werbeagentur GmbH",
    "Nordwind Logistik GmbH",
    "HanseWerk IT Solutions GmbH",
    "ElbSegel Sportverein e.V.",
    "Kanzlei Bergmann & Kollegen",
    "Nordstern Versicherungsmakler AG",
    "Schlosserei & Metallbau Timm",
    "Reederei Nordstern GmbH",
]

# ------------------------------------------------------------- person names --
MALE_FIRST_NAMES = [
    "Lukas", "Felix", "Jonas", "Leon", "Tim", "Noah", "Ben", "Paul",
    "Elias", "Finn", "Moritz", "Jakob", "Maximilian", "Alexander",
    "Sebastian", "Tobias", "Christoph", "Stefan", "Daniel", "Thomas",
]

FEMALE_FIRST_NAMES = [
    "Emma", "Mia", "Hannah", "Anna", "Lena", "Lea", "Laura", "Sophie",
    "Katharina", "Julia", "Sarah", "Lisa", "Maria", "Claudia", "Sabine",
    "Nicole", "Sandra", "Anja", "Petra", "Monika",
]

LAST_NAMES = [
    "Müller", "Schmidt", "Schneider", "Fischer", "Weber", "Meyer",
    "Wagner", "Becker", "Schulz", "Hoffmann", "Schäfer", "Koch",
    "Bauer", "Richter", "Klein", "Wolf", "Schröder", "Neumann",
    "Schwarz", "Zimmermann", "Braun", "Krüger", "Hofmann", "Hartmann",
    "Lange", "Schmitt", "Werner", "Schmitz", "Krause", "Meier",
]

# ----------------------------------------------------- northern German roads -
STREETS = [
    "Große Bergstraße", "Palmaille", "Max-Brauer-Allee", "Holstenstraße",
    "Stresemannstraße", "Ottenser Hauptstraße", "Bahrenfelder Straße",
    "Luruper Hauptstraße", "Schnackenburgallee", "Kieler Straße",
    "Wandsbeker Marktstraße", "Bergedorfer Straße", "Harburger Ring",
    "Eppendorfer Weg", "Hoheluftchaussee", "Eimsbütteler Chaussee",
]

# ------------------------------------------------------------ cinema domain --
HALLS = [
    "Saal 1 (IMAX)", "Saal 2", "Saal 3", "Saal 4", "Saal 5",
    "Saal 6", "Saal 7", "Saal 8", "Saal 9", "Lounge A", "Lounge B",
]

EVENT_TITLES = [
    "Premiere: Der letzte Tango in Altona",
    "Sommeropenair: Klassiker unter Sternen",
    "IMAX-Special: Wüste atmet",
    "Schulvorstellung: Die unendliche Geschichte",
    "Corporate Event: Jahresabschluss-Veranstaltung",
    "Filmreihe: Norddeutsches Kino der 60er",
    "Special Screening: Regisseur im Gespräch",
    "Stummfilmgala mit Live-Begleitung",
    "Kino & Kulinarik: Weinprobe mit Film",
    "Kinderkino: Animationsfilm-Matinée",
    "Retro-Abend: DDR-Kino-Klassiker",
    "Filmfestival-Highlight: Berlinale-Besten",
    "Gala-Vorstellung: 25 Jahre CINEHAUS",
    "Dokumentarfilm-Abend: Hamburg im Wandel",
    "Mitternachtsvorstellung: Kultfilme der 80er",
]

EVENT_TYPE_PREFIXES = [
    ("Premiere", "Premiere"),
    ("Sommeropenair", "Open-Air"),
    ("IMAX", "Special Screening"),
    ("Schulvorstellung", "Schulvorstellung"),
    ("Corporate", "Corporate Event"),
    ("Filmreihe", "Filmreihe"),
    ("Special", "Special Screening"),
    ("Stummfilm", "Gala"),
    ("Kino & Kulinarik", "Gala"),
    ("Kinderkino", "Schulvorstellung"),
    ("Retro", "Filmreihe"),
    ("Filmfestival", "Special Screening"),
    ("Gala", "Gala"),
    ("Dokumentarfilm", "Filmreihe"),
    ("Mitternacht", "Special Screening"),
]

EVENT_DESCRIPTION_ENDINGS = [
    "Einlass 30 Minuten vor Beginn, freie Platzwahl.",
    "Mit moderiertem Vorprogramm und anschließendem Filmgespräch.",
    "Inklusive Begrüßungsgetränk und exklusiver Saalnutzung.",
    "Kartenvorverkauf online und an der Kinokasse.",
]

# ---------------------------------------------------------- invoice items ----
INVOICE_ITEM_POOL = [
    ("Filmvorführung – Eintrittskarten", 0.07),
    ("Saalmiete inkl. Bestuhlung", 0.19),
    ("Catering-Leistung (Speisen und Getränke)", 0.19),
    ("Projektionstechnik und Tonanlage", 0.19),
    ("Servicepersonal Veranstaltungsbetreuung", 0.19),
    ("GEMA-Gebühr (Musiknutzung)", 0.19),
    ("Marketing und Werbematerial", 0.19),
]

TICKET_PRICES = [8.5, 9.5, 11.0, 12.5, 14.0, 16.5, 18.0]
EVENT_CAPACITIES = [60, 90, 120, 180, 240, 320, 400]
EVENT_STATUSES = ["geplant", "bestätigt", "abgeschlossen"]

POSITIONS_BY_INDUSTRY = {
    "Filmverleih": ["Geschäftsführer", "Programmdirektor", "Disposition"],
    "Catering": ["Geschäftsführerin", "Eventleiter", "Küchenchef"],
    "Eventagentur": ["Geschäftsführer", "Projektleiterin", "Eventmanager"],
    "Projektionstechnik": ["Geschäftsführer", "Technischer Leiter", "Serviceleiter"],
}

PAYMENT_METHODS = ["Überweisung", "SEPA-Lastschrift", "Kreditkarte", "Barzahlung"]
