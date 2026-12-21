<?php

namespace DFK\Events\Controller;

use DFK\Events\Database;
use DFK\Events\Model\EventFormat;
use DFK\Events\Plugin;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\VenueRepository;
use DFK\Events\Service\DateText;
use DFK\Events\Service\EventService;
use DFK\Events\Service\RegistrationService;

defined( 'ABSPATH' ) || exit;

/**
 * Verwaltungsseiten „Übersicht“ (alle Veranstaltungen mit Belegung) und „Anmeldungen“
 * (Liste je Veranstaltung, stornieren, nachrücken lassen).
 */
class RegistrationAdminController {

	public const PAGE     = 'dfk-registrations';
	public const OVERVIEW = 'dfk-overview';
	private const ACTION   = 'dfk_registration_action';

	public function __construct(
		private RegistrationService $service,
		private EventRepository $events,
		private RegistrationRepository $registrations,
		private EventService $eventService,
		private VenueRepository $venues,
	) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'addPage' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	public function addPage(): void {
		add_submenu_page( 'edit.php?post_type=' . Plugin::POST_TYPE, 'Übersicht der Veranstaltungen', 'Übersicht', Plugin::CAPABILITY, self::OVERVIEW, array( $this, 'renderOverview' ), 1 );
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

	/** Tabelle aller kommenden bzw. vergangenen Veranstaltungen mit Belegung und Warteliste. */
	public function renderOverview(): void {
		// Diese Variablen verwendet das Template.
		$past    = ! empty( $_GET['vergangen'] );
		$entries = $this->events->forOverview( $past );
		$ids     = array_map( fn( array $entry ) => $entry['event']->postId, $entries );
		$booked  = $this->registrations->bookedSeats( $ids );
		$waiting = $this->registrations->waitlistCounts( $ids );
		$units   = $this->events->units();
		$cities  = array();
		foreach ( $this->venues->all() as $venue ) {
			$cities[ $venue->id ] = $venue->city;
		}

		$rows = array();
		foreach ( $entries as $entry ) {
			$event  = $entry['event'];
			$seats  = $booked[ $event->postId ] ?? 0;
			$start  = new \DateTimeImmutable( $event->startsAt );
			$rows[] = array(
				'start'    => $start->format( 'd.m.Y' ) . ( $event->allDay ? '' : ', ' . $start->format( 'H:i' ) ),
				'title'    => get_the_title( $event->postId ),
				'draft'    => 'publish' !== $entry['postStatus'],
				'editUrl'  => get_edit_post_link( $event->postId, 'raw' ),
				'listUrl'  => self::pageUrl( $event->postId ),
				'unit'     => $units[ $this->events->unitIdOf( $event->postId ) ]['name'] ?? '',
				'place'    => EventFormat::Online === $event->format ? ( $event->isCoffeedate() ? 'Coffeedate (online)' : 'Online' ) : ( $cities[ (int) $event->venueId ] ?? '' ) . ( EventFormat::Hybrid === $event->format ? ' + online' : '' ),
				'closes'   => $event->registrationClosesAt ? ( new \DateTimeImmutable( $event->registrationClosesAt ) )->format( 'd.m.Y' ) : '',
				'booked'   => $seats,
				'capacity' => $event->capacity,
				'free'     => $this->eventService->seatsLeft( $event, $seats, Database::now() ),
				'waiting'  => $waiting[ $event->postId ] ?? 0,
				'state'    => $this->eventService->registrationState( $event, $seats, Database::now() ),
			);
		}
		$overviewUrl = add_query_arg( array( 'post_type' => Plugin::POST_TYPE, 'page' => self::OVERVIEW ), admin_url( 'edit.php' ) );
		require dirname( __DIR__, 2 ) . '/templates/admin/overview.php';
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
			if ( $event->isCoffeedate() ) {
				uasort( $bookings, fn( array $a, array $b ) => $a[0]->slotStartsAt <=> $b[0]->slotStartsAt );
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
		// Bei Coffeedates schreibt der DFK die Person selbst an, das Plugin schickt ihr nichts.
		$notify  = isset( $_POST['notify'] ) && ! $this->events->find( $eventId )?->isCoffeedate();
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
