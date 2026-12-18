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
		return array_map(
			fn( array $row ) => new Registration(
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
			),
			$rows
		);
	}
}
