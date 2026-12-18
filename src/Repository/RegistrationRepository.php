<?php

namespace DFK\Events\Repository;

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
}
