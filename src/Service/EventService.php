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
			$closes = $this->toDateTime( $input['registration_closes_at'] );
			if ( ! $closes ) {
				$errors[] = 'Der Anmeldeschluss ist kein gültiger Zeitpunkt.';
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

		return array_merge( $errors, $this->extraFields( $postId, $input )['errors'] );
	}

	/** Speichert zuvor mit validate() geprüfte Eingaben. Liefert false bei einem Datenbankfehler. */
	public function save( int $postId, array $input ): bool {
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
				registrationClosesAt: $this->toDateTime( $input['registration_closes_at'] ),
				capacity: $capacity,
				maxPerBooking: (int) $input['max_per_booking'],
				allowMembers: $input['allow_members'],
				allowNonMembers: $input['allow_non_members'],
				allowMultipleBookings: $input['allow_multiple_bookings'],
				waitlistEnabled: $input['waitlist_enabled'],
				showSeats: $input['show_seats'],
				showMediaNotice: $input['show_media_notice'],
				extraFields: $this->extraFields( $postId, $input )['fields'],
			)
		);
		if ( $saved ) {
			$this->events->setUnit( $postId, $unitId );
		}
		return $saved;
	}

	/**
	 * Kommende Veranstaltungen für die Übersicht, gefiltert nach Monat ("2027-01", leer = alle)
	 * und Veranstalter (0 = alle). Dazu die Monate und Veranstalter, nach denen sich filtern lässt.
	 *
	 * @return array{events: array<int, array{event: Event, unitId: int}>, months: string[], unitIds: int[]}
	 */
	public function overview( string $month, int $unitId ): array {
		$events  = array();
		$months  = array();
		$unitIds = array();

		foreach ( $this->events->upcoming() as $event ) {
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
		if ( $now >= ( $event->registrationClosesAt ?? $event->startsAt ) ) {
			return RegistrationState::Closed;
		}
		if ( null === $event->capacity || $booked < $event->capacity ) {
			return RegistrationState::Open;
		}
		if ( $event->waitlistEnabled ) {
			return RegistrationState::Waitlist;
		}
		return RegistrationState::Full;
	}

	/**
	 * Zusatzfelder aus der Metabox, ergänzt um die Felder einer anderen Veranstaltung, falls gewählt.
	 * Sobald es Anmeldungen gibt, sind Schlüssel und Typ fest (ExtraFields::fromRows).
	 *
	 * @return array{fields: array, errors: string[]}
	 */
	private function extraFields( int $postId, array $input ): array {
		$stored = $this->events->find( $postId )?->extraFields ?? array();
		$result = ExtraFields::fromRows( $input['extra_fields'] ?? array(), $stored, $this->registrations->existFor( $postId ) );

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

	private function isPositiveNumber( string $value ): bool {
		return ctype_digit( $value ) && (int) $value >= 1 && (int) $value <= 65535;
	}
}
