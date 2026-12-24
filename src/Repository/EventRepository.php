<?php

namespace DFK\Events\Repository;

use DFK\Events\Database;
use DFK\Events\Model\Event;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\EventStatus;
use DFK\Events\Plugin;

/**
 * Veranstaltungsdaten und der zugeordnete Veranstalter (Taxonomie dfk_unit).
 */
class EventRepository {

	public function find( int $postId ): ?Event {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}dfk_events WHERE post_id = %d", $postId ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		return $this->toEvent( $row );
	}

	/**
	 * Liest die Veranstaltung und sperrt ihre Zeile bis zum Ende der Transaktion. So werden gleichzeitige
	 * Buchungen derselben Veranstaltung nacheinander abgearbeitet und können nicht überbuchen.
	 */
	public function findForUpdate( int $postId ): ?Event {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}dfk_events WHERE post_id = %d FOR UPDATE", $postId ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		return $this->toEvent( $row );
	}

	/**
	 * Veröffentlichte Veranstaltungen, die noch nicht vorbei sind, nach Beginn sortiert.
	 *
	 * @return Event[]
	 */
	public function upcoming(): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.* FROM {$wpdb->prefix}dfk_events e
				JOIN {$wpdb->posts} p ON p.ID = e.post_id AND p.post_status = 'publish'
				WHERE e.ends_at >= %s
				ORDER BY e.starts_at, e.post_id",
				Database::now()
			),
			ARRAY_A
		);
		return array_map( array( $this, 'toEvent' ), $rows );
	}

	/**
	 * Veranstaltungen für die Übersicht im Backend, ohne Papierkorb: kommende (Ende ab jetzt) aufsteigend,
	 * vergangene absteigend nach Beginn.
	 *
	 * @return array<int, array{event: Event, postStatus: string}>
	 */
	public function forOverview( bool $past ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.*, p.post_status FROM {$wpdb->prefix}dfk_events e
				JOIN {$wpdb->posts} p ON p.ID = e.post_id AND p.post_status NOT IN ('trash', 'auto-draft')
				WHERE " . ( $past ? 'e.ends_at < %s ORDER BY e.starts_at DESC' : 'e.ends_at >= %s ORDER BY e.starts_at' ),
				Database::now()
			),
			ARRAY_A
		);
		return array_map(
			fn( array $row ) => array(
				'event'      => $this->toEvent( $row ),
				'postStatus' => $row['post_status'],
			),
			$rows
		);
	}

	/**
	 * Vorherige und nächste veröffentlichte Veranstaltung nach Beginn.
	 *
	 * @return array{0:int, 1:int} Beitrags-IDs, 0 = keine
	 */
	public function neighbours( Event $event ): array {
		global $wpdb;
		$sql = "SELECT e.post_id FROM {$wpdb->prefix}dfk_events e
			JOIN {$wpdb->posts} p ON p.ID = e.post_id AND p.post_status = 'publish'
			WHERE (e.starts_at %s %%s OR (e.starts_at = %%s AND e.post_id %s %%d))
			ORDER BY e.starts_at %s, e.post_id %s LIMIT 1";

		$previous = $wpdb->get_var( $wpdb->prepare( sprintf( $sql, '<', '<', 'DESC', 'DESC' ), $event->startsAt, $event->startsAt, $event->postId ) );
		$next     = $wpdb->get_var( $wpdb->prepare( sprintf( $sql, '>', '>', 'ASC', 'ASC' ), $event->startsAt, $event->startsAt, $event->postId ) );
		return array( (int) $previous, (int) $next );
	}

	private function toEvent( array $row ): Event {
		return new Event(
			postId: (int) $row['post_id'],
			startsAt: $row['starts_at'],
			endsAt: $row['ends_at'],
			allDay: (bool) $row['all_day'],
			status: EventStatus::from( $row['status'] ),
			format: EventFormat::from( $row['format'] ),
			venueId: null === $row['venue_id'] ? null : (int) $row['venue_id'],
			registrationEnabled: (bool) $row['registration_enabled'],
			registrationClosesAt: $row['registration_closes_at'],
			capacity: null === $row['capacity'] ? null : (int) $row['capacity'],
			maxPerBooking: (int) $row['max_per_booking'],
			allowMembers: (bool) $row['allow_members'],
			allowNonMembers: (bool) $row['allow_non_members'],
			allowMultipleBookings: (bool) $row['allow_multiple_bookings'],
			waitlistEnabled: (bool) $row['waitlist_enabled'],
			showSeats: (bool) $row['show_seats'],
			showMediaNotice: (bool) $row['show_media_notice'],
			isPaid: (bool) $row['is_paid'],
			costAmount: null === $row['cost_amount'] ? null : (float) $row['cost_amount'],
			costNote: (string) $row['cost_note'],
			showCancellation: (bool) $row['show_cancellation'],
			extraFields: json_decode( (string) $row['extra_fields'], true ) ?: array(),
			slotMinutes: null === $row['slot_minutes'] ? null : (int) $row['slot_minutes'],
			slots: json_decode( (string) $row['slots'], true ) ?: array(),
		);
	}

	/** Legt die Zeile an oder ändert sie. Liefert false bei einem Datenbankfehler. */
	public function save( Event $event ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'dfk_events';
		$data  = array(
			'starts_at'               => $event->startsAt,
			'ends_at'                 => $event->endsAt,
			'all_day'                 => (int) $event->allDay,
			'status'                  => $event->status->value,
			'format'                  => $event->format->value,
			'venue_id'                => $event->venueId,
			'registration_enabled'    => (int) $event->registrationEnabled,
			'registration_closes_at'  => $event->registrationClosesAt,
			'capacity'                => $event->capacity,
			'max_per_booking'         => $event->maxPerBooking,
			'allow_members'           => (int) $event->allowMembers,
			'allow_non_members'       => (int) $event->allowNonMembers,
			'allow_multiple_bookings' => (int) $event->allowMultipleBookings,
			'waitlist_enabled'        => (int) $event->waitlistEnabled,
			'show_seats'              => (int) $event->showSeats,
			'show_media_notice'       => (int) $event->showMediaNotice,
			'is_paid'                 => (int) $event->isPaid,
			'cost_amount'             => $event->costAmount,
			'cost_note'               => '' === $event->costNote ? null : $event->costNote,
			'show_cancellation'       => (int) $event->showCancellation,
			'extra_fields'            => $event->extraFields ? wp_json_encode( $event->extraFields, JSON_UNESCAPED_UNICODE ) : null,
			'slot_minutes'            => $event->slotMinutes,
			'slots'                   => $event->slots ? wp_json_encode( $event->slots ) : null,
			'updated_at'              => Database::now(),
		);

		if ( $this->find( $event->postId ) ) {
			return false !== $wpdb->update( $table, $data, array( 'post_id' => $event->postId ) );
		}
		$data['post_id']    = $event->postId;
		$data['created_at'] = $data['updated_at'];
		return false !== $wpdb->insert( $table, $data );
	}

	/**
	 * Titel mit Datum für Auswahllisten im Backend, neueste zuerst, ohne Papierkorb.
	 *
	 * @param bool $withFieldsOnly nur Veranstaltungen mit Zusatzfeldern
	 * @return array<int, string> Beitrags-ID => „Titel (18.01.2027)“
	 */
	public function titles( bool $withFieldsOnly = false, int $exceptPostId = 0 ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.post_id, e.starts_at, p.post_title FROM {$wpdb->prefix}dfk_events e
				JOIN {$wpdb->posts} p ON p.ID = e.post_id
				WHERE ( %d = 0 OR e.extra_fields IS NOT NULL ) AND e.post_id <> %d AND p.post_status <> 'trash'
				ORDER BY e.starts_at DESC",
				(int) $withFieldsOnly,
				$exceptPostId
			),
			ARRAY_A
		);
		$list = array();
		foreach ( $rows as $row ) {
			$list[ (int) $row['post_id'] ] = $row['post_title'] . ' (' . substr( $row['starts_at'], 8, 2 ) . '.' . substr( $row['starts_at'], 5, 2 ) . '.' . substr( $row['starts_at'], 0, 4 ) . ')';
		}
		return $list;
	}

	/**
	 * Veranstaltungen, deren Ende vor $before liegt und deren Anmeldungen noch nicht gelöscht sind.
	 *
	 * @return int[]
	 */
	public function duePurge( string $before ): array {
		global $wpdb;
		return array_map(
			'intval',
			$wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->prefix}dfk_events WHERE ends_at < %s AND purged_at IS NULL", $before ) )
		);
	}

	public function markPurged( int $postId ): void {
		global $wpdb;
		$now = Database::now();
		$wpdb->update( $wpdb->prefix . 'dfk_events', array( 'purged_at' => $now, 'updated_at' => $now ), array( 'post_id' => $postId ) );
	}

	/** Setzt nur updated_at, damit die MV auch Änderungen an Titel und Veröffentlichung bemerkt. */
	public function touch( int $postId ): void {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'dfk_events', array( 'updated_at' => Database::now() ), array( 'post_id' => $postId ) );
	}

	/** Löscht die Veranstaltungsdaten samt Anmeldungen, wenn der Beitrag endgültig gelöscht wird. */
	public function delete( int $postId ): void {
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'dfk_registrations', array( 'event_id' => $postId ) );
		$wpdb->delete( $wpdb->prefix . 'dfk_events', array( 'post_id' => $postId ) );
	}

	/** Ergänzt eine Beitragsabfrage um die Sortierung nach Beginn. */
	public function orderByStart( array $clauses, string $direction ): array {
		global $wpdb;
		$direction = 'ASC' === strtoupper( $direction ) ? 'ASC' : 'DESC';

		$clauses['join']   .= " LEFT JOIN {$wpdb->prefix}dfk_events AS dfk_e ON dfk_e.post_id = {$wpdb->posts}.ID";
		$clauses['orderby'] = "dfk_e.starts_at $direction, {$wpdb->posts}.ID $direction";
		return $clauses;
	}

	/** @return array<int, array{id:int, name:string, type:string, active:bool, mvId:int, email:string}> */
	public function units(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => Plugin::TAXONOMY,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$units = array();
		foreach ( $terms as $term ) {
			$units[ $term->term_id ] = array(
				'id'     => $term->term_id,
				'name'   => $term->name,
				'type'   => (string) get_term_meta( $term->term_id, 'unit_type', true ),
				'active' => '0' !== get_term_meta( $term->term_id, 'active', true ),
				'mvId'   => (int) get_term_meta( $term->term_id, 'mv_veranstalter_id', true ),
				'email'  => (string) get_term_meta( $term->term_id, 'email', true ),
			);
		}
		return $units;
	}

	public function unitIdOf( int $postId ): int {
		$ids = wp_get_object_terms( $postId, Plugin::TAXONOMY, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $ids ) || ! $ids ) {
			return 0;
		}
		return (int) $ids[0];
	}

	public function setUnit( int $postId, int $unitId ): void {
		wp_set_object_terms( $postId, $unitId, Plugin::TAXONOMY );
	}
}
