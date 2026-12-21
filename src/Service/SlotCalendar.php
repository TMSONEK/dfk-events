<?php

namespace DFK\Events\Service;

/**
 * Bereitet die freien Termine eines Coffeedates für das Formular auf:
 * nach Tagen gruppiert und als Monatsraster für den Kalender.
 */
class SlotCalendar {

	/**
	 * @param string[] $slots   freie Termine, aufsteigend, "Y-m-d H:i:s"
	 * @param int      $minutes Dauer je Termin
	 * @return array{days: array, months: array}
	 *         days:   Datum => label, times (Wert => "10:00 – 10:15 Uhr")
	 *         months: label, blanks (leere Felder vor dem 1., Woche ab Montag), days (Tag => Datum, null ohne Termin)
	 */
	public static function build( array $slots, int $minutes ): array {
		$days = array();
		foreach ( $slots as $slot ) {
			$date                            = substr( $slot, 0, 10 );
			$days[ $date ]['label']          = DateText::day( $slot );
			$days[ $date ]['times'][ $slot ] = DateText::slotTime( $slot, $minutes );
		}
		if ( ! $days ) {
			return array( 'days' => array(), 'months' => array() );
		}

		$months = array();
		$month  = new \DateTimeImmutable( substr( $slots[0], 0, 7 ) . '-01' );
		$last   = substr( $slots[ count( $slots ) - 1 ], 0, 7 );
		while ( $month->format( 'Y-m' ) <= $last ) {
			$cells = array();
			for ( $day = 1; $day <= (int) $month->format( 't' ); $day++ ) {
				$date          = $month->format( 'Y-m-' ) . sprintf( '%02d', $day );
				$cells[ $day ] = isset( $days[ $date ] ) ? $date : null;
			}
			$months[] = array(
				'label'  => DateText::MONTHS[ (int) $month->format( 'n' ) ] . ' ' . $month->format( 'Y' ),
				'blanks' => (int) $month->format( 'N' ) - 1,
				'days'   => $cells,
			);
			$month = $month->modify( '+1 month' );
		}
		return array( 'days' => $days, 'months' => $months );
	}
}
