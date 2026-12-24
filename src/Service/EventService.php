<?php

namespace DFK\Events\Service;

use DFK\Events\Model\Event;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\EventStatus;
use DFK\Events\Model\RegistrationState;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\VenueRepository;

/**
 * Regeln für das Anlegen und Ändern von Veranstaltungen.
 */
class EventService {

	private const MAX_SLOTS        = 200;
	private const MAX_SLOT_MINUTES = 480;

	/** Felder, die ein neues Coffeedate mitbekommt (wie im bisherigen Calendly-Formular); im Backend änderbar */
	private const COFFEEDATE_FIELDS = array(
		array( 'label' => 'Aus welcher Stadt/Region kommen Sie?', 'type' => 'text', 'scope' => 'attendee' ),
		array( 'label' => 'Was interessiert Sie besonders?', 'type' => 'textarea', 'scope' => 'attendee' ),
	);

	public function __construct(
		private EventRepository $events,
		private VenueRepository $venues,
		private RegistrationRepository $registrations,
	) {}

	/**
	 * Prüft die Eingaben. Liefert die Fehlermeldungen, leer = alles in Ordnung.
	 *
	 * @param array $input Textfelder als string, Häkchen als bool (Schlüssel wie in der Metabox)
	 * @return string[]
	 */
	public function validate( int $postId, array $input ): array {
		$errors = array();

		if ( ! empty( $input['coffeedate'] ) ) {
			$errors = $this->checkSlots( $postId, $input );
			if ( $errors ) {
				return array_merge( $errors, $this->extraFields( $postId, $input )['errors'] );
			}
			$input = $this->applySlots( $input );
		}

		$format = EventFormat::tryFrom( $input['format'] );

		if ( ! $format ) {
			$errors[] = 'Bitte eine Veranstaltungsart wählen.';
		}
		if ( ! EventStatus::tryFrom( $input['status'] ) ) {
			$errors[] = 'Bitte einen Status wählen.';
		}

		$start = $this->toDateTime( $input['starts_at'] );
		$end   = $this->toDateTime( $input['ends_at'] );
		if ( ! $start || ! $end ) {
			$errors[] = 'Bitte Beginn und Ende angeben.';
		} elseif ( $input['all_day'] && substr( $end, 0, 10 ) < substr( $start, 0, 10 ) ) {
			$errors[] = 'Das Ende darf nicht vor dem Beginn liegen.';
		} elseif ( ! $input['all_day'] && $end <= $start ) {
			$errors[] = 'Das Ende muss nach dem Beginn liegen.';
		}

		if ( '' !== $input['registration_closes_at'] ) {
			$closes = $this->toClosingTime( $input['registration_closes_at'] );
			if ( ! $closes ) {
				$errors[] = 'Der Anmeldeschluss ist kein gültiges Datum.';
			} elseif ( $end && substr( $closes, 0, 10 ) > substr( $end, 0, 10 ) ) {
				$errors[] = 'Der Anmeldeschluss darf nicht nach der Veranstaltung liegen.';
			}
		}

		if ( EventFormat::Online === $format ) {
			if ( ! $this->dfkUnitId() ) {
				$errors[] = 'Online-Veranstaltungen gehören dem DFK, es gibt aber keinen aktiven Veranstalter vom Typ „DFK“.';
			}
		} else {
			// Inaktive Orte und Veranstalter bleiben gültig, wenn sie schon zugeordnet sind.
			$venue   = $this->venues->find( (int) $input['venue_id'] );
			$current = $this->events->find( $postId );
			if ( ! $venue || ( ! $venue->isActive && $current?->venueId !== $venue->id ) ) {
				$errors[] = 'Bitte einen Veranstaltungsort wählen.';
			}

			$unit = $this->events->units()[ (int) $input['unit_id'] ] ?? null;
			if ( ! $unit || ( ! $unit['active'] && $this->events->unitIdOf( $postId ) !== $unit['id'] ) ) {
				$errors[] = 'Bitte einen Veranstalter wählen.';
			}
		}

		if ( '' !== $input['capacity'] && ! $this->isPositiveNumber( $input['capacity'] ) ) {
			$errors[] = 'Die maximale Teilnehmerzahl muss eine ganze Zahl ab 1 sein (leer = unbegrenzt).';
		}
		if ( ! $this->isPositiveNumber( $input['max_per_booking'] ) ) {
			$errors[] = 'Die Personenzahl je Buchung muss eine ganze Zahl ab 1 sein.';
		}
		if ( $input['registration_enabled'] && ! $input['allow_members'] && ! $input['allow_non_members'] ) {
			$errors[] = 'Bitte mindestens eine Teilnehmerart zulassen.';
		}

		$amount = $input['cost_amount'] ?? '';
		if ( '' !== $amount && null === $this->toAmount( $amount ) ) {
			$errors[] = 'Der Kostenbeitrag muss ein Betrag in Euro sein, z. B. 5 oder 12,50.';
		}
		if ( '' === $amount && '' !== ( $input['cost_note'] ?? '' ) ) {
			$errors[] = 'Die Ergänzung zum Kostenbeitrag gibt es nur zusammen mit einem Betrag. Kosten ohne festen Betrag bitte in die Beschreibung schreiben.';
		}

		return array_merge( $errors, $this->extraFields( $postId, $input )['errors'] );
	}

