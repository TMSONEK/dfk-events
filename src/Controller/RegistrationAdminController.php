<?php

namespace DFK\Events\Controller;

use DFK\Events\Plugin;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Service\DateText;
use DFK\Events\Service\RegistrationService;

defined( 'ABSPATH' ) || exit;

/**
 * Verwaltungsseite „Anmeldungen“: Liste je Veranstaltung, stornieren, nachrücken lassen.
 */
class RegistrationAdminController {

	public const PAGE   = 'dfk-registrations';
	private const ACTION = 'dfk_registration_action';

	public function __construct(
		private RegistrationService $service,
		private EventRepository $events,
		private RegistrationRepository $registrations,
	) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'addPage' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	public function addPage(): void {
		add_submenu_page( 'edit.php?post_type=' . Plugin::POST_TYPE, 'Anmeldungen', 'Anmeldungen', Plugin::CAPABILITY, self::PAGE, array( $this, 'renderPage' ) );
	}

	public static function pageUrl( int $eventId = 0 ): string {
		$args = array(
			'post_type' => Plugin::POST_TYPE,
			'page'      => self::PAGE,
		);
		if ( $eventId ) {
			$args['event'] = $eventId;
		}
		return add_query_arg( $args, admin_url( 'edit.php' ) );
	}

	public function renderPage(): void {
		// Diese Variablen verwendet das Template.
		$eventId = (int) ( $_GET['event'] ?? 0 );
		$event   = $eventId ? $this->events->find( $eventId ) : null;
		$titles  = $this->events->titles();
		$action  = self::ACTION;
		$result  = get_transient( $this->transientKey() );
		delete_transient( $this->transientKey() );

		$view = null;
		if ( $event ) {
			$bookings = array();
			foreach ( $this->registrations->forEvent( $event->postId ) as $person ) {
				$bookings[ $person->bookingId ][] = $person;
			}
			$view = array(
				'event'    => $event,
				'title'    => get_the_title( $event->postId ),
				'date'     => DateText::withWeekday( $event ) . ', ' . DateText::timeRange( $event ),
				'editUrl'  => get_edit_post_link( $event->postId, 'raw' ),
				'booked'   => $this->registrations->bookedSeats( array( $event->postId ) )[ $event->postId ] ?? 0,
				'waiting'  => $this->registrations->waitlistCount( $event->postId ),
				'bookings' => $bookings,
				'fields'   => $event->extraFields,
			);
		}
		require dirname( __DIR__, 2 ) . '/templates/admin/registrations.php';
	}

	/** Ein Knopf der Liste wurde gedrückt: "cancel:<Person>", "cancel_booking:<Buchung>" oder "promote:<Buchung>". */
	public function handle(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( Plugin::CAPABILITY ) ) {
			wp_die( 'Keine Berechtigung.', '', array( 'response' => 403 ) );
		}

		$eventId = (int) ( $_POST['event'] ?? 0 );
		$notify  = isset( $_POST['notify'] );
		list( $command, $id ) = array_pad( explode( ':', sanitize_text_field( wp_unslash( $_POST['do'] ?? '' ) ), 2 ), 2, '' );
		$id = (int) $id;

		// Nur Anmeldungen der angezeigten Veranstaltung bearbeiten
		$person = 'cancel' === $command ? $this->registrations->find( $id ) : ( $this->registrations->forBooking( $id )[0] ?? null );
		if ( ! $person || $person->eventId !== $eventId ) {
			$result = array(
				'ok'      => false,
				'message' => 'Die Anmeldung gehört nicht zu dieser Veranstaltung.',
			);
		} elseif ( 'cancel' === $command ) {
			$result = $this->service->cancel( $id, $notify );
		} elseif ( 'cancel_booking' === $command ) {
			$result = $this->service->cancelBooking( $id, $notify );
		} elseif ( 'promote' === $command ) {
			$result = $this->service->promote( $id, $notify );
		} else {
			$result = array(
				'ok'      => false,
				'message' => 'Unbekannte Aktion.',
			);
		}

		set_transient( $this->transientKey(), $result, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::pageUrl( $eventId ) );
		exit;
	}

	private function transientKey(): string {
		return 'dfk_registration_result_' . get_current_user_id();
	}
}
