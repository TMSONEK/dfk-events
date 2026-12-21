# DFK Events – Coffeedates (Sonderformat)

Stand: 21.12.2026 · Status: Anforderungen geklärt, Umsetzungsvorschlag und Schemaänderung **noch nicht freigegeben**.

## Heutiger Ablauf

Gebucht wird über Calendly (eingebunden mit DFK-Logo, 15 Minuten je Termin). DFK Events soll das ersetzen.

## Anforderungen (Captain, 20. und 21.12.2026)

- Ein Coffeedate ist ein **Sonderformat einer Veranstaltung**, kein eigenes System.
- Es hat mehrere **Termine** (z. B. 10) mit einem festen Zeitfenster (heute 15 Minuten, genannt wurden auch 30; daher einstellbar). Die Termine legen die DFK-Anwälte fest.
- Ein Termin ist für **genau eine Person**, je Person und Coffeedate **nur ein Termin** (Prüfung über die E-Mail-Adresse wie bei Veranstaltungen).
- Die Auswahl läuft über einen kleinen **Kalender**.
- Coffeedates finden **online** statt (Zoom oder Teams).
- Gedacht vor allem für **Nichtmitglieder**, Mitglieder dürfen auch buchen.
- Die Anfrage geht per Mail an **essen@dfk.eu**.
- **Keine automatische Mail an die buchende Person.** Sie wird danach vom DFK persönlich per Mail eingeladen, mit dem Link zum Coffeedate. Das Plugin speichert keinen Link.
- Der **Name des Anwalts ist nicht sichtbar**.
- Angaben im heutigen Formular: Name (Pflicht), E-Mail (Pflicht), „Aus welcher Stadt/Region kommen Sie?“ (freiwillig), Nachricht vorab (freiwillig).

## Umsetzungsvorschlag

- **Backend:** Schalter „Coffeedate“ an der Veranstaltung. Dazu die Dauer je Termin in Minuten und eine Liste von Terminen (Datum, Uhrzeit). Veranstaltungsart, Beginn, Ende und Teilnehmerzahl ergeben sich daraus. Ort, Warteliste und Begleitpersonen entfallen.
- **Auswahl:** eigener kleiner Monatskalender ohne Bibliothek. Tage mit freien Terminen sind hervorgehoben, ein Klick zeigt die Uhrzeiten. Ohne JavaScript und auf schmalen Bildschirmen erscheint eine Liste nach Tagen. Gebuchte und vergangene Termine werden nicht angeboten.
- **Formular:** wie bei Veranstaltungen, ohne weitere Personen. Stadt/Region und Nachricht werden als vorhandene Zusatzfelder angelegt.
- **Mail:** eine neue Mail an essen@dfk.eu mit Termin und Angaben. Die Adresse steht in `dfk_settings`. Nach der Buchung zeigt die Website den Termin und den Hinweis, dass eine Einladung per Mail folgt.
- **Sicherheit gegen Doppelbuchung:** Der Termin wird in derselben gesperrten Transaktion geprüft wie heute die freien Plätze.
- **Unverändert nutzbar:** Anmeldeliste, Stornierung (der Termin wird wieder frei), MV-Views, Löschung nach 30 Tagen. Die Frist zählt ab dem letzten Termin.

### Schemaänderung (Migration 8)

| Tabelle | Spalte | Bedeutung |
|---|---|---|
| `dfk_events` | `slot_minutes` SMALLINT UNSIGNED NULL | Dauer je Termin; NULL = normale Veranstaltung |
| `dfk_events` | `slots` JSON NULL | Liste der Terminbeginne |
| `dfk_registrations` | `slot_starts_at` DATETIME NULL | gebuchter Termin; NULL = normale Anmeldung |

Dazu eine zusätzliche Spalte `Termin` in der View `dfk_mv_anmeldungen_v1`. Bestehende Spalten bleiben unverändert.

## Noch offen

1. Soll die DRE (Einwilligung in weitere Informationen) auch beim Coffeedate Pflicht sein? Das heutige Formular fragt sie nicht ab.
2. Kann es zur selben Uhrzeit mehrere Termine geben, weil mehrere Anwälte Zeit haben? Der Vorschlag geht von einem Termin je Uhrzeit aus.
