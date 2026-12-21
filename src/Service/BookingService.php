<?php

namespace DFK\Events\Service;

use DFK\Events\Database;
use DFK\Events\Model\Event;
use DFK\Events\Model\Registration;
use DFK\Events\Model\RegistrationState;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;

/**
 * Buchen: Prüfung der Angaben, Kapazität, Warteliste, Speichern in einer Transaktion.
 */
class BookingService {

	/** Schlüssel in extra_values; beginnt mit _, damit kein Zusatzfeld ihn bekommen kann (ExtraFields::newKey) */
	public const CONSENT_KEY = '_dre';

	public function __construct(
		private EventService $eventService,
		private EventRepository $events,
		private RegistrationRepository $registrations,
		private MailService $mail,
	) {}

	/**
	 * Legt eine Buchung an.
	 *
	 * @param array[] $people        Personen mit first_name, last_name, email, type, extra (Zusatzfelder je Person); die anmeldende Person zuerst
	 * @param bool    $bookerAttends nimmt die anmeldende Person selbst teil?
	 * @param int     $userId        WordPress-Benutzer, 0 ohne Login
	 * @param array   $bookingValues Zusatzfelder, die einmal je Buchung gelten
	 * @param bool    $consent       datenschutzrechtliche Einwilligung (DRE) der anmeldenden Person
	 * @param string  $slot          gewählter Termin "Y-m-d H:i:s", nur bei Coffeedates
	 * @return array{ok: bool, waitlist: bool, errors: string[]}
	 */
	public function book( int $eventId, array $people, bool $bookerAttends, int $userId, array $bookingValues = array(), bool $consent = false, string $slot = '' ): array {
		$event = $this->events->find( $eventId );
		if ( ! $event ) {
			return $this->failed( 'Die Veranstaltung wurde nicht gefunden.' );
		}

		if ( $event->isCoffeedate() ) {
			$bookerAttends = true;
		}
		$people = array_map( array( $this, 'normalize' ), $people );
		$errors = $this->checkPeople( $event, $people, $bookerAttends );
		if ( $event->isCoffeedate() && ! in_array( $slot, $event->slots, true ) ) {
			array_unshift( $errors, 'Bitte wählen Sie unter „Termin wählen“ zuerst einen Tag und dann eine Uhrzeit.' );
		}

		// Zusatzfelder: je Person, die teilnimmt; Felder je Buchung stehen in der Zeile der anmeldenden Person.
		foreach ( $people as $index => $person ) {
			$fields = 0 === $index && ! $bookerAttends ? array() : $event->visibleFields( 'attendee' );
			$check  = ExtraFields::check( $fields, $person['extra'], 0 === $index ? 'Anmeldende Person' : 'Person ' . ( $index + 1 ) );
			$people[ $index ]['extra'] = $check['values'];
			$errors = array_merge( $errors, $check['errors'] );
		}
		$check = ExtraFields::check( $event->visibleFields( 'booking' ), $bookingValues, 'Anmeldung' );
		$people[0]['extra'] += $check['values'];
		$errors = array_merge( $errors, $check['errors'] );

		// DRE ist Pflicht. Die anmeldende Person gibt sie stillschweigend auch für ihre Begleitpersonen
		// (Vorgabe der Datenschutzbeauftragten, 18.12.2026); gespeichert wird der Zeitpunkt bei jeder Person.
		if ( $consent ) {
			$now = Database::now();
			foreach ( array_keys( $people ) as $index ) {
				$people[ $index ]['extra'][ self::CONSENT_KEY ] = $now;
			}
		} else {
			$errors[] = 'Bitte stimmen Sie der datenschutzrechtlichen Einwilligung zu.';
		}

		if ( $errors ) {
			return array( 'ok' => false, 'waitlist' => false, 'errors' => $errors );
		}

		try {
			$result = Database::transaction(
				function () use ( $eventId, $people, $bookerAttends, $userId, $slot ) {
					return $this->store( $eventId, $people, $bookerAttends, $userId, $slot );
				}
			);
		} catch ( \RuntimeException $error ) {
			error_log( 'DFK Events: Buchung für Veranstaltung ' . $eventId . ' fehlgeschlagen: ' . $error->getMessage() );
			return $this->failed( 'Die Anmeldung konnte wegen eines technischen Fehlers nicht gespeichert werden. Bitte versuchen Sie es später erneut.' );
		}

		if ( $result['ok'] && ! $this->mail->sendBookingMail( $result['bookingId'] ) ) {
			error_log( 'DFK Events: Mail zu Buchung ' . $result['bookingId'] . ' nicht versandt.' );
		}
		unset( $result['bookingId'] );
		return $result;
	}

