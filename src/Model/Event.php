<?php

namespace DFK\Events\Model;

/**
 * Eine Veranstaltung (Tabelle dfk_events). Titel, Text und Bild liegen im WordPress-Beitrag.
 * Zeiten sind deutsche Ortszeit im Format "Y-m-d H:i:s".
 */
class Event {

	public function __construct(
		public readonly int $postId,
		public readonly string $startsAt,
		public readonly string $endsAt,
		public readonly bool $allDay = false,
		public readonly EventStatus $status = EventStatus::Scheduled,
		public readonly EventFormat $format = EventFormat::Onsite,
		public readonly ?int $venueId = null,
		public readonly bool $registrationEnabled = true,
		public readonly ?string $registrationClosesAt = null,
		public readonly ?int $capacity = null, // null = unbegrenzt
		public readonly int $maxPerBooking = 5,
		public readonly bool $allowMembers = true,
		public readonly bool $allowNonMembers = true,
		public readonly bool $allowMultipleBookings = false,
		public readonly bool $waitlistEnabled = true,
		public readonly bool $showSeats = true, // freie Plätze öffentlich anzeigen
		public readonly bool $showMediaNotice = true,
		public readonly bool $isPaid = false, // kostenpflichtig: nur Hinweis auf die DFK-Kompetenz GmbH, keine Abrechnung (ADR 0001)
		public readonly ?float $costAmount = null, // Kostenbeitrag in Euro je Person, null = keiner
		public readonly string $costNote = '', // freiwillige Ergänzung, z. B. „Gäste 35 €“
		public readonly bool $showCancellation = false, // Stornobedingungen anzeigen (zentraler Text)
		/** Zusatzfelder, je Feld: key, label, type, scope, required, options, hidden (siehe ExtraFields) */
		public readonly array $extraFields = array(),
		public readonly ?int $slotMinutes = null, // Dauer je Termin; null = kein Coffeedate
		/** @var string[] Terminbeginne eines Coffeedates, aufsteigend, "Y-m-d H:i:s" */
		public readonly array $slots = array(),
	) {}

	/** Coffeedate: einzelne Termine für je eine Person statt eines gemeinsamen Beginns (docs/coffeedates.md). */
	public function isCoffeedate(): bool {
		return null !== $this->slotMinutes;
	}

	/** Kostenbeitrag für die Anzeige, z. B. „5,00 € pro Person (Gäste 35 €)“; leer, wenn keiner. */
	public function costText(): string {
		if ( null === $this->costAmount ) {
			return '';
		}
		$text = number_format( $this->costAmount, 2, ',', '.' ) . ' € pro Person';
		if ( '' !== $this->costNote ) {
			$text .= ' (' . $this->costNote . ')';
		}
		return $text;
	}

	/** Zusatzfelder, die im Formular erscheinen (ohne ausgeblendete). */
	public function visibleFields( string $scope ): array {
		return array_values( array_filter( $this->extraFields, fn( array $field ) => ! $field['hidden'] && $scope === $field['scope'] ) );
	}
}
