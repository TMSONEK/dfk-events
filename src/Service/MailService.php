<?php

namespace DFK\Events\Service;

use DFK\Events\Model\Event;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\Registration;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\SettingsRepository;
use DFK\Events\Repository\VenueRepository;

/**
 * Automatische Mails an die anmeldende Person (ADR 0008), Texte aus dfk_settings (ADR 0010).
 * Ausnahme Coffeedate: Die Mail geht an den DFK, der die Person persönlich einlädt.
 */
class MailService {

	public function __construct(
		private SettingsRepository $settings,
		private RegistrationRepository $registrations,
		private EventRepository $events,
		private VenueRepository $venues,
	) {}

	/** Bestätigung bzw. Wartelisten-Mail nach einer neuen Buchung, bei Coffeedates die Mail an den DFK. */
	public function sendBookingMail( int $bookingId ): bool {
		$people = $this->registrations->forBooking( $bookingId );
		if ( ! $people ) {
			return false;
		}
		$event = $this->events->find( $people[0]->eventId );
		if ( $event && $event->isCoffeedate() ) {
			return $this->sendCoffeedateMail( $event, $people[0] );
		}
		$kind = $people[0]->waitlist ? 'mail_booking_waitlist' : 'mail_booking_confirmed';
		return $this->send( $kind, $people );
	}

	/** Mail nach Stornierung ('mail_cancelled') oder Änderung, z. B. Nachrücken ('mail_changed'). */
	public function sendUpdateMail( int $bookingId, string $kind ): bool {
		$people = $this->registrations->forBooking( $bookingId );
		if ( ! $people || ! in_array( $kind, array( 'mail_cancelled', 'mail_changed' ), true ) ) {
			return false;
		}
		return $this->send( $kind, $people );
	}

	/** Anfrage mit Termin und Angaben an den DFK; „Antworten“ geht direkt an die buchende Person. */
	private function sendCoffeedateMail( Event $event, Registration $person ): bool {
		$answers = array();
		foreach ( $event->extraFields as $field ) {
			$value = ExtraFields::display( $field, (string) ( $person->extraValues[ $field['key'] ] ?? '' ) );
			if ( '' !== $value ) {
				$answers[] = $field['label'] . ' ' . $value;
			}
		}
		$values = array(
			'{vorname}'       => $person->firstName,
			'{nachname}'      => $person->lastName,
			'{email}'         => $person->email,
			'{teilnehmerart}' => $person->typeLabel(),
			'{veranstaltung}' => html_entity_decode( get_the_title( $event->postId ), ENT_QUOTES, 'UTF-8' ),
			'{termin}'        => DateText::slot( (string) $person->slotStartsAt, (int) $event->slotMinutes ),
			'{angaben}'       => implode( "\n", $answers ),
		);
		return wp_mail(
			$this->settings->get( 'coffeedate_mail_to' ),
			strtr( $this->settings->get( 'mail_coffeedate_subject' ), $values ),
			strtr( $this->settings->get( 'mail_coffeedate_body' ), $values ),
			array_merge( $this->fromHeader(), array( 'Reply-To: ' . $person->email ) )
		);
	}

	private function fromHeader(): array {
		$from = $this->settings->get( 'mail_from_address' );
		return is_email( $from ) ? array( 'From: ' . $this->settings->get( 'mail_from_name' ) . ' <' . $from . '>' ) : array();
	}

	/** @param Registration[] $people die anmeldende Person zuerst */
	private function send( string $kind, array $people ): bool {
		$booker = $people[0];
		$event  = $this->events->find( $booker->eventId );
		if ( ! $event ) {
			return false;
		}

		$unit    = $this->events->units()[ $this->events->unitIdOf( $event->postId ) ] ?? null;
		$contact = ( $unit['email'] ?? '' ) ?: $this->settings->get( 'contact_email' ) ?: get_option( 'admin_email' );

		$place = 'Online-Veranstaltung';
		$venue = $this->venues->find( (int) $event->venueId );
		if ( $venue && EventFormat::Online !== $event->format ) {
			$place = trim( $venue->name . ', ' . $venue->street . ', ' . $venue->postalCode . ' ' . $venue->city, ', ' );
			if ( EventFormat::Hybrid === $event->format ) {
				$place .= ' und online';
			}
		}

		// Aktueller Stand: wer kommt bzw. auf der Warteliste steht, ohne Stornierte
		$list = array();
		foreach ( $people as $person ) {
			if ( Registration::STATUS_ACTIVE !== $person->status ) {
				continue;
			}
			$line = $person->firstName . ' ' . $person->lastName . ' (' . $person->typeLabel() . ')';
			if ( $person->waitlist && 'mail_booking_waitlist' !== $kind ) {
				$line .= ' – Warteliste';
			}
			$list[] = $line;
		}
		if ( ! $list ) {
			$list[] = 'keine Personen mehr angemeldet';
		}

		$values = array(
			'{vorname}'         => $booker->firstName,
			'{nachname}'        => $booker->lastName,
			'{veranstaltung}'   => html_entity_decode( get_the_title( $event->postId ), ENT_QUOTES, 'UTF-8' ),
			'{datum}'           => DateText::withWeekday( $event ),
			'{uhrzeit}'         => DateText::timeRange( $event ),
			'{ort}'             => $place,
			'{veranstalter}'    => $unit['name'] ?? '',
			'{link}'            => get_permalink( $event->postId ),
			'{teilnehmerliste}' => implode( "\n", $list ),
			'{kontakt}'         => $contact,
			'{kostenbeitrag}'   => '' === $event->costText() ? '' : "\nKostenbeitrag: " . $event->costText(),
		);

		return wp_mail(
			$booker->email,
			strtr( $this->settings->get( $kind . '_subject' ), $values ),
			strtr( $this->settings->get( $kind . '_body' ), $values ),
			$this->fromHeader()
		);
	}
}
