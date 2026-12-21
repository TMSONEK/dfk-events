<?php

namespace DFK\Events\Controller;

use DFK\Events\Model\Event;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\EventStatus;
use DFK\Events\Plugin;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\VenueRepository;
use DFK\Events\Service\EventService;
use DFK\Events\Service\ExtraFields;

defined( 'ABSPATH' ) || exit;

/**
 * Metabox „Veranstaltungsdaten“ und Veranstaltungsliste im WP-Admin.
 */
class EventAdminController {

	private const NONCE        = 'dfk_event_nonce';
	private const NONCE_ACTION = 'dfk_event_save';

	private const TEXT_FIELDS  = array( 'starts_at', 'ends_at', 'status', 'format', 'venue_id', 'unit_id', 'registration_closes_at', 'capacity', 'max_per_booking', 'slot_minutes' );
	private const CHECK_FIELDS = array( 'all_day', 'registration_enabled', 'allow_members', 'allow_non_members', 'allow_multiple_bookings', 'waitlist_enabled', 'show_seats', 'show_media_notice', 'coffeedate' );

	/** @var string[] Fehler des laufenden Speichervorgangs */
	private array $errors = array();

	/** Abgelehnte Eingaben des letzten Speicherns, damit sie nicht neu getippt werden müssen */
	private ?array $rejectedInput = null;

	public function __construct(
		private EventService $service,
		private EventRepository $events,
		private VenueRepository $venues,
		private RegistrationRepository $registrations,
	) {}