	/** Speichert zuvor mit validate() geprüfte Eingaben. Liefert false bei einem Datenbankfehler. */
	public function save( int $postId, array $input ): bool {
		$isCoffeedate = ! empty( $input['coffeedate'] );
		if ( $isCoffeedate ) {
			$input = $this->applySlots( $input );
		}

		$format = EventFormat::from( $input['format'] );
		$start  = $this->toDateTime( $input['starts_at'] );
		$end    = $this->toDateTime( $input['ends_at'] );
		if ( $input['all_day'] ) {
			$start = substr( $start, 0, 10 ) . ' 00:00:00';
			$end   = substr( $end, 0, 10 ) . ' 23:59:59';
		}

		// Reine Online-Veranstaltungen haben keinen Ort und gehören immer dem DFK.
		$venueId = (int) $input['venue_id'];
		$unitId  = (int) $input['unit_id'];
		if ( EventFormat::Online === $format ) {
			$venueId = null;
			$unitId  = $this->dfkUnitId();
		}

		$capacity = null;
		if ( '' !== $input['capacity'] ) {
			$capacity = (int) $input['capacity'];
		}

		$costAmount = $this->toAmount( $input['cost_amount'] ?? '' );
		$isPaid     = $input['is_paid'] || null !== $costAmount;
		// Wird die Veranstaltung kostenpflichtig, kommen die Stornobedingungen automatisch dazu; abwählen geht danach (Issue #2).
		$wasPaid          = (bool) $this->events->find( $postId )?->isPaid;
		$showCancellation = $input['show_cancellation'] || ( $isPaid && ! $wasPaid );

		$saved = $this->events->save(
			new Event(
				postId: $postId,
				startsAt: $start,
				endsAt: $end,
				allDay: $input['all_day'],
				status: EventStatus::from( $input['status'] ),
				format: $format,
				venueId: $venueId,
				registrationEnabled: $input['registration_enabled'],
				registrationClosesAt: $this->toClosingTime( $input['registration_closes_at'] ),
				capacity: $capacity,
				maxPerBooking: (int) $input['max_per_booking'],
				allowMembers: $input['allow_members'],
				allowNonMembers: $input['allow_non_members'],
				allowMultipleBookings: $input['allow_multiple_bookings'],
				waitlistEnabled: $input['waitlist_enabled'],
				showSeats: $input['show_seats'],
				showMediaNotice: $input['show_media_notice'],
				// Wer Kosten verlangt, wickelt über die DFK-Kompetenz GmbH ab (Vorgabe Herr Krekels, 22.12.2026).
				isPaid: $isPaid,
				costAmount: $costAmount,
				costNote: null === $costAmount ? '' : $input['cost_note'],
				showCancellation: $showCancellation,
				extraFields: $this->extraFields( $postId, $input )['fields'],
				slotMinutes: $isCoffeedate ? (int) $input['slot_minutes'] : null,
				slots: $isCoffeedate ? $this->slots( $input ) : array(),
			)
		);
		if ( $saved ) {
			$this->events->setUnit( $postId, $unitId );
		}
		return $saved;
	}

