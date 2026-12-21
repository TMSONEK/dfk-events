# DFK Events – Coffeedates (Sonderformat)

Stand: 21.12.2026 · Status: umgesetzt (Migration 8), Abnahme auf der Testseite offen.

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

- Die **DRE ist Pflicht**, wie bei Veranstaltungen.
- Zur selben Uhrzeit gibt es **keine zwei Termine**. Termine dürfen sich auch nicht überschneiden.

## Umsetzung

- **Backend:** eigener Menüpunkt „Neues Coffeedate“ mit eigener Maske (Rückmeldung aus der Demo, 21.12.2026). Die Art steht beim Anlegen fest. In der Maske stehen die Dauer je Termin in Minuten und eine Liste von Terminen (Datum, Uhrzeit). Veranstaltungsart, Beginn, Ende und Teilnehmerzahl ergeben sich daraus. Ort, Warteliste und Begleitpersonen entfallen.
- **Auswahl:** eigener kleiner Monatskalender ohne Bibliothek. Tage mit freien Terminen sind hervorgehoben, ein Klick zeigt die Uhrzeiten. Der Kalender passt auch auf das Handy; ohne JavaScript erscheint eine Liste nach Tagen. Gebuchte und vergangene Termine werden nicht angeboten.
- **Formular:** wie bei Veranstaltungen, ohne weitere Personen. Stadt/Region und „Was interessiert Sie besonders?“ legt das Plugin beim ersten Speichern als Zusatzfelder an, sie lassen sich im Backend ändern.
- **Mail:** eine Mail an essen@dfk.eu mit Termin und Angaben, „Antworten“ geht an die buchende Person. Adresse und Text stehen in `dfk_settings` (`coffeedate_mail_to`, `mail_coffeedate_subject`, `mail_coffeedate_body`). Auch bei einer Stornierung geht keine Mail an die buchende Person. Nach der Buchung zeigt die Website den Termin und den Hinweis, dass eine Einladung per Mail folgt.
- **Sicherheit gegen Doppelbuchung:** Der Termin wird in derselben gesperrten Transaktion geprüft wie heute die freien Plätze.
- **Unverändert nutzbar:** Anmeldeliste, Stornierung (der Termin wird wieder frei), MV-Views, Löschung nach 30 Tagen. Die Frist zählt ab dem letzten Termin.

### Schemaänderung (Migration 8)

| Tabelle | Spalte | Bedeutung |
|---|---|---|
| `dfk_events` | `slot_minutes` SMALLINT UNSIGNED NULL | Dauer je Termin; NULL = normale Veranstaltung |
| `dfk_events` | `slots` JSON NULL | Liste der Terminbeginne |
| `dfk_registrations` | `slot_starts_at` DATETIME NULL | gebuchter Termin; NULL = normale Anmeldung |

Dazu eine zusätzliche Spalte `Termin` in der View `dfk_mv_anmeldungen_v1`. Bestehende Spalten bleiben unverändert.

Gebuchte Termine lassen sich erst nach der Stornierung entfernen.
