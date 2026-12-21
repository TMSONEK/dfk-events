# DFK Events – Architektur

Stand: 17.12.2026 · Status: **Freigegeben (Captain, 17.12.2026)**

Die ursprüngliche Analyse (Widersprüche, Optionen, Codeskizzen) ist erledigt und wurde entfernt; sie steht in der Git-Historie bis Commit `32326d6`.

## 0. Bereits getroffene Entscheidungen

| ID | Entscheidung | ADR |
|---|---|---|
| E-F1 | Keine Bezahlung im Plugin, es ist ein reines **RSVP-System**. Kostenpflichtige Veranstaltungen bekommen nur einen Hinweis auf die DFK-Kompetenz GmbH. | [0001](adr/0001-keine-bezahlung.md) |
| E-F3 | **Buchen ist immer ohne Login möglich.** Ein Login füllt nur Daten vor und ist keine Voraussetzung. | [0002](adr/0002-buchung-ohne-login.md) |
| E-F4 | Teilnehmerart per **Dropdown „Mitglied / Nichtmitglied“** für jede Person der Buchung, auch für mit angemeldete Gäste. Selbstauskunft ohne Prüfung, keine Mitgliedsnummer. „Gast“ = Begleitperson, nicht Nichtmitglied. | [0003](adr/0003-teilnehmerart-selbstauskunft.md) |
| – | Buchung = anmeldende Person + 1…n Teilnehmer. Die anmeldende Person nimmt standardmäßig selbst teil (Häkchen), kann aber auch nur andere anmelden. | [0004](adr/0004-anmeldende-person-und-teilnehmer.md) |
| E-F21 | Pflichtfelder je Teilnehmer: Vorname, Nachname, Mitglied/Nichtmitglied, E-Mail. Weitere Felder optional pro Event. | [0004](adr/0004-anmeldende-person-und-teilnehmer.md) |
| E-F23 | Bestätigungsmail vorerst nur an die anmeldende Person, mit Liste aller angemeldeten Personen. | – |
| E-F24 | Zusatzfelder können als „sensibel“ markiert werden (eingeschränkte Sichtbarkeit, verschlüsselt, nicht in API/Mails/Logs, automatische Löschung). | – |
| E-F15 | Alle Anmeldungen einer Veranstaltung werden **30 Tage nach dem Veranstaltungstermin** (Ende der Veranstaltung, nicht Anmeldedatum) automatisch gelöscht. Die MV gleicht vorher ab. | [0005](adr/0005-datenlebenszyklus-crm.md) |
| E-F26/27 | Schnittstelle zur MV: versionierte DB-Views mit eingeschränktem MySQL-Benutzer; keine Sync-Bestätigung, Bereinigung nach fester Frist. | [mv-schnittstelle.md](mv-schnittstelle.md) |
| E-F5 | Jedes Event gehört genau einem Veranstalter: DFK, Regionalgruppe, Netzwerk (oder Kooperation). Taxonomie `dfk_unit`, Kennung `T_Veranstalter.InterneID` der MV, kein Import, die Veranstalter werden im WP-Admin neu angelegt (MV, 18.12.2026). Reine Online-Events gehören immer dem DFK, hybride dem Veranstalter vor Ort. | [datenbankschema.md](datenbankschema.md) |
| E-F6 | Eventstatus: findet statt / abgesagt / verschoben. | – |
| E-F7 | Kein Freitext mehr: Veranstalter = Auswahl aus der Liste `T_Veranstalter` der MV, Kennung `InterneID`. Genau einer je Event (Pflicht). | [datenbankschema.md](datenbankschema.md) |
| E-F16 | Keine Migration der TEC-Veranstaltungen; Anmeldungen bei Bedarf von Hand. Nur Deutschland. 100–120 Veranstaltungen pro Jahr – schlank halten. | [0006](adr/0006-schlanker-umfang.md) |
| – | Drei Tabellen: Veranstaltungen (Zusatzfelder als JSON), Orte (mit Geokoordinaten) und Anmeldungen (eine Zeile je Person, Buchungs-ID, Wartelisten-Flag). MV wird gleich aufgebaut. | [0007](adr/0007-zwei-tabellen.md) |
| E-F9 | Warteliste manuell: kein automatisches Nachrücken, Mitgliederservice entscheidet. Passt eine Gruppe nicht vollständig, kommt die ganze Buchung auf die Warteliste. Mails nur bei Buchung, Storno, Änderung. | [0008](adr/0008-warteliste-und-mails.md) |
| – | MV schreibt Namenskorrekturen, Mitgliedsnummer und geprüften Status direkt in die Anmeldungen zurück (spaltengenaue MySQL-Rechte). | [0009](adr/0009-rueckschreiben-mv.md) |
| – | Die App bucht über die WordPress-Seite (reduzierte Anmeldeseite, Prüfung am Prototyp), keine Schreib-API. Termine liest das App-Backend über **einen** öffentlichen, nur lesenden und abgesicherten Endpunkt `GET /wp-json/dfk-events/v1/events`. | [app-anbindung.md](app-anbindung.md) |
| E-F17 | Kein Double-Opt-in in V1; Spamschutz über Honeypot und Rate-Limit. | [datenbankschema.md](datenbankschema.md) |
| E-T1/E-T6 | PHP 8.1; Geocoding der Orte automatisch über Nominatim, manuell korrigierbar; Testumgebung: Staging bei Mittwald. Weitere Festlegungen: [offene-punkte.md](offene-punkte.md). | – |
| Rahmen | Hosting: WordPress, MySQL ist nach Bedarf wählbar. Daher dürfen InnoDB und eine aktuelle MySQL-Version vorausgesetzt werden. | – |

## 1. Schichten

| Schicht | Aufgabe | Darf nicht |
|---|---|---|
| Controller | Anfrage annehmen, Eingaben prüfen, Service aufrufen, Template ausgeben | SQL, Geschäftsregeln |
| Service | Geschäftslogik, genau einmal vorhanden | `$_POST`/`$_GET`, Ausgabe, SQL |
| Repository | einziger Ort mit SQL (`$wpdb->prepare`) | Geschäftsregeln, Ausgabe |
| Model | Fachobjekte | Datenbank, WordPress-Funktionen |
| Template | Darstellung, Escaping | Datenbank, Geschäftslogik |

`Plugin.php` erzeugt die Objekte und meldet die WordPress-Hooks an. Kein Framework, kein DI-Container. Namespace: `DFK\Events\`.

## 2. Verzeichnisstruktur

```
dfk-events/
├── dfk-events.php            Plugin-Header, Autoloader, Start
├── src/
│   ├── Plugin.php            Objekte verdrahten, Hooks, dfk_event, dfk_unit, Cron
│   ├── Database.php          Tabellen, MV-Views, Startwerte, Versionierung
│   ├── Model/                Event, Venue, Registration (dazu kleine Enums)
│   ├── Repository/           EventRepository, VenueRepository, RegistrationRepository, SettingsRepository
│   ├── Service/              EventService, BookingService, MailService, GeoService
│   └── Controller/           FrontendController, BookingController, EventAdminController,
│                             MasterDataController (Orte, Veranstalter),
│                             RegistrationAdminController, ApiController
├── templates/                Übersicht, Detailseite, Anmeldeformular, Admin
├── assets/                   je eine kleine CSS- und JS-Datei, kein Build-Schritt
├── tests/                    Buchungsregeln, Kapazität, Bereinigung
└── docs/
```

Das sind 19 Klassen statt der zuvor geplanten 37 (jeweils ohne Enums). Eine Klasse wird erst geteilt, wenn sie unübersichtlich wird.
