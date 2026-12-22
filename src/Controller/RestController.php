<?php

namespace DFK\Events\Controller;

use DFK\Events\Database;
use DFK\Events\Model\Event;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\RegistrationState;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\VenueRepository;
use DFK\Events\Service\EventService;

defined( 'ABSPATH' ) || exit;

/**
 * Öffentlicher Lese-Endpunkt für die DFK-App (docs/app-anbindung.md 3.1):
 * GET /wp-json/dfk-events/v1/events – nur lesen, nur Veröffentlichtes, keine personenbezogenen Daten,
 * feste Felder, 5 Minuten zwischengespeichert.
 */
class RestController {

	private const NAMESPACE = 'dfk-events/v1';
	private const CACHE     = 5 * MINUTE_IN_SECONDS;

	public function __construct(
		private EventService $service,
		private EventRepository $events,
		private VenueRepository $venues,
		private RegistrationRepository $registrations,
	) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'registerRoutes' ) );
	}

	public function registerRoutes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/events',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'events' ),
				'permission_callback' => '__return_true', // öffentlich, nur lesend
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'default' => 50,
						'minimum' => 1,
						'maximum' => 100,
					),
				),
			)
		);
	}

	public function events( \WP_REST_Request $request ): \WP_REST_Response {
		$page    = (int) $request['page'];
		$perPage = (int) $request['per_page'];
		$key     = 'dfk_events_api_' . $page . '_' . $perPage;

		$data = get_transient( $key );
		if ( false === $data ) {
			$all    = $this->events->upcoming();
			$booked = $this->registrations->bookedSeats( array_map( fn( Event $event ) => $event->postId, $all ) );
			$data   = array(
				'items' => array_map(
					fn( Event $event ) => $this->toItem( $event, $booked[ $event->postId ] ?? 0 ),
					array_slice( $all, ( $page - 1 ) * $perPage, $perPage )
				),
				'total' => count( $all ),
			);
			set_transient( $key, $data, self::CACHE );
		}

		$response = new \WP_REST_Response( $data['items'] );
		$response->header( 'X-WP-Total', (string) $data['total'] );
		$response->header( 'X-WP-TotalPages', (string) max( 1, (int) ceil( $data['total'] / $perPage ) ) );
		return $response;
	}

	/** Feste Feldliste; Zeiten mit Zeitzone, z. B. 2027-01-18T14:20:00+01:00. */
	private function toItem( Event $event, int $booked ): array {
		$state = $this->service->registrationState( $event, $booked, Database::now() );
		$unit  = $this->events->units()[ $this->events->unitIdOf( $event->postId ) ] ?? null;
		$venue = EventFormat::Online === $event->format ? null : $this->venues->find( (int) $event->venueId );

		$seatsLeft = null; // null = unbegrenzt oder nicht öffentlich (seats_visible)
		if ( $event->showSeats ) {
			$seatsLeft = $this->service->seatsLeft( $event, $booked, Database::now() );
		}

		return array(
			'id'                     => $event->postId,
			'title'                  => html_entity_decode( get_the_title( $event->postId ), ENT_QUOTES, 'UTF-8' ),
			'description'            => apply_filters( 'the_content', get_post_field( 'post_content', $event->postId ) ),
			'url'                    => get_permalink( $event->postId ),
			'starts_at'              => $this->isoTime( $event->startsAt ),
			'ends_at'                => $this->isoTime( $event->endsAt ),
			'all_day'                => $event->allDay,
			'format'                 => $event->format->value,
			'status'                 => $event->status->value,
			'veranstalter'           => $unit ? array(
				'name'  => $unit['name'],
				'type'  => $unit['type'],
				'mv_id' => $unit['mvId'],
			) : null,
			'venue'                  => $venue ? array(
				'name'        => $venue->name,
				'street'      => $venue->street,
				'postal_code' => $venue->postalCode,
				'city'        => $venue->city,
				'lat'         => $venue->lat,
				'lng'         => $venue->lng,
			) : null,
			'registration_open'      => RegistrationState::Open === $state || RegistrationState::Waitlist === $state,
			'registration_closes_at' => $event->registrationClosesAt ? $this->isoTime( $event->registrationClosesAt ) : null,
			'seats_left'             => $seatsLeft,
			'seats_visible'          => $event->showSeats,
			'waitlist'               => RegistrationState::Waitlist === $state,
			'cost_amount'            => $event->costAmount,
			'cost_note'              => null === $event->costAmount ? null : $event->costNote,
			'paid'                   => $event->isPaid,
		);
	}

	private function isoTime( string $time ): string {
		return ( new \DateTimeImmutable( $time, new \DateTimeZone( 'Europe/Berlin' ) ) )->format( 'c' );
	}
}