	/**
	 * Kommende Veranstaltungen für die Übersicht, gefiltert nach Monat ("2027-01", leer = alle)
	 * und Veranstalter (0 = alle), auf Wunsch nur Coffeedates (true) oder nur Veranstaltungen ohne Coffeedates (false). Dazu die Monate und Veranstalter, nach denen sich filtern lässt.
	 *
	 * @return array{events: array<int, array{event: Event, unitId: int}>, months: string[], unitIds: int[]}
	 */
	public function overview( string $month, int $unitId, ?bool $coffeedates = null ): array {
		$events  = array();
		$months  = array();
		$unitIds = array();

		foreach ( $this->events->upcoming() as $event ) {
			if ( null !== $coffeedates && $event->isCoffeedate() !== $coffeedates ) {
				continue; // Shortcode mit art="coffeedate" bzw. art="veranstaltung"
			}
			$eventMonth = substr( $event->startsAt, 0, 7 );
			$eventUnit  = $this->events->unitIdOf( $event->postId );

			$months[ $eventMonth ] = true;
			$unitIds[ $eventUnit ] = true;
			if ( ( '' === $month || $month === $eventMonth ) && ( 0 === $unitId || $unitId === $eventUnit ) ) {
				$events[] = array(
					'event'  => $event,
					'unitId' => $eventUnit,
				);
			}
		}

		return array(
			'events'  => $events,
			'months'  => array_keys( $months ),
			'unitIds' => array_keys( $unitIds ),
		);
	}

	/**
	 * Ob man sich gerade anmelden kann. Ohne eigenen Anmeldeschluss endet die Anmeldung mit dem Beginn.
	 *
	 * @param int    $booked belegte Plätze
	 * @param string $now    aktuelle Zeit "Y-m-d H:i:s"
	 */
	public function registrationState( Event $event, int $booked, string $now ): RegistrationState {
		if ( EventStatus::Cancelled === $event->status ) {
			return RegistrationState::Cancelled;
		}
		if ( ! $event->registrationEnabled ) {
			return RegistrationState::None;
		}
		// Spätestens mit dem Beginn (beim Coffeedate: mit dem letzten Termin) ist Schluss, auch wenn der Anmeldeschluss auf demselben Tag liegt.
		$closesAt = $event->isCoffeedate() ? $event->slots[ count( $event->slots ) - 1 ] : $event->startsAt;
		if ( $event->registrationClosesAt && $event->registrationClosesAt < $closesAt ) {
			$closesAt = $event->registrationClosesAt;
		}
		if ( $now >= $closesAt ) {
			return RegistrationState::Closed;
		}
		if ( $event->isCoffeedate() ) {
			return $this->freeSlots( $event, $now ) ? RegistrationState::Open : RegistrationState::Full;
		}
		if ( null === $event->capacity || $booked < $event->capacity ) {
			return RegistrationState::Open;
		}
		if ( $event->waitlistEnabled ) {
			return RegistrationState::Waitlist;
		}
		return RegistrationState::Full;
	}

	/** Freie Plätze bzw. Termine, null = unbegrenzt. */
	public function seatsLeft( Event $event, int $booked, string $now ): ?int {
		if ( $event->isCoffeedate() ) {
			return count( $this->freeSlots( $event, $now ) );
		}
		return null === $event->capacity ? null : max( 0, $event->capacity - $booked );
	}

	/** @return string[] Termine eines Coffeedates, die noch nicht begonnen haben und nicht gebucht sind */
	public function freeSlots( Event $event, string $now ): array {
		if ( ! $event->isCoffeedate() ) {
			return array();
		}
		$future = array_filter( $event->slots, fn( string $slot ) => $slot > $now );
		return array_values( array_diff( $future, $this->registrations->bookedSlots( $event->postId ) ) );
	}

	/** @return string[] Terminbeginne aus der Metabox, aufsteigend; leere und ungültige Zeilen fallen weg */
	private function slots( array $input ): array {
		$slots = array_values( array_filter( array_map( array( $this, 'toDateTime' ), $input['slots'] ?? array() ) ) );
		sort( $slots );
		return $slots;
	}

	/** @return string[] Fehler in Dauer und Terminliste */
	private function checkSlots( int $postId, array $input ): array {
		if ( ! $this->isPositiveNumber( $input['slot_minutes'] ) || (int) $input['slot_minutes'] > self::MAX_SLOT_MINUTES ) {
			return array( 'Die Dauer je Termin muss zwischen 1 und ' . self::MAX_SLOT_MINUTES . ' Minuten liegen.' );
		}
		$minutes = (int) $input['slot_minutes'];
		$entered = array_filter( $input['slots'] ?? array(), 'strlen' );
		$slots   = $this->slots( $input );
		if ( count( $entered ) !== count( $slots ) ) {
			return array( 'Mindestens ein Termin ist kein gültiger Zeitpunkt.' );
		}
		if ( ! $slots ) {
			return array( 'Bitte mindestens einen Termin angeben.' );
		}
		if ( count( $slots ) > self::MAX_SLOTS ) {
			return array( 'Höchstens ' . self::MAX_SLOTS . ' Termine je Coffeedate.' );
		}

		$errors = array();
		foreach ( $slots as $index => $slot ) {
			$previous = $slots[ $index - 1 ] ?? null;
			if ( $previous && $slot < $this->slotEnd( $previous, $minutes ) ) {
				$errors[] = 'Diese Termine überschneiden sich: ' . DateText::slot( $previous, $minutes ) . ' und ' . DateText::slot( $slot, $minutes ) . '.';
			}
		}
		foreach ( array_diff( $this->registrations->bookedSlots( $postId ), $slots ) as $missing ) {
			$errors[] = 'Der Termin ' . DateText::slot( $missing, $minutes ) . ' ist gebucht. Bitte zuerst die Anmeldung stornieren.';
		}
		return $errors;
	}

