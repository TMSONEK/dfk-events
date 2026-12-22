# ADR 0001 – Keine Bezahlung, reines RSVP-System

Datum: 17.11.2026 · Status: **Angenommen** (Captain)

## Kontext

DFK Events ersetzt The Events Calendar Pro und Event Tickets Plus. Event Tickets Plus kann kostenpflichtige Tickets verkaufen. Zu klären war, ob DFK Events das ebenfalls können muss.

## Entscheidung

Alle Veranstaltungen sind kostenfrei. DFK Events ist ein reines Anmeldesystem (RSVP). Zahlungen, Preise, Rechnungen und Zahlungsanbieter sind nicht Bestandteil des Plugins.

## Folgen

- Kein Zahlungsanbieter, keine Bestellungen, keine Rechnungen, kein WooCommerce.
- Eine Buchung ist sofort gültig. Es gibt keinen Zustand „wartet auf Zahlung“.
- Die Begriffe im Code lauten „Buchung“ bzw. „Anmeldung“ und „Teilnehmer“, nicht „Ticket“ oder „Bestellung“. Der spätere QR-Code für den Check-in ist dem Teilnehmer zugeordnet.
- Kommt später doch Bezahlung hinzu, wird das als eigenes Modul an den `BookingService` angebunden. Das Datenmodell sieht dafür bewusst nichts vor.

## Ergänzung (Captain, 21.12.2026)

Es gibt doch kostenpflichtige Veranstaltungen. Sie werden über die DFK-Kompetenz GmbH abgewickelt, nicht im Plugin. Die Entscheidung bleibt daher bestehen: keine Zahlungen, Preise oder Rechnungen.

- Der Haken „Kostenpflichtig“ (`is_paid`) zeigt auf der Veranstaltungsseite einen zentralen Hinweis (`paid_notice`).
- Kostenbeitrag und Stornofrist stehen in der Beschreibung.
- Kostenbeitrag als eigenes Feld (22.12.2026): Betrag in Euro je Person plus freiwillige Ergänzung (z. B. „Gäste 35 €“). Er erscheint auf der Detailseite, den Karten und in der Bestätigungsmail.
- **Vorgabe Herr Krekels (Geschäftsführung):** Veranstaltungen mit Kosten werden immer über die DFK-Kompetenz GmbH abgewickelt. Mit Kostenbeitrag setzt das Plugin `is_paid` daher selbst. Der Haken allein (ohne Betrag) bleibt für Ausnahmen möglich.
