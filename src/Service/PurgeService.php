<?php

namespace DFK\Events\Service;

use DFK\Events\Database;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\SettingsRepository;

/**
 * Löscht die Anmeldungen vergangener Veranstaltungen nach fester Frist (ADR 0005, Schema 3.5).
 * Läuft täglich per WP-Cron. Die Veranstaltung selbst bleibt erhalten.
 */
class PurgeService {

	public const HOOK = 'dfk_events_purge';

	public function __construct(
		private EventRepository $events,
		private RegistrationRepository $registrations,
		private SettingsRepository $settings,
	) {}

	/** @return int Zahl der bereinigten Veranstaltungen */
	public function run(): int {
		$days   = (int) $this->settings->get( 'purge_days' );
		$days   = $days > 0 ? $days : 30;
		$before = ( new \DateTimeImmutable( Database::now() ) )->modify( "-$days days" )->format( 'Y-m-d H:i:s' );

		$count = 0;
		foreach ( $this->events->duePurge( $before ) as $eventId ) {
			Database::transaction(
				function () use ( $eventId ): void {
					$this->registrations->deleteForEvent( $eventId );
					$this->events->markPurged( $eventId );
				}
			);
			++$count;
		}
		if ( $count ) {
			error_log( "DFK Events: Anmeldungen von $count Veranstaltung(en) nach $days Tagen gelöscht." );
		}
		return $count;
	}
}
