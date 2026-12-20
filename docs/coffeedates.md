# DFK Events – Coffeedates (Sonderformat, nach V1)

Stand: 20.12.2026 · Status: Anforderungen gesammelt, noch nicht konzipiert und nicht freigegeben.

## Anforderungen (Captain, 20.12.2026)

- Ein Coffeedate ist ein **Sonderformat einer Veranstaltung**, kein eigenes System.
- Es hat mehrere **Termine** (z. B. 10), jeder mit einem **Zeitfenster** (z. B. 30 Minuten). Die Termine legen die DFK-Anwälte fest.
- Ein Termin ist für **genau eine Person**.
- Die interessierte Person **wählt einen Termin** über einen kleinen Kalender bzw. eine Terminauswahl.
- Coffeedates finden **online** statt.
- Gedacht vor allem für **Nichtmitglieder**, Mitglieder dürfen auch buchen.
- Je Person und Coffeedate **nur ein Termin** (Prüfung über die E-Mail-Adresse wie bei Veranstaltungen).
- **Keine automatischen Mails an die buchende Person.** Der gebuchte Anwalt schreibt persönlich (heute von Hand).

## Erster Gedanke zur Umsetzung (nicht entschieden)

- Neue Veranstaltungsart oder Schalter „Coffeedate“ an der Veranstaltung.
- Termine je Veranstaltung: Beginn, Ende, Anwalt. Ablage ähnlich wie die Zusatzfelder, ohne eigene Tabelle.
- Die Anmeldung ist eine normale Zeile in `dfk_registrations` mit Verweis auf den Termin. Damit funktionieren Anmeldeliste, Stornierung durch den Mitgliederservice, MV-Views und Löschung nach 30 Tagen weiter.
- Ein gebuchter Termin verschwindet aus der Auswahl. Es gibt keine Warteliste und keine Begleitpersonen.
- Die Prüfung auf doppelte Buchung läuft in derselben gesperrten Transaktion wie heute, sodass kein Termin doppelt vergeben wird.

- Terminauswahl als **Kalender** (Wunsch Captain): eigener kleiner Monatskalender, serverseitig gerendert, mit Vanilla-JS, ohne Bibliothek. Tage mit freien Terminen sind hervorgehoben, ein Klick zeigt die Zeitfenster. Ohne JavaScript und auf schmalen Bildschirmen erscheint eine Liste nach Tagen. Verworfen: flatpickr (neue Abhängigkeit, Uhrzeiten trotzdem selbst bauen), FullCalendar (überdimensioniert).

Für die Umsetzung ist eine Schemaänderung nötig. Sie muss vorher freigegeben werden.

## Noch offen (klärt der Captain)

1. Erfährt der Anwalt automatisch von der Buchung, etwa per Mail mit Name, E-Mail und Termin? Oder schaut der Mitgliederservice in die Anmeldeliste und gibt es weiter?
2. Sehen Besucher den Namen des Anwalts beim Termin, oder nur Datum und Uhrzeit?
3. Welche Angaben braucht das Formular außer Name, E-Mail und Mitglied/Nichtmitglied, zum Beispiel ein Thema oder eine Frage? Das ginge über die vorhandenen Zusatzfelder.
4. Woher kommt der Online-Link? Es wird Zoom oder Teams sein. Schickt ihn der Anwalt persönlich, oder steht er am Termin?
