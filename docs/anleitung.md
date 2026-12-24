# DFK Events – Kurzanleitung für die Pflege

Für alle, die im WordPress-Backend Veranstaltungen und Coffeedates anlegen und Anmeldungen betreuen. Alles Nötige steht im Menü **DFK Events**.

## Veranstaltung anlegen

Menü **DFK Events › Neue Veranstaltung**.

1. **Titel** und **Beschreibung** wie bei einem normalen Beitrag.
2. **Textauszug** (optional): kurzer Text für die Karten in der Übersicht. Leer = der Anfang der Beschreibung.
3. **Beitragsbild** setzen (siehe [Bilder](#bilder)).
4. Im Kasten **Veranstaltungsdaten**:
   - **Beginn, Ende**, bei Bedarf „Ganztägig“.
   - **Veranstaltungsart**: Präsenz, Online oder Hybrid. Reine Online-Veranstaltungen haben keinen Ort und gehören immer dem DFK.
   - **Ort** und **Veranstalter** auswählen. Fehlt einer, legst du ihn mit „+ Neuer Ort“ bzw. „+ Neuer Veranstalter“ direkt hier an. Deine bisherigen Eingaben bleiben dabei erhalten. Für einen neuen Veranstalter brauchst du die MV-Nummer (InterneID aus T_Veranstalter).
   - **Anmeldeschluss**: nur ein Datum, gilt bis 23:59 Uhr. Spätestens mit dem Beginn ist die Anmeldung geschlossen. Leer = Anmeldung bis zum Beginn.
   - **Maximale Teilnehmerzahl** (leer = unbegrenzt) und **Personen je Buchung**.
   - **Warteliste, wenn ausgebucht**: Ist sie aus, nimmt die Veranstaltung bei „ausgebucht“ keine Anmeldungen mehr an.
   - **Kostenbeitrag**: Betrag in Euro pro Person, z. B. `5` oder `12,50`. Darunter optional eine Ergänzung, z. B. „Gäste 35 €“. Mit Kostenbeitrag läuft die Veranstaltung immer über die DFK-Kompetenz GmbH: Der Haken wird beim Speichern automatisch gesetzt, und auf der Seite erscheint der passende Hinweis. Dann wird auch **Stornobedingungen anzeigen** angehakt (zentraler Standardtext). Passt er nicht, Haken entfernen und eigene Bedingungen in die Beschreibung schreiben.
   - **Hinweis zu Foto- und Filmaufnahmen**: ist standardmäßig an.
   - **Zusatzfelder** (optional): weitere Fragen im Anmeldeformular, z. B. Essenswunsch. Bitte keine sensiblen Daten wie Ausweisnummern abfragen.
5. **Veröffentlichen.** Fehlt etwas, zeigt WordPress oben eine Meldung, und die Veranstaltung bleibt Entwurf.

Die Seite erscheint danach unter `/dfk-event/<titel>/`.

## Coffeedate anlegen

Menü **DFK Events › Neues Coffeedate**. Die Maske enthält nur, was ein Coffeedate braucht:

- **Dauer je Termin** in Minuten.
- **Termine**: Datum und Uhrzeit jedes Termins. „+ Weiterer Termin“ schlägt den nächsten Termin direkt im Anschluss vor. Ein geleertes Feld entfernt den Termin, gebuchte Termine erst nach der Stornierung.
- Je Termin bucht genau eine Person. Termine dürfen sich nicht überschneiden.
- Jede Buchung geht per Mail an **essen@dfk.eu**. Die buchende Person bekommt **keine** automatische Mail, sondern wird persönlich mit dem Link zum Gespräch eingeladen.

Ob etwas ein Coffeedate oder eine Veranstaltung ist, steht beim Anlegen fest und lässt sich danach nicht mehr ändern.

## Bilder

Das **Beitragsbild** erscheint auf drei Arten:

| Wo | Darstellung |
|---|---|
| Karte in der Übersicht und im Slider | breiter Ausschnitt, ca. 16:9, Ränder werden abgeschnitten |
| Detailseite, rechte Spalte | ganzes Bild |
| Handy | über dem Text, volle Breite |

**Empfehlung:**

- Querformat **16:9**, **1200 × 675 Pixel**.
- **JPG**, möglichst **unter 300 KB**.
- Das Wichtige (Gesichter, Logo, Schrift) in die **Mitte**, weil die Karten oben, unten und seitlich etwas abschneiden.
- Möglichst wenig Schrift im Bild. Oben links liegt auf den Karten das rote Datum.
- Bildrechte und Quelle wie bisher in der Beschreibung angeben.

WordPress erzeugt die kleineren Größen selbst. Größere Bilder schaden nicht, laden aber langsamer.

## Anmeldungen betreuen

**DFK Events › Übersicht** zeigt alle Veranstaltungen mit Anmeldezahlen. Ein Klick öffnet die **Anmeldeliste** einer Veranstaltung. Dorthin kommst du auch über „Anmeldeliste öffnen“ in der Maske.

- Personen einer Buchung stehen zusammen. Die anmeldende Person steht oben.
- **Stornieren**: storniert eine einzelne Person. **Ganze Buchung stornieren**: storniert alle Personen der Buchung.
- **Nachrücken**: holt eine Person von der Warteliste. Das geht auch über die Teilnehmerzahl hinaus, es erscheint dann nur eine Warnung. So lassen sich zurückgehaltene Plätze vergeben.
- **Mails**: Bei Stornierung und Nachrücken bekommt die anmeldende Person eine Mail, solange der Haken oben in der Liste gesetzt ist. Bei Coffeedates gehen nie Mails an die buchende Person.
- Bucht jemand mit einer E-Mail-Adresse zum zweiten Mal, lehnt die Website das ab und verweist auf das Einladungsmanagement. Soll das erlaubt sein, in der Maske „Mehrere Buchungen mit derselben E-Mail-Adresse erlauben“ anhaken.
- Selbst stornieren kann sich niemand auf der Website. Das läuft immer über euch.
- 30 Tage nach der Veranstaltung löscht das Plugin die Anmeldedaten automatisch.

## Veranstaltungen auf Seiten einbinden

Mit dem Shortcode `[dfk_veranstaltungen]` in Elementor (Widget „Shortcode“) oder im WordPress-Editor. Die häufigsten Fälle:

| Zweck | Shortcode |
|---|---|
| Slider auf der Startseite | `[dfk_veranstaltungen ansicht="slider" art="veranstaltung"]` |
| Kasten „Coffeedate buchen“ | `[dfk_veranstaltungen ansicht="slider" art="coffeedate" anzahl="1"]` |
| Liste mit Filter | `[dfk_veranstaltungen]` |
| Seite einer Regionalgruppe | `[dfk_veranstaltungen veranstalter="12" filter="nein"]` |

Alle Einstellungen: [shortcodes.md](shortcodes.md).

## Texte ändern

Mailtexte, Absender, der Fotohinweis, der Hinweis zur DFK-Kompetenz GmbH, die Stornobedingungen und die Datenschutzeinwilligung stehen zentral in der Tabelle `dfk_settings`. Sie gelten für alle Veranstaltungen und werden nicht in der Maske gepflegt. Die Mailtexte und ihre Platzhalter stehen in [mailtexte.md](mailtexte.md).
