<?php

namespace DFK\Events\Service;

use DFK\Events\Database;
use DFK\Events\Model\Registration;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;

/**
 * Bearbeitung durch den Mitgliederservice: stornieren und von der Warteliste nachrücken lassen.
 * Es gibt kein automatisches Nachrücken (ADR 0008).
 */
class RegistrationService {

	public function __construct(
		private EventRepository $events,
		private RegistrationRepository $registrations,
		private MailService $mail,
	) {}

	/**
	 * Storniert eine Person.
	 *
	 * @return array{ok: bool, message: string}
	 */
	public function cancel( int $registrationId, bool $notify ): array {
		$person = $this->registrations->find( $registrationId );
		if ( ! $person ) {
			return $this->result( false, 'Die Anmeldung wurde nicht gefunden.' );
		}
		if ( ! $this->registrations->cancel( $registrationId ) ) {
			return $this->result( false, 'Die Person war bereits storniert.' );
		}
		$name = $person->firstName . ' ' . $person->lastName;
		return $this->result( true, "$name ist storniert." . $this->notify( $person->bookingId, 'mail_cancelled', $notify ) );
	}

	/**
	 * Storniert alle Personen einer Buchung.
	 *
	 * @return array{ok: bool, message: string}
	 */
	public function cancelBooking( int $bookingId, bool $notify ): array {
		if ( ! $this->registrations->cancelBooking( $bookingId ) ) {
			return $this->result( false, 'Die Buchung war bereits storniert oder wurde nicht gefunden.' );
		}
		return $this->result( true, "Buchung $bookingId ist storniert." . $this->notify( $bookingId, 'mail_cancelled', $notify ) );
	}

	/**
	 * Holt eine Buchung von der Warteliste, wenn die freien Plätze für alle ihre Personen reichen.
	 * Die Veranstaltung ist dabei gesperrt, damit keine gleichzeitige Buchung die Plätze belegt.
	 *
	 * @return array{ok: bool, message: string}
	 */
	public function promote( int $bookingId, bool $notify ): array {
		$people = $this->registrations->forBooking( $bookingId );
		if ( ! $people ) {
			return $this->result( false, 'Die Buchung wurde nicht gefunden.' );
		}
		$eventId = $people[0]->eventId;

		try {
			$result = Database::transaction(
				function () use ( $eventId, $bookingId ) {
					$event   = $this->events->findForUpdate( $eventId );
					$waiting = count(
						array_filter(
							$this->registrations->forBooking( $bookingId ),
							fn( Registration $person ) => $person->waitlist && Registration::STATUS_ACTIVE === $person->status
						)
					);
					if ( ! $event || 0 === $waiting ) {
						return $this->result( false, 'Diese Buchung steht nicht (mehr) auf der Warteliste.' );
					}

					$booked = $this->registrations->bookedSeats( array( $eventId ) )[ $eventId ] ?? 0;
					if ( null !== $event->capacity && $booked + $waiting > $event->capacity ) {
						$free = max( 0, $event->capacity - $booked );
						return $this->result( false, "Nicht genug freie Plätze: frei $free, benötigt $waiting. Bitte zuerst einzelne Personen stornieren oder die maximale Teilnehmerzahl erhöhen." );
					}

					$this->registrations->promote( $bookingId );
					return $this->result( true, "Buchung $bookingId ist von der Warteliste nachgerückt." );
				}
			);
		} catch ( \RuntimeException $error ) {
			error_log( 'DFK Events: Nachrücken von Buchung ' . $bookingId . ' fehlgeschlagen: ' . $error->getMessage() );
			return $this->result( false, 'Technischer Fehler, die Buchung wurde nicht geändert.' );
		}

		if ( $result['ok'] ) {
			$result['message'] .= $this->notify( $bookingId, 'mail_changed', $notify );
		}
		return $result;
	}

	/** Schickt die Mail an die anmeldende Person und liefert den Zusatz für die Rückmeldung. */
	private function notify( int $bookingId, string $kind, bool $notify ): string {
		if ( ! $notify ) {
			return ' Es wurde keine Mail verschickt.';
		}
		if ( $this->mail->sendUpdateMail( $bookingId, $kind ) ) {
			return ' Die anmeldende Person wurde per Mail benachrichtigt.';
		}
		error_log( 'DFK Events: Mail ' . $kind . ' für Buchung ' . $bookingId . ' nicht versandt.' );
		return ' Die Mail an die anmeldende Person konnte nicht verschickt werden.';
	}

	private function result( bool $ok, string $message ): array {
		return array(
			'ok'      => $ok,
			'message' => $message,
		);
	}
}