	/** Ein Coffeedate ist online und für je eine Person; Beginn, Ende und Teilnehmerzahl folgen aus den Terminen. */
	private function applySlots( array $input ): array {
		$slots   = $this->slots( $input );
		$toField = fn( string $dateTime ) => str_replace( ' ', 'T', substr( $dateTime, 0, 16 ) );
		return array_merge(
			$input,
			array(
				'starts_at'               => $toField( $slots[0] ),
				'ends_at'                 => $toField( $this->slotEnd( end( $slots ), (int) $input['slot_minutes'] ) ),
				'all_day'                 => false,
				'format'                  => EventFormat::Online->value,
				'capacity'                => (string) count( $slots ),
				'max_per_booking'         => '1',
				'allow_multiple_bookings' => false,
				'waitlist_enabled'        => false,
				'show_media_notice'       => false,
				'is_paid'                 => false,
				'cost_amount'             => '',
				'cost_note'               => '',
				'show_cancellation'       => false,
			)
		);
	}

	private function slotEnd( string $slot, int $minutes ): string {
		return ( new \DateTimeImmutable( $slot ) )->modify( "+$minutes minutes" )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Zusatzfelder aus der Metabox, ergänzt um die Felder einer anderen Veranstaltung, falls gewählt.
	 * Sobald es Anmeldungen gibt, sind Schlüssel und Typ fest (ExtraFields::fromRows).
	 *
	 * @return array{fields: array, errors: string[]}
	 */
	private function extraFields( int $postId, array $input ): array {
		$event  = $this->events->find( $postId );
		$stored = $event?->extraFields ?? array();
		$result = ExtraFields::fromRows( $input['extra_fields'] ?? array(), $stored, $this->registrations->existFor( $postId ) );

		if ( ! empty( $input['coffeedate'] ) && ! $event?->isCoffeedate() && ! $result['fields'] && ! $result['errors'] ) {
			$result = ExtraFields::fromRows( self::COFFEEDATE_FIELDS, array(), false );
		}

		$source = $this->events->find( (int) ( $input['copy_fields_from'] ?? 0 ) );
		if ( $source && $source->postId !== $postId ) {
			$result['fields'] = ExtraFields::append( $result['fields'], $source->extraFields );
		}
		return $result;
	}

	private function dfkUnitId(): int {
		foreach ( $this->events->units() as $unit ) {
			if ( 'dfk' === $unit['type'] && $unit['active'] ) {
				return $unit['id'];
			}
		}
		return 0;
	}

	/** "2027-01-18T14:20" -> "2027-01-18 14:20:00", null bei leerer oder ungültiger Eingabe. */
	private function toDateTime( string $value ): ?string {
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, new \DateTimeZone( 'UTC' ) );
		if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $value ) {
			return null; // fängt auch Daten wie den 31.02. ab
		}
		return $date->format( 'Y-m-d H:i:s' );
	}

	/** Betrag in Euro mit Komma oder Punkt; null bei leer, 0 oder ungültig. */
	private function toAmount( string $value ): ?float {
		$value = str_replace( ',', '.', trim( str_replace( array( '€', ' ' ), '', $value ) ) );
		if ( ! preg_match( '/^\d{1,6}(\.\d{1,2})?$/', $value ) || (float) $value <= 0 ) {
			return null;
		}
		return round( (float) $value, 2 );
	}

	/** Anmeldeschluss: ein Datum, gilt bis zum Ende des Tages (Captain, 22.12.2026). */
	private function toClosingTime( string $value ): ?string {
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value, new \DateTimeZone( 'UTC' ) );
		if ( '' === $value ) {
			return null;
		}
		if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
			return null;
		}
		return $value . ' 23:59:59';
	}

	private function isPositiveNumber( string $value ): bool {
		return ctype_digit( $value ) && (int) $value >= 1 && (int) $value <= 65535;
	}
}
