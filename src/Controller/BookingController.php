<?php

namespace DFK\Events\Controller;

use DFK\Events\Model\Event;
use DFK\Events\Model\Registration;
use DFK\Events\Model\RegistrationState;
use DFK\Events\Plugin;
use DFK\Events\Repository\SettingsRepository;
use DFK\Events\Service\BookingService;
use DFK\Events\Service\DateText;
use DFK\Events\Service\SlotCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Anmeldeformular auf der Detailseite. Das Formular wird an die Seite selbst geschickt;
 * bei Fehlern erscheint es mit den Eingaben wieder, ohne dass Daten zwischengespeichert werden.
 */
class BookingController {

	private const MIN_SECONDS = 3;  // schneller füllt kein Mensch das Formular aus
	private const MAX_PER_IP  = 20; // Anmeldeversuche je Stunde und IP-Adresse

	private const EMPTY_PERSON = array( 'first_name' => '', 'last_name' => '', 'email' => '', 'type' => '', 'extra' => array() );

	/** Fehler und Eingaben des abgeschickten Formulars in dieser Anfrage */
	private array $errors = array();
	private ?array $input = null;

	public function __construct(
		private BookingService $bookings,
		private SettingsRepository $settings,
	) {}

	public function register(): void {
		add_action( 'template_redirect', array( $this, 'handle' ), 5 );
	}

