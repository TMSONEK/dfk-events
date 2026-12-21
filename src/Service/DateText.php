<?php

namespace DFK\Events\Service;

use DFK\Events\Model\Event;

/**
 * Deutsche Datums- und Zeitangaben für Seiten und Mails.
 */
class DateText {

	public const MONTHS       = array( 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	public const MONTHS_SHORT = array( 1 => 'JAN.', 'FEB.', 'MÄRZ', 'APR.', 'MAI', 'JUNI', 'JULI', 'AUG.', 'SEPT.', 'OKT.', 'NOV.', 'DEZ.' );
	private const WEEKDAYS    = array( 1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag' );

	/** "18. November 2026" bzw. ohne Jahr "18. November" */
	public static function long( string $dateTime, bool $withYear = true ): string {
		$date = new \DateTimeImmutable( $dateTime );
		$text = $date->format( 'j' ) . '. ' . self::MONTHS[ (int) $date->format( 'n' ) ];
		if ( $withYear ) {
			$text .= ' ' . $date->format( 'Y' );
		}
		return $text;
	}

	/** "Mittwoch, 18. November 2026", bei mehrtägigen Veranstaltungen mit Enddatum */
	public static function withWeekday( Event $event ): string {
		$text = self::weekday( $event->startsAt ) . ', ' . self::long( $event->startsAt );
		if ( substr( $event->startsAt, 0, 10 ) !== substr( $event->endsAt, 0, 10 ) ) {
			$text .= ' bis ' . self::weekday( $event->endsAt ) . ', ' . self::long( $event->endsAt );
		}
		return $text;
	}

	/** Termin eines Coffeedates: "Dienstag, 12. Januar 2027, 10:00 – 10:15 Uhr" */
	public static function slot( string $startsAt, int $minutes ): string {
		return self::day( $startsAt ) . ', ' . self::slotTime( $startsAt, $minutes );
	}

	/** "10:00 – 10:15 Uhr" */
	public static function slotTime( string $startsAt, int $minutes ): string {
		return substr( $startsAt, 11, 5 ) . ' – ' . ( new \DateTimeImmutable( $startsAt ) )->modify( "+$minutes minutes" )->format( 'H:i' ) . ' Uhr';
	}

	/** "Dienstag, 12. Januar 2027" */
	public static function day( string $dateTime ): string {
		return self::weekday( $dateTime ) . ', ' . self::long( $dateTime );
	}

	/** "14:20 – 16:00 Uhr", "ganztägig" bzw. bei Coffeedates "15 Minuten je Termin" */
	public static function timeRange( Event $event ): string {
		if ( $event->isCoffeedate() ) {
			return $event->slotMinutes . ' Minuten je Termin';
		}
		if ( $event->allDay ) {
			return 'ganztägig';
		}
		return substr( $event->startsAt, 11, 5 ) . ' – ' . substr( $event->endsAt, 11, 5 ) . ' Uhr';
	}

	private static function weekday( string $dateTime ): string {
		return self::WEEKDAYS[ (int) ( new \DateTimeImmutable( $dateTime ) )->format( 'N' ) ];
	}
}
