# DFK Events – Umsetzungsplan V1

Stand: 17.12.2026 · Status: **Freigegeben (Captain, 17.12.2026)** · Ziel: produktiv bis Ende Januar 2027

## 1. Umfang

**V1 (Januar)**

- Veranstaltungen und Orte im WP-Admin pflegen, Veranstalter aus der Liste
- Übersicht als Karten, Filter nach Zeitraum und Veranstalter
- Detailseite mit Google-Karte und Kalenderexport
- Anmeldung für mehrere Personen, Kapazität ohne Überbuchung, Warteliste
- Zusatzfelder (nicht sensible)
- Anmeldeliste im WP-Admin: stornieren, nachrücken lassen
- die vier Mails
- Views für die MV, Löschung nach 30 Tagen
- Lese-Endpunkt für die App (nötig, sobald The Events Calendar abgeschaltet wird)

**Auf später verschoben**

| Funktion | Folge für V1 |
|---|---|
| Standortsuche, Umkreisfilter, Entfernung | Koordinaten werden schon gespeichert, die Suche kommt ohne Umbau dazu |
| Kompakte Listenansicht | nur Karten wie heute |
| Sensible Zusatzfelder mit Verschlüsselung | Personalausweisnummern werden in V1 **nicht** über das Formular erhoben |
| Reduzierte Anmeldeseite für die App | Anmeldung nur über die Website |
| App-Schlüssel, Anfragebegrenzung und Abschalter am Lese-Endpunkt | es bleiben: nur lesen, nur Veröffentlichtes, keine Personendaten, feste Felder, 5 Minuten Zwischenspeicher |
| Rückschreiben durch die MV (ADR 0009) | Spalten sind angelegt, Rechte werden vergeben, wenn die MV so weit ist |
| **Coffeedates** (Wunsch vom 20.12.2026): Interessenten buchen ein Gespräch mit einem DFK-Anwalt; der DFK gibt Zeitfenster vor, ausgewählt wird über einen kleinen Kalender | noch nicht konzipiert; offene Fragen: ein Zeitfenster = eine Person? Anwalt wählbar oder fest je Termin? Ort/online? Gäste erlaubt? Mails und Absage wie bei Veranstaltungen? Eigene Art oder Sonderform einer Veranstaltung? |

Shortcodes für Elementor waren schon für Schritt 2 vorgesehen.

## 2. Etappen

| # | Ergebnis | Zieltermin |
|---|---|---|
| 1 | Veranstaltungen, Orte und Veranstalter im WP-Admin pflegbar; Tabellen angelegt | 08.01.2027 |
| 2 | Übersicht und Detailseite im bisherigen Erscheinungsbild | 13.01.2027 |
| 3 | Anmeldung, Warteliste, Mails, Anmeldeliste | 20.01.2027 |
| 4 | MV-Views, Löschung, App-Endpunkt; Gesamttest auf Staging, danach Produktivsetzung | 29.01.2027 |

Jede Etappe wird auf Staging geprüft und freigegeben, bevor die nächste beginnt.

## 3. Voraussetzungen

- Zugang zu Staging bei Mittwald (PHP 8.1, MySQL 8.0 oder MariaDB 10.6)
- ~~CSV mit den Veranstaltern aus der MV~~ entfällt: die MV legt die Veranstalter im WP-Admin neu an (18.12.2026)
- Absenderadresse und zentrale Kontaktadresse, für Etappe 3
- Vor der Produktivsetzung: MV liest die neuen Views, App-Backend liest den neuen Endpunkt

Die Umstellung der MV auf die neuen Views dauert etwa 2 Stunden (Captain, 17.12.2026) und erfolgt in Etappe 4, sobald die Views auf Staging stehen.
