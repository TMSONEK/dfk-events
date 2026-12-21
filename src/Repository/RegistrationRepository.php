<?php

namespace DFK\Events\Repository;

use DFK\Events\Database;
use DFK\Events\Model\Registration;

class RegistrationRepository {

	/**
	 * Belegte Plätze je Veranstaltung: aktive Teilnehmer, die nicht auf der Warteliste stehen.
	 *
	 * @param int[] $eventIds
	 * @return array<int, int> Veranstaltung => belegte Plätze (fehlt = 0)
	 */
	public function bookedSeats( array $eventIds ): array {
		global $wpdb;
		if ( ! $eventIds ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $eventIds ), '%d' ) );
		$rows         = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT event_id, COUNT(*) AS booked FROM {$wpdb->prefix}dfk_registrations
				WHERE event_id IN ($placeholders) AND status = 'active' AND waitlist = 0
				GROUP BY event_id",
				$eventIds
			),
			ARRAY_A
		);

		$booked = array();
		foreach ( $rows as $row ) {
			$booked[ (int) $row['event_id'] ] = (int) $row['booked'];
		}
		return $booked;
	}

	/** @return string[] gebuchte Termine eines Coffeedates; Stornierte geben ihren Termin frei */
	public function bookedSlots( int $eventId ): array {
		global $wpdb;
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT slot_starts_at FROM {$wpdb->prefix}dfk_registrations
				WHERE event_id = %d AND status = 'active' AND slot_starts_at IS NOT NULL",
				$eventId
			)
		);
	}

	/** Hat diese E-Mail-Adresse als anmeldende Person schon eine nicht stornierte Buchung? */
	public function hasBooking( int $eventId, string $email ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->prefix}dfk_registrations
				WHERE event_id = %d AND email = %s AND is_booker = 1 AND status <> 'cancelled' LIMIT 1",
				$eventId,
				$email
			)
		);
	}

	/**
	 * Speichert eine neue Buchung: zuerst die anmeldende Person, deren ID wird zur Buchungs-ID.
	 * Muss innerhalb von Database::transaction() laufen.
	 *
	 * @param Registration[] $people die anmeldende Person zuerst
	 * @return int Buchungs-ID
	 */
	public function insertBooking( array $people ): int {
		global $wpdb;
		$table     = $wpdb->prefix . 'dfk_registrations';
		$now       = Database::now();
		$bookingId = 0;

		foreach ( $people as $person ) {
			$saved = $wpdb->insert(
				$table,
				array(
					'event_id'      => $person->eventId,
					'booking_id'    => $bookingId,
					'is_booker'     => (int) $person->isBooker,
					'user_id'       => $person->userId,
					'first_name'    => $person->firstName,
					'last_name'     => $person->lastName,
					'email'         => $person->email,
					'attendee_type' => $person->attendeeType,
					'status'        => $person->status,
					'waitlist'      => (int) $person->waitlist,
					'extra_values'  => $person->extraValues ? wp_json_encode( $person->extraValues, JSON_UNESCAPED_UNICODE ) : null,
					'slot_starts_at' => $person->slotStartsAt,
					'created_at'    => $now,
					'updated_at'    => $now,
				)
			);
			if ( ! $saved ) {
				throw new \RuntimeException( 'Anmeldung konnte nicht gespeichert werden.' );
			}
			if ( 0 === $bookingId ) {
				$bookingId = (int) $wpdb->insert_id;
				$wpdb->update( $table, array( 'booking_id' => $bookingId ), array( 'id' => $bookingId ) );
			}
		}
		return $bookingId;
	}

	/** @return Registration[] alle Personen einer Buchung, die anmeldende Person zuerst */
	public function forBooking( int $bookingId ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}dfk_registrations WHERE booking_id = %d ORDER BY is_booker DESC, id", $bookingId ),
			ARRAY_A
		);
		return array_map( array( $this, 'toRegistration' ), $rows );
	}

	/** @return Registration[] alle Personen einer Veranstaltung, nach Buchung geordnet, je Buchung die anmeldende Person zuerst */
	public function forEvent( int $eventId ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}dfk_registrations WHERE event_id = %d ORDER BY booking_id, is_booker DESC, id", $eventId ),
			ARRAY_A
		);
		return array_map( array( $this, 'toRegistration' ), $rows );
	}

	public function find( int $id ): ?Registration {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}dfk_registrations WHERE id = %d", $id ), ARRAY_A );
		return $row ? $this->toRegistration( $row ) : null;
	}

	/** Gibt es zu der Veranstaltung überhaupt Anmeldungen (auch stornierte)? */
	public function existFor( int $eventId ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->prefix}dfk_registrations WHERE event_id = %d LIMIT 1", $eventId ) );
	}

	/**
	 * Personen auf der Warteliste (nicht storniert) je Veranstaltung.
	 *
	 * @param int[] $eventIds
	 * @return array<int, int> Veranstaltung => Personen (fehlt = 0)
	 */
	public function waitlistCounts( array $eventIds ): array {
		global $wpdb;
		if ( ! $eventIds ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $eventIds ), '%d' ) );
		$rows         = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT event_id, COUNT(*) AS waiting FROM {$wpdb->prefix}dfk_registrations
				WHERE event_id IN ($placeholders) AND status = 'active' AND waitlist = 1
				GROUP BY event_id",
				$eventIds
			),
			ARRAY_A
		);
		return array_column( array_map( fn( $row ) => array( (int) $row['event_id'], (int) $row['waiting'] ), $rows ), 1, 0 );
	}

	/** Personen auf der Warteliste (nicht storniert). */
	public function waitlistCount( int $eventId ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}dfk_registrations WHERE event_id = %d AND status = 'active' AND waitlist = 1", $eventId )
		);
	}

	/** Storniert eine Person. Liefert false, wenn sie schon storniert war. */
	public function cancel( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}dfk_registrations SET status = 'cancelled', updated_at = %s WHERE id = %d AND status <> 'cancelled'",
				Database::now(),
				$id
			)
		);
	}

	/** Storniert alle Personen einer Buchung. Liefert die Zahl der geänderten Zeilen. */
	public function cancelBooking( int $bookingId ): int {
		global $wpdb;
		return (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}dfk_registrations SET status = 'cancelled', updated_at = %s WHERE booking_id = %d AND status <> 'cancelled'",
				Database::now(),
				$bookingId
			)
		);
	}

	/** Holt eine Buchung von der Warteliste. Muss innerhalb von Database::transaction() laufen. */
	public function promote( int $bookingId ): int {
		global $wpdb;
		return (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}dfk_registrations SET waitlist = 0, updated_at = %s WHERE booking_id = %d AND waitlist = 1",
				Database::now(),
				$bookingId
			)
		);
	}

	/** Löscht alle Anmeldungen einer Veranstaltung (Bereinigung nach Frist). */
	public function deleteForEvent( int $eventId ): void {
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'dfk_registrations', array( 'event_id' => $eventId ) );
	}

	private function toRegistration( array $row ): Registration {
		return new Registration(
			id: (int) $row['id'],
			eventId: (int) $row['event_id'],
			bookingId: (int) $row['booking_id'],
			isBooker: (bool) $row['is_booker'],
			userId: null === $row['user_id'] ? null : (int) $row['user_id'],
			firstName: $row['first_name'],
			lastName: $row['last_name'],
			email: $row['email'],
			attendeeType: $row['attendee_type'],
			status: $row['status'],
			waitlist: (bool) $row['waitlist'],
			extraValues: json_decode( (string) $row['extra_values'], true ) ?: array(),
			createdAt: $row['created_at'],
			slotStartsAt: $row['slot_starts_at'],
		);
	}
}
