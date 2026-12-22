# Shortcodes

Für Seiten im WordPress-Editor (Block „Shortcode“) und in Elementor (Widget „Shortcode“).
Die Detail- und Anmeldeseite einer Veranstaltung bleibt die Vorlage des Plugins unter `/dfk-event/<titel>/`.

## `[dfk_veranstaltungen]`

| Attribut | Werte | Vorgabe | Bedeutung |
|---|---|---|---|
| `ansicht` | `liste`, `slider` | `liste` | Karten untereinander mit Filter bzw. Kartenreihe zum Wischen |
| `anzahl` | Zahl | Liste: alle, Slider: 8 | höchstens so viele Veranstaltungen |
| `veranstalter` | MV-Nummer (`InterneID`) oder Name | alle | nur Veranstaltungen dieses Veranstalters; die Veranstalter-Auswahl im Filter entfällt |
| `art` | `alle`, `coffeedate`, `veranstaltung` | `alle` | nur Coffeedates bzw. nur Veranstaltungen ohne Coffeedates |
| `filter` | `ja`, `nein` | `ja` | nur Liste: Filter nach Zeitraum und Veranstalter anzeigen |
| `link` | Adresse | Übersicht `/dfk-event/` | nur Slider: Ziel des Buttons „Alle Veranstaltungen“ |

Beispiele:

- Startseite: `[dfk_veranstaltungen ansicht="slider" link="/veranstaltungen/"]`
- Listenseite: `[dfk_veranstaltungen]`
- Kasten „Coffeedate buchen“ auf der Startseite: `[dfk_veranstaltungen ansicht="slider" art="coffeedate" anzahl="1"]`, daneben die übrigen Veranstaltungen mit `art="veranstaltung"`
- Seite einer Regionalgruppe: `[dfk_veranstaltungen veranstalter="12" filter="nein"]`

Es erscheinen nur veröffentlichte, laufende und kommende Veranstaltungen, nach Beginn sortiert.
Der Slider richtet die Zahl der Spalten nach der Breite des Bereichs, in dem er steht (1 bis 4).
Ein unbekannter Veranstalter zeigt Redakteuren einen Hinweis, Besuchern nichts.
