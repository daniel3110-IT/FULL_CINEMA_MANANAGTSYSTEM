"""German Talk channel data: 4 team channels with multi-turn conversations."""
from __future__ import annotations

# Old seeded rooms to be removed before re-seeding (all other rooms too,
# except personal "Note to self" rooms which Talk does not allow to delete).
CHANNELS = {
    "Marketing": {
        "depts": ("market",),
        "messages": [
            ("Sabine Krüger", "Guten Morgen zusammen! Die Plakatmotive für "
             "das Sommerprogramm sind fertig – Feedback bis Freitag?"),
            ("Timo Brandt", "Moin Sabine! Ich schaue mir die Motive heute "
             "Mittag an und gebe dir bis 15 Uhr Bescheid."),
            ("Sabine Krüger", "Super, danke dir. Denkt bitte an die Deadline "
             "für die Druckfreigabe am Montag."),
            ("Lena Hoffmann", "Die Social-Media-Anpassungen für Instagram "
             "sind ebenfalls in Arbeit. Ich stelle sie morgen in den Kanal."),
            ("Timo Brandt", "Perfekt. Ich kümmere mich parallel um die "
             "Newsletter-Ausgabe für März."),
        ],
    },
    "Events-Planung": {
        "depts": ("market", "entertain"),
        "messages": [
            ("Jonas Weber", "Hallo Eventteam! Das Sommeropenair nimmt Form "
             "an – der Saalplan für die Premiere ist hochgeladen."),
            ("Miriam Schulz", "Danke Jonas! Ich habe die Gästeliste für den "
             "Kundenabend aktualisiert und an die Verwaltung geschickt."),
            ("Jonas Weber", "Sehr gut. Bitte prüft noch das Catering – die "
             "Bestellung muss bis Mittwoch raus."),
            ("Miriam Schulz", "Catering ist bestätigt: Fingerfood und "
             "Getränke werden um 17 Uhr geliefert."),
            ("Jonas Weber", "Top, dann steht dem Ablauf nichts mehr im Weg. "
             "Nächstes Update im Kickoff am Donnerstag."),
        ],
    },
    "Technik-Support": {
        "depts": ("techn",),
        "messages": [
            ("Dennis Albrecht", "Achtung: Projektor in Saal 2 zeigt seit "
             "heute Morgen ein Flackern – ich bin dran."),
            ("Katrin Vogt", "Danke für die Info, Dennis. Soll ich die "
             "Vorstellung um 14 Uhr vorsorglich in Saal 1 legen?"),
            ("Dennis Albrecht", "Ja bitte, umleiten ist sicherer. Ich "
             "tausche die Lampe und teste bis 13 Uhr."),
            ("Katrin Vogt", "Erledigt – Saal 1 ist umgebucht und das "
             "Kassensystem informiert."),
            ("Dennis Albrecht", "Update: Lampe getauscht, Bild ist wieder "
             "stabil. Wartungsprotokoll ist ausgefüllt."),
        ],
    },
    "Allgemein-Chehaus": {
        "depts": ("all",),
        "messages": [
            ("Geschäftsführung", "Willkommen im Kanal Allgemein-Chehaus! "
             "Hier teilen wir ab sofort alle wichtigen Neuigkeiten."),
            ("Anna Berger", "Danke! Die Kassenabrechnung von Woche 05 ist "
             "geprüft und freigegeben."),
            ("Michael Kern", "Hinweis an alle: Die Schulung Datenschutz "
             "findet nächste Woche Dienstag um 10 Uhr statt."),
            ("Anna Berger", "Die Dienstpläne für Februar sind online – "
             "bitte bis Freitag bestätigen."),
            ("Geschäftsführung", "Vielen Dank an alle! Bei Fragen einfach "
             "hier im Kanal melden."),
        ],
    },
}

OLD_ROOM_NAMES = [
    "Marketing & Events", "Finance", "General", "Management",
    "Box Office Live", "Cinema Operations", "Shift Handover",
    "IT & Projection",
]