	/**
	 * Prüft die Angaben ohne Datenbank: Pflichtfelder, E-Mail, Teilnehmerart, Personenzahl.
	 *
	 * @return string[]
	 */
	public function checkPeople( Event $event, array $people, bool $bookerAttends ): array {
		$errors    = array();
		$attending = count( $people ) - 1 + ( $bookerAttends ? 1 : 0 );

		foreach ( $people as $index => $person ) {
			$label = 0 === $index ? 'Anmeldende Person' : 'Person ' . ( $index + 1 );

			if ( '' === $person['first_name'] || '' === $person['last_name'] ) {
				$errors[] = "$label: Bitte Vor- und Nachnamen angeben.";
			} elseif ( mb_strlen( $person['first_name'] ) > 100 || mb_strlen( $person['last_name'] ) > 100 ) {
				$errors[] = "$label: Der Name ist zu lang.";
			}
			if ( ! filter_var( $person['email'], FILTER_VALIDATE_EMAIL ) || strlen( $person['email'] ) > 254 ) {
				$errors[] = "$label: Bitte eine gültige E-Mail-Adresse angeben.";
			}

			$type = $person['type'];
			if ( Registration::TYPE_MEMBER !== $type && Registration::TYPE_NON_MEMBER !== $type ) {
				$errors[] = "$label: Bitte „Mitglied“ oder „Nichtmitglied“ wählen.";
			} elseif ( 0 < $index || $bookerAttends ) {
				if ( Registration::TYPE_MEMBER === $type && ! $event->allowMembers ) {
					$errors[] = "$label: Diese Veranstaltung ist nur für Nichtmitglieder.";
				}
				if ( Registration::TYPE_NON_MEMBER === $type && ! $event->allowNonMembers ) {
					$errors[] = "$label: Diese Veranstaltung ist nur für DFK-Mitglieder.";
				}
			}
		}

		if ( $attending < 1 ) {
			$errors[] = 'Bitte mindestens eine teilnehmende Person angeben.';
		} elseif ( $attending > $event->maxPerBooking ) {
			$errors[] = 'Je Anmeldung sind höchstens ' . $event->maxPerBooking . ' Personen möglich.';
		}
		return $errors;
	}

	/** Läuft in der Transaktion: Veranstaltung sperren, Plätze zählen, speichern. */
	private function store( int $eventId, array $people, bool $bookerAttends, int $userId, string $slot ): array {
		$event = $this->events->findForUpdate( $eventId );
		if ( ! $event ) {
			return $this->failed( 'Die Veranstaltung wurde nicht gefunden.' );
		}

		$booked = $this->registrations->bookedSeats( array( $eventId ) )[ $eventId ] ?? 0;
		$state  = $this->eventService->registrationState( $event, $booked, Database::now() );
		if ( RegistrationState::Open !== $state && RegistrationState::Waitlist !== $state ) {
			$messages = array(
				RegistrationState::Full->value      => $event->isCoffeedate() ? 'Es sind leider keine Termine mehr frei.' : 'Die Veranstaltung ist leider ausgebucht.',
				RegistrationState::Closed->value    => 'Die Anmeldung ist bereits geschlossen.',
				RegistrationState::Cancelled->value => 'Die Veranstaltung ist abgesagt.',
			);
			return $this->failed( $messages[ $state->value ] ?? 'Für diese Veranstaltung ist keine Anmeldung möglich.' );
		}

		if ( ! $event->allowMultipleBookings && $this->registrations->hasBooking( $eventId, $people[0]['email'] ) ) {
			return $this->failed( 'Mit dieser E-Mail-Adresse liegt bereits eine Anmeldung vor. Für Änderungen wenden Sie sich bitte an das Einladungsmanagement des DFK unter einladungsmanagement@dfk.eu.' );
		}

		if ( $event->isCoffeedate() && ! in_array( $slot, $this->eventService->freeSlots( $event, Database::now() ), true ) ) {
			return $this->failed( 'Dieser Termin ist leider nicht mehr frei. Bitte wählen Sie einen anderen.' );
		}

		// Passt die Buchung nicht vollständig in die freien Plätze, kommt sie ganz auf die Warteliste (ADR 0008).
		$attending = count( $people ) - 1 + ( $bookerAttends ? 1 : 0 );
		$fits      = null === $event->capacity || $booked + $attending <= $event->capacity;
		if ( ! $fits && ! $event->waitlistEnabled ) {
			if ( ! $event->showSeats ) {
				return $this->failed( 'Für diese Anzahl Personen sind nicht mehr genug Plätze frei.' );
			}
			$left = max( 0, $event->capacity - $booked );
			return $this->failed( 1 === $left ? 'Es ist nur noch 1 Platz frei.' : "Es sind nur noch $left Plätze frei." );
		}

		$rows = array();
		foreach ( $people as $index => $person ) {
			$status = Registration::STATUS_ACTIVE;
			if ( 0 === $index && ! $bookerAttends ) {
				$status = Registration::STATUS_NOT_ATTENDING;
			}
			$rows[] = new Registration(
				id: 0,
				eventId: $eventId,
				bookingId: 0,
				isBooker: 0 === $index,
				userId: 0 === $index && $userId > 0 ? $userId : null,
				firstName: $person['first_name'],
				lastName: $person['last_name'],
				email: $person['email'],
				attendeeType: $person['type'],
				status: $status,
				waitlist: ! $fits,
				extraValues: $person['extra'],
				slotStartsAt: $event->isCoffeedate() ? $slot : null,
			);
		}

		return array(
			'ok'        => true,
			'waitlist'  => ! $fits,
			'errors'    => array(),
			'bookingId' => $this->registrations->insertBooking( $rows ),
		);
	}

	private function normalize( array $person ): array {
		return array(
			'first_name' => trim( (string) ( $person['first_name'] ?? '' ) ),
			'last_name'  => trim( (string) ( $person['last_name'] ?? '' ) ),
			'email'      => strtolower( trim( (string) ( $person['email'] ?? '' ) ) ),
			'type'       => (string) ( $person['type'] ?? '' ),
			'extra'      => (array) ( $person['extra'] ?? array() ),
		);
	}

	private function failed( string $message ): array {
		return array( 'ok' => false, 'waitlist' => false, 'errors' => array( $message ) );
	}
}