	public function register(): void {
		$type = Plugin::POST_TYPE;

		add_action( "add_meta_boxes_$type", array( $this, 'addMetaBox' ) );
		add_filter( 'wp_insert_post_data', array( $this, 'checkBeforeSave' ), 10, 2 );
		add_action( "save_post_$type", array( $this, 'save' ) );
		add_action( 'before_delete_post', array( $this, 'delete' ) );
		add_action( 'admin_notices', array( $this, 'showErrors' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueScript' ) );

		add_filter( "manage_{$type}_posts_columns", array( $this, 'columns' ) );
		add_action( "manage_{$type}_posts_custom_column", array( $this, 'columnContent' ), 10, 2 );
		add_filter( "manage_edit-{$type}_sortable_columns", array( $this, 'sortableColumns' ) );
		add_filter( 'posts_clauses', array( $this, 'sortList' ), 10, 2 );
	}

	public function addMetaBox(): void {
		add_meta_box( 'dfk-event-data', 'Veranstaltungsdaten', array( $this, 'renderMetaBox' ), Plugin::POST_TYPE, 'normal', 'high' );
	}

	public function renderMetaBox( \WP_Post $post ): void {
		// Diese Variablen verwendet das Template.
		$input       = $this->rejectedInput ?? $this->toInput( $this->events->find( $post->ID ), $this->events->unitIdOf( $post->ID ) );
		$venues      = $this->venues->all();
		$units       = $this->events->units();
		$locked      = $this->registrations->existFor( $post->ID ); // Zusatzfelder: Schlüssel und Typ fest
		$copyFrom    = $this->events->titles( true, $post->ID );
		$fieldTypes  = ExtraFields::TYPES;
		$fieldScopes = ExtraFields::SCOPES;
		$listUrl     = $locked ? RegistrationAdminController::pageUrl( $post->ID ) : '';

		wp_nonce_field( self::NONCE_ACTION, self::NONCE );
		require dirname( __DIR__, 2 ) . '/templates/admin/event-metabox.php';
	}

	/**
	 * Läuft vor dem Speichern des Beitrags: Ohne gültige Veranstaltungsdaten wird nicht veröffentlicht.
	 * Ist die Veranstaltung schon online, bleibt sie es mit den bisherigen Daten.
	 */
	public function checkBeforeSave( array $data, array $postarr ): array {
		if ( Plugin::POST_TYPE !== $data['post_type'] ) {
			return $data;
		}
		$postId       = (int) ( $postarr['ID'] ?? 0 );
		$this->errors = array();
		if ( $this->isSubmitted( $postId ) ) {
			$this->errors = $this->service->validate( $postId, $this->readInput() );
		}

		$public = array( 'publish', 'future', 'private' );
		if ( in_array( $data['post_status'], $public, true ) ) {
			$wasPublic  = in_array( get_post_status( $postId ), $public, true );
			$hasNewData = $this->isSubmitted( $postId ) && ! $this->errors;
			$hasOldData = null !== $this->events->find( $postId );

			if ( ! $hasNewData && ! $hasOldData ) {
				$data['post_status'] = 'draft';
			} elseif ( $this->errors && ! $wasPublic ) {
				$data['post_status'] = 'draft';
			}
		}
		return $data;
	}

	public function save( int $postId ): void {
		if ( ! $this->isSubmitted( $postId ) ) {
			$this->events->touch( $postId ); // z. B. QuickEdit: nur der Beitrag wurde geändert
			return;
		}

		$input = $this->readInput();
		if ( ! $this->errors && ! $this->service->save( $postId, $input ) ) {
			$this->errors = array( 'Die Veranstaltungsdaten konnten nicht in die Datenbank geschrieben werden.' );
		}
		if ( $this->errors ) {
			$this->events->touch( $postId );
			set_transient(
				$this->transientKey( $postId ),
				array(
					'errors' => $this->errors,
					'input'  => $input,
				),
				5 * MINUTE_IN_SECONDS
			);
		}
	}

	public function delete( int $postId ): void {
		if ( Plugin::POST_TYPE === get_post_type( $postId ) ) {
			$this->events->delete( $postId );
		}
	}

	public function showErrors(): void {
		$screen = get_current_screen();
		$post   = get_post();
		if ( ! $post || 'post' !== $screen->base || Plugin::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$rejected = get_transient( $this->transientKey( $post->ID ) );
		if ( ! $rejected ) {
			return;
		}
		delete_transient( $this->transientKey( $post->ID ) );
		$this->rejectedInput = $rejected['input'];

		echo '<div class="notice notice-error"><p><strong>Die Veranstaltungsdaten wurden nicht gespeichert:</strong></p><ul class="ul-disc">';
		foreach ( $rejected['errors'] as $error ) {
			echo '<li>' . esc_html( $error ) . '</li>';
		}
		echo '</ul></div>';
	}

	public function enqueueScript(): void {
		$screen = get_current_screen();
		if ( 'post' === $screen->base && Plugin::POST_TYPE === $screen->post_type ) {
			$root = dirname( __DIR__, 2 );
			wp_enqueue_script( 'dfk-events-admin', plugins_url( 'assets/js/admin.js', $root . '/dfk-events.php' ), array(), (string) filemtime( $root . '/assets/js/admin.js' ), true );
		}
	}

	public function columns( array $columns ): array {
		return array(
			'cb'                           => $columns['cb'],
			'title'                        => 'Titel',
			'dfk_start'                    => 'Beginn',
			'dfk_venue'                    => 'Ort',
			'taxonomy-' . Plugin::TAXONOMY => 'Veranstalter',
			'dfk_status'                   => 'Status',
			'dfk_registrations'            => 'Anmeldungen',
		);
	}

	public function columnContent( string $column, int $postId ): void {
		$event = $this->events->find( $postId );
		if ( ! $event ) {
			return;
		}

		switch ( $column ) {
			case 'dfk_start':
				$start = new \DateTimeImmutable( $event->startsAt );
				if ( $event->allDay ) {
					echo esc_html( $start->format( 'd.m.Y' ) . ', ganztägig' );
				} else {
					echo esc_html( $start->format( 'd.m.Y, H:i' ) . ' Uhr' );
				}
				break;

			case 'dfk_venue':
				if ( EventFormat::Online === $event->format ) {
					echo 'Online';
					break;
				}
				$venue = $this->venues->find( (int) $event->venueId );
				if ( $venue ) {
					echo esc_html( trim( $venue->name . ', ' . $venue->city, ', ' ) );
				}
				if ( EventFormat::Hybrid === $event->format ) {
					echo ' (hybrid)';
				}
				break;

			case 'dfk_status':
				echo esc_html( $event->status->label() );
				break;

			case 'dfk_registrations':
				if ( ! $event->registrationEnabled && ! $this->registrations->existFor( $postId ) ) {
					echo '–';
					break;
				}
				$booked  = $this->registrations->bookedSeats( array( $postId ) )[ $postId ] ?? 0;
				$waiting = $this->registrations->waitlistCount( $postId );
				$text    = $booked . ( null === $event->capacity ? '' : ' / ' . $event->capacity );
				if ( $waiting ) {
					$text .= ' (+' . $waiting . ' Warteliste)';
				}
				echo '<a href="' . esc_url( RegistrationAdminController::pageUrl( $postId ) ) . '">' . esc_html( $text ) . '</a>';
				break;
		}
	}

	public function sortableColumns( array $columns ): array {
		$columns['dfk_start'] = array( 'dfk_start', true );
		return $columns;
	}

	/** Sortiert die Liste nach Beginn, solange nicht nach einer anderen Spalte sortiert wird. */
	public function sortList( array $clauses, \WP_Query $query ): array {
		if ( ! is_admin() || ! $query->is_main_query() || Plugin::POST_TYPE !== $query->get( 'post_type' ) ) {
			return $clauses;
		}
		if ( ! in_array( $query->get( 'orderby' ), array( '', 'dfk_start' ), true ) ) {
			return $clauses;
		}
		return $this->events->orderByStart( $clauses, (string) $query->get( 'order' ) );
	}

	/** Wurde genau dieser Beitrag über die Metabox abgeschickt, und darf der Benutzer das? */
	private function isSubmitted( int $postId ): bool {
		return $postId > 0
			&& isset( $_POST[ self::NONCE ], $_POST['post_ID'], $_POST['dfk_event'] )
			&& is_array( $_POST['dfk_event'] )
			&& (int) $_POST['post_ID'] === $postId
			&& wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), self::NONCE_ACTION )
			&& current_user_can( 'edit_post', $postId );
	}

	private function readInput(): array {
		$raw   = wp_unslash( $_POST['dfk_event'] );
		$input = array();
		foreach ( self::TEXT_FIELDS as $field ) {
			$input[ $field ] = sanitize_text_field( $raw[ $field ] ?? '' );
		}
		foreach ( self::CHECK_FIELDS as $field ) {
			$input[ $field ] = isset( $raw[ $field ] );
		}

		$input['extra_fields'] = array();
		foreach ( (array) ( $raw['extra_fields'] ?? array() ) as $row ) {
			$row = (array) $row;
			if ( isset( $row['template'] ) ) {
				continue; // Vorlage für neue Zeilen (JavaScript)
			}
			$input['extra_fields'][] = array(
				'key'      => sanitize_key( $row['key'] ?? '' ),
				'label'    => sanitize_text_field( $row['label'] ?? '' ),
				'type'     => sanitize_key( $row['type'] ?? '' ),
				'scope'    => sanitize_key( $row['scope'] ?? '' ),
				'required' => isset( $row['required'] ),
				'options'  => sanitize_textarea_field( $row['options'] ?? '' ),
				'remove'   => isset( $row['remove'] ),
			);
		}
		$input['slots']            = array_values( array_map( 'sanitize_text_field', array_filter( (array) ( $raw['slots'] ?? array() ), 'is_string' ) ) );
		$input['copy_fields_from'] = (string) absint( $raw['copy_fields_from'] ?? 0 );
		return $input;
	}

	/** Werte für die Metabox; ohne gespeicherte Daten die Vorgaben für eine neue Veranstaltung. */
	private function toInput( ?Event $event, int $unitId ): array {
		$isNew = null === $event;
		$event = $event ?? new Event( 0, '', '' );

		return array(
			'starts_at'               => $this->toFieldValue( $event->startsAt ),
			'ends_at'                 => $this->toFieldValue( $event->endsAt ),
			'all_day'                 => $event->allDay,
			'status'                  => $event->status->value,
			'format'                  => $event->format->value,
			'venue_id'                => (string) $event->venueId,
			'unit_id'                 => $isNew ? '' : (string) $unitId,
			'registration_enabled'    => $event->registrationEnabled,
			'registration_closes_at'  => $this->toFieldValue( (string) $event->registrationClosesAt ),
			'capacity'                => (string) $event->capacity,
			'max_per_booking'         => (string) $event->maxPerBooking,
			'allow_members'           => $event->allowMembers,
			'allow_non_members'       => $event->allowNonMembers,
			'allow_multiple_bookings' => $event->allowMultipleBookings,
			'waitlist_enabled'        => $event->waitlistEnabled,
			'show_seats'              => $event->showSeats,
			'show_media_notice'       => $event->showMediaNotice,
			'coffeedate'              => $event->isCoffeedate(),
			'slot_minutes'            => (string) ( $event->slotMinutes ?? 15 ),
			'slots'                   => array_map( array( $this, 'toFieldValue' ), $event->slots ),
			'extra_fields'            => array_map(
				fn( array $field ) => array(
					'key'      => $field['key'],
					'label'    => $field['label'],
					'type'     => $field['type'],
					'scope'    => $field['scope'],
					'required' => $field['required'],
					'options'  => implode( "\n", $field['options'] ),
					'remove'   => $field['hidden'],
				),
				$event->extraFields
			),
			'copy_fields_from'        => '',
		);
	}

	/** "2027-01-18 14:20:00" -> "2027-01-18T14:20" für datetime-local. */
	private function toFieldValue( string $dateTime ): string {
		return str_replace( ' ', 'T', substr( $dateTime, 0, 16 ) );
	}

	private function transientKey( int $postId ): string {
		return 'dfk_event_rejected_' . get_current_user_id() . '_' . $postId;
	}
}