	public function handle(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['dfk_booking'] ) || ! is_singular( Plugin::POST_TYPE ) ) {
			return;
		}
		$eventId     = get_queried_object_id();
		$this->input = $this->readInput();

		if ( ! $this->isHuman() ) {
			$this->errors = array( 'Die Anmeldung konnte nicht gesendet werden. Bitte warten Sie einen Moment und versuchen Sie es erneut.' );
			return;
		}

		// Tippfehler in der E-Mail-Adresse abfangen: An sie gehen alle Mails zur Buchung.
		$booker = $this->input['booker'];
		if ( strtolower( trim( $booker['email'] ) ) !== strtolower( trim( $this->input['email_confirm'] ) ) ) {
			$this->errors = array( 'Die beiden E-Mail-Adressen stimmen nicht überein. Bitte prüfen Sie Ihre E-Mail-Adresse.' );
			return;
		}

		$people = array( $booker );
		foreach ( $this->input['guests'] as $guest ) {
			$filled = $guest['first_name'] . $guest['last_name'] . $guest['email'] . $guest['type'] . implode( '', $guest['extra'] );
			if ( '' !== $filled ) { // leere Personenblöcke ignorieren
				$people[] = $guest;
			}
		}

		$result = $this->bookings->book( $eventId, $people, $this->input['attends'], get_current_user_id(), $this->input['extra'], $this->input['consent'], $this->input['slot'] );
		if ( ! $result['ok'] ) {
			$this->errors = $result['errors'];
			return;
		}

		$args = array( 'anmeldung' => $result['waitlist'] ? 'warteliste' : 'bestaetigt' );
		if ( $this->input['slot'] ) {
			$args['termin'] = preg_replace( '/\D/', '', $this->input['slot'] );
		}
		wp_safe_redirect( add_query_arg( $args, get_permalink( $eventId ) ) . '#anmeldung', 303 );
		exit;
	}

	/**
	 * Werte für das Formular auf der Detailseite.
	 *
	 * @param string[] $freeSlots freie Termine, nur bei Coffeedates
	 */
	public function formView( Event $event, RegistrationState $state, array $freeSlots ): array {
		$done    = sanitize_key( $_GET['anmeldung'] ?? '' );
		$success = '';
		if ( 'bestaetigt' === $done && $event->isCoffeedate() ) {
			$success = 'Vielen Dank! ' . $this->bookedSlotText( $event ) . 'Sie erhalten von uns eine persönliche Einladung per E-Mail mit dem Link zum Coffeedate.';
		} elseif ( 'bestaetigt' === $done ) {
			$success = 'Vielen Dank! Ihre Anmeldung ist eingegangen. Sie erhalten eine Bestätigung per E-Mail.';
		} elseif ( 'warteliste' === $done ) {
			$success = 'Vielen Dank! Ihre Anmeldung steht auf der Warteliste. Sie erhalten eine Nachricht per E-Mail.';
		}

		$types = array();
		if ( $event->allowMembers ) {
			$types[ Registration::TYPE_MEMBER ] = 'Mitglied';
		}
		if ( $event->allowNonMembers ) {
			$types[ Registration::TYPE_NON_MEMBER ] = 'Nichtmitglied';
		}

		$input = $this->input ?? $this->prefill( $event->isCoffeedate() ? 0 : $event->maxPerBooking );
		// Ausgeblendete Personenblöcke schickt der Browser nicht mit; nach einem Fehler wieder auffüllen.
		if ( ! $event->isCoffeedate() ) {
			$input['guests'] = array_pad( $input['guests'], $event->maxPerBooking, self::EMPTY_PERSON );
		}
		$time  = (string) time();

		return array(
			'show'         => RegistrationState::Open === $state || RegistrationState::Waitlist === $state,
			'success'      => $success,
			'waitlistNote' => RegistrationState::Waitlist === $state ? 'Die Veranstaltung ist ausgebucht. Ihre Anmeldung kommt auf die Warteliste.' : '',
			'title'        => $event->isCoffeedate() ? 'Termin buchen' : 'Anmeldung',
			'submitLabel'  => RegistrationState::Waitlist === $state ? 'Auf die Warteliste setzen' : ( $event->isCoffeedate() ? 'Termin buchen' : 'Verbindlich anmelden' ),
			'calendar'     => $event->isCoffeedate() ? SlotCalendar::build( $freeSlots, $event->slotMinutes ) : null,
			'errors'       => $this->errors,
			'input'        => $input,
			'types'        => $types,
			'maxPersons'   => $event->maxPerBooking,
			'personFields' => $event->visibleFields( 'attendee' ),
			'consentText'  => $this->settings->get( 'consent_text' ),
			'bookingFields' => $event->visibleFields( 'booking' ),
			'token'        => $time . '|' . wp_hash( 'dfk_booking|' . $time ),
			'privacyUrl'   => get_privacy_policy_url(),
		);
	}

	/** Gebuchter Termin aus der Weiterleitung; angezeigt wird nur ein Termin, den es wirklich gibt. */
	private function bookedSlotText( Event $event ): string {
		$digits = preg_replace( '/\D/', '', (string) wp_unslash( $_GET['termin'] ?? '' ) );
		foreach ( $event->slots as $slot ) {
			if ( preg_replace( '/\D/', '', $slot ) === $digits ) {
				return 'Ihr Termin: ' . DateText::slot( $slot, $event->slotMinutes ) . '. ';
			}
		}
		return '';
	}

	/** Honeypot, Mindestzeit seit dem Laden des Formulars und Begrenzung je IP-Adresse. */
	private function isHuman(): bool {
		if ( '' !== (string) ( $_POST['dfk_website'] ?? '' ) ) {
			return false;
		}

		list( $time, $hash ) = array_pad( explode( '|', (string) wp_unslash( $_POST['dfk_token'] ?? '' ), 2 ), 2, '' );
		if ( ! hash_equals( wp_hash( 'dfk_booking|' . $time ), $hash ) || time() - (int) $time < self::MIN_SECONDS ) {
			return false;
		}

		// Nur ein Hash der IP-Adresse wird kurz gespeichert.
		$key      = 'dfk_booking_ip_' . md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$attempts = (int) get_transient( $key );
		if ( $attempts >= self::MAX_PER_IP ) {
			return false;
		}
		set_transient( $key, $attempts + 1, HOUR_IN_SECONDS );
		return true;
	}

	private function readInput(): array {
		$raw    = wp_unslash( (array) ( $_POST['dfk_booking'] ?? array() ) );
		$guests = array();
		foreach ( (array) ( $raw['guests'] ?? array() ) as $guest ) {
			$guests[] = $this->readPerson( (array) $guest );
		}
		return array(
			'booker'  => $this->readPerson( (array) ( $raw['booker'] ?? array() ) ),
			'email_confirm' => sanitize_text_field( $raw['email_confirm'] ?? '' ),
			'attends' => isset( $raw['attends'] ),
			'guests'  => $guests,
			'extra'   => $this->readExtra( $raw['extra'] ?? array() ),
			'consent' => isset( $raw['consent'] ),
			'slot'    => is_string( $raw['slot'] ?? null ) ? sanitize_text_field( $raw['slot'] ) : '',
		);
	}

	private function readPerson( array $raw ): array {
		return array(
			'first_name' => sanitize_text_field( $raw['first_name'] ?? '' ),
			'last_name'  => sanitize_text_field( $raw['last_name'] ?? '' ),
			'email'      => sanitize_text_field( $raw['email'] ?? '' ),
			'type'       => sanitize_key( $raw['type'] ?? '' ),
			'extra'      => $this->readExtra( $raw['extra'] ?? array() ),
		);
	}

	/** Zusatzfelder: Schlüssel => Text; Prüfung gegen die Felddefinition im BookingService. */
	private function readExtra( mixed $raw ): array {
		$values = array();
		foreach ( (array) $raw as $key => $value ) {
			if ( is_string( $value ) ) {
				$values[ sanitize_key( $key ) ] = sanitize_textarea_field( $value );
			}
		}
		return $values;
	}

	/** Leeres Formular; angemeldete Benutzer bekommen ihren Namen und ihre E-Mail vorbelegt. */
	private function prefill( int $maxPersons ): array {
		$booker = self::EMPTY_PERSON;
		if ( is_user_logged_in() ) {
			$user   = wp_get_current_user();
			$booker = array(
				'first_name' => $user->first_name,
				'last_name'  => $user->last_name,
				'email'      => $user->user_email,
				'type'       => '',
				'extra'      => array(),
			);
		}
		return array(
			'booker'  => $booker,
			// aus dem Profil übernommen, daher gleich bestätigt
			'email_confirm' => $booker['email'],
			'attends' => true,
			// so viele Blöcke wie Personen erlaubt, falls die anmeldende Person selbst nicht teilnimmt
			'guests'  => array_fill( 0, $maxPersons, self::EMPTY_PERSON ),
			'extra'   => array(),
			'consent' => false,
			'slot'    => '',
		);
	}
}
