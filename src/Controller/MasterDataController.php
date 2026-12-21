<?php

namespace DFK\Events\Controller;

use DFK\Events\Model\Venue;
use DFK\Events\Plugin;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\VenueRepository;
use DFK\Events\Service\GeoService;

defined( 'ABSPATH' ) || exit;

/**
 * Stammdaten im WP-Admin: Veranstaltungsorte (eigene Seite) und Veranstalter (Felder an der Taxonomie).
 */
class MasterDataController {

	private const PAGE       = 'dfk-venues';
	private const ACTION     = 'dfk_save_venue';
	public const UNIT_TYPES  = array(
		'dfk'            => 'DFK',
		'regionalgruppe' => 'Regionalgruppe',
		'netzwerk'       => 'Netzwerk',
		'kooperation'    => 'Kooperation',
	);

	/** Anlegen direkt in der Maske der Veranstaltung (per JavaScript). */
	public const QUICK_VENUE = 'dfk_quick_venue';
	public const QUICK_UNIT  = 'dfk_quick_unit';

	public function __construct(
		private VenueRepository $venues,
		private EventRepository $events,
		private GeoService $geo,
	) {}

	public function register(): void {
		$taxonomy = Plugin::TAXONOMY;

		add_action( 'admin_menu', array( $this, 'addVenuePage' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'saveVenue' ) );
		add_action( 'wp_ajax_' . self::QUICK_VENUE, array( $this, 'quickAddVenue' ) );
		add_action( 'wp_ajax_' . self::QUICK_UNIT, array( $this, 'quickAddUnit' ) );

		add_action( "{$taxonomy}_add_form_fields", array( $this, 'renderUnitFields' ) );
		add_action( "{$taxonomy}_edit_form_fields", array( $this, 'renderUnitFields' ) );
		add_filter( 'pre_insert_term', array( $this, 'checkNewUnit' ), 10, 2 );
		add_action( "created_$taxonomy", array( $this, 'saveUnit' ) );
		add_action( "edited_$taxonomy", array( $this, 'saveUnit' ) );
		add_filter( "manage_edit-{$taxonomy}_columns", array( $this, 'unitColumns' ) );
		add_filter( "manage_{$taxonomy}_custom_column", array( $this, 'unitColumnContent' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'showUnitErrors' ) );
	}

	// ---- Veranstaltungsorte ----

	public function addVenuePage(): void {
		add_submenu_page( 'edit.php?post_type=' . Plugin::POST_TYPE, 'Veranstaltungsorte', 'Orte', Plugin::CAPABILITY, self::PAGE, array( $this, 'renderVenuePage' ) );
	}

	public function renderVenuePage(): void {
		// Diese Variablen verwendet das Template.
		$venues  = $this->venues->all();
		$pageUrl = $this->venuePageUrl();
		$action  = self::ACTION;
		$result  = get_transient( $this->transientKey( 'venue' ) );
		delete_transient( $this->transientKey( 'venue' ) );

		$input = isset( $result['errors'] ) ? $result['input'] : null; // nach einem Fehler: die abgelehnten Eingaben
		if ( ! $input ) {
			$venue = $this->venues->find( (int) ( $_GET['venue'] ?? 0 ) ) ?? new Venue( 0, '' );
			$input = array(
				'id'          => $venue->id,
				'name'        => $venue->name,
				'street'      => $venue->street,
				'postal_code' => $venue->postalCode,
				'city'        => $venue->city,
				'lat'         => str_replace( '.', ',', (string) $venue->lat ),
				'lng'         => str_replace( '.', ',', (string) $venue->lng ),
				'directions'  => $venue->directions,
				'is_active'   => $venue->isActive,
			);
		}
		require dirname( __DIR__, 2 ) . '/templates/admin/venues.php';
	}

	public function saveVenue(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( Plugin::CAPABILITY ) ) {
			wp_die( 'Keine Berechtigung.', '', array( 'response' => 403 ) );
		}

		$result = $this->storeVenue( wp_unslash( (array) ( $_POST['venue'] ?? array() ) ) );
		// Nach einem Fehler bleibt der bearbeitete Ort geöffnet.
		$this->finishVenue( isset( $result['errors'] ) ? $result['input']['id'] : 0, $result );
	}

	/** Neuer Ort aus der Maske der Veranstaltung. */
	public function quickAddVenue(): void {
		$this->checkQuickAdd( self::QUICK_VENUE );
		$raw    = wp_unslash( (array) ( $_POST['venue'] ?? array() ) );
		$result = $this->storeVenue( array_merge( $raw, array( 'id' => 0, 'is_active' => 'on' ) ) );
		if ( isset( $result['errors'] ) ) {
			wp_send_json_error( implode( ' ', $result['errors'] ) );
		}
		wp_send_json_success(
			array(
				'id'      => $result['id'],
				'label'   => $result['input']['name'] . ', ' . $result['input']['city'],
				'message' => $result['warning'] ?? $result['success'],
			)
		);
	}

	private function checkQuickAdd( string $action ): void {
		if ( ! check_ajax_referer( $action, false, false ) || ! current_user_can( Plugin::CAPABILITY ) ) {
			wp_send_json_error( 'Keine Berechtigung oder die Sitzung ist abgelaufen. Bitte die Veranstaltung als Entwurf speichern und erneut versuchen.', 403 );
		}
	}

	/**
	 * Prüft und speichert einen Ort.
	 *
	 * @return array input und errors, oder input, id und success bzw. warning
	 */
	private function storeVenue( array $raw ): array {
		$input = array(
			'id'         => (int) ( $raw['id'] ?? 0 ),
			'directions' => sanitize_textarea_field( $raw['directions'] ?? '' ),
			'is_active'  => isset( $raw['is_active'] ),
		);
		foreach ( array( 'name', 'street', 'postal_code', 'city', 'lat', 'lng' ) as $field ) {
			$input[ $field ] = sanitize_text_field( $raw[ $field ] ?? '' );
		}

		$stored = $this->venues->find( $input['id'] );
		$errors = $this->checkVenue( $input );
		if ( $input['id'] > 0 && ! $stored ) {
			$errors[] = 'Der Ort existiert nicht mehr.';
		}
		if ( $errors ) {
			return array( 'errors' => $errors, 'input' => $input );
		}

		$venue = $this->geo->complete(
			new Venue(
				id: $input['id'],
				name: $input['name'],
				street: $input['street'],
				postalCode: $input['postal_code'],
				city: $input['city'],
				lat: $this->toCoordinate( $input['lat'] ),
				lng: $this->toCoordinate( $input['lng'] ),
				directions: $input['directions'],
				isActive: $input['is_active'],
			),
			$stored
		);
		$id = $this->venues->save( $venue );
		if ( ! $id ) {
			return array( 'errors' => array( 'Der Ort konnte nicht in die Datenbank geschrieben werden.' ), 'input' => $input );
		}
		if ( null === $venue->lat ) {
			return array( 'id' => $id, 'input' => $input, 'warning' => 'Der Ort ist gespeichert, aber ohne Koordinaten: Die Adresse wurde nicht gefunden. Bitte unter „Orte“ die Adresse prüfen oder Koordinaten von Hand eintragen.' );
		}
		return array( 'id' => $id, 'input' => $input, 'success' => 'Der Ort ist gespeichert.' );
	}

	/** @return string[] */
	private function checkVenue( array $input ): array {
		$errors = array();
		if ( '' === $input['name'] ) {
			$errors[] = 'Bitte einen Namen angeben.';
		}
		if ( '' === $input['city'] ) {
			$errors[] = 'Bitte einen Ort angeben.';
		}
		if ( '' !== $input['postal_code'] && ! preg_match( '/^\d{5}$/', $input['postal_code'] ) ) {
			$errors[] = 'Die Postleitzahl muss fünf Ziffern haben.';
		}

		$lat = $this->toCoordinate( $input['lat'] );
		$lng = $this->toCoordinate( $input['lng'] );
		if ( '' !== $input['lat'] || '' !== $input['lng'] ) {
			// Alle Veranstaltungsorte liegen in Deutschland (ADR 0006). Das fängt auch vertauschte Werte ab.
			if ( null === $lat || null === $lng || $lat < 47 || $lat > 55.2 || $lng < 5.8 || $lng > 15.1 ) {
				$errors[] = 'Die Koordinaten liegen nicht in Deutschland (Breite 47 bis 55, Länge 6 bis 15). Für die automatische Ermittlung beide Felder leeren.';
			}
		}
		return $errors;
	}

	private function toCoordinate( string $value ): ?float {
		$value = str_replace( ',', '.', $value );
		if ( ! is_numeric( $value ) ) {
			return null;
		}
		return round( (float) $value, 6 );
	}

	private function finishVenue( int $venueId, array $result ): never {
		set_transient( $this->transientKey( 'venue' ), $result, 5 * MINUTE_IN_SECONDS );
		$url = $this->venuePageUrl();
		if ( $venueId > 0 ) {
			$url = add_query_arg( 'venue', $venueId, $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	private function venuePageUrl(): string {
		return admin_url( 'edit.php?post_type=' . Plugin::POST_TYPE . '&page=' . self::PAGE );
	}

	// ---- Veranstalter ----

	/** @param \WP_Term|string $term Term beim Bearbeiten, Name der Taxonomie beim Anlegen */
	public function renderUnitFields( $term ): void {
		// Diese Variablen verwendet das Template.
		$isEdit = $term instanceof \WP_Term;
		$types  = self::UNIT_TYPES;
		$unit   = array( 'type' => 'regionalgruppe', 'active' => true, 'mvId' => 0, 'email' => '' );
		if ( $isEdit ) {
			$unit = $this->events->units()[ $term->term_id ];
		}
		require dirname( __DIR__, 2 ) . '/templates/admin/unit-fields.php';
	}

	/** Lehnt einen neuen Veranstalter mit ungültigen Angaben ab; WordPress zeigt die Meldung an. */
	public function checkNewUnit( $term, string $taxonomy ) {
		if ( Plugin::TAXONOMY !== $taxonomy || ! $this->isUnitSubmitted() ) {
			return $term;
		}
		$errors = $this->checkUnit( 0, $this->readUnit() );
		if ( $errors ) {
			return new \WP_Error( 'dfk_unit', implode( ' ', $errors ) );
		}
		return $term;
	}

	/** Neuer Veranstalter aus der Maske der Veranstaltung. Prüfen und Speichern der Angaben laufen über checkNewUnit() und saveUnit(). */
	public function quickAddUnit(): void {
		$this->checkQuickAdd( self::QUICK_UNIT );
		if ( ! $this->isUnitSubmitted() ) {
			wp_send_json_error( 'Es fehlen Angaben zum Veranstalter.' );
		}
		$name = sanitize_text_field( $_POST['unit_name'] ?? '' ); // wp_insert_term() entfernt die Schrägstriche selbst
		if ( '' === $name ) {
			wp_send_json_error( 'Bitte einen Namen angeben.' );
		}
		$term = wp_insert_term( $name, Plugin::TAXONOMY );
		if ( is_wp_error( $term ) ) {
			wp_send_json_error( 'term_exists' === $term->get_error_code() ? 'Diesen Veranstalter gibt es schon.' : $term->get_error_message() );
		}
		wp_send_json_success(
			array(
				'id'      => $term['term_id'],
				'label'   => wp_unslash( $name ),
				'message' => 'Der Veranstalter ist gespeichert.',
			)
		);
	}

	public function saveUnit( int $termId ): void {
		// Den Nonce hat WordPress bereits geprüft, bevor es den Term gespeichert hat.
		if ( ! $this->isUnitSubmitted() ) {
			return;
		}
		$unit   = $this->readUnit();
		$errors = $this->checkUnit( $termId, $unit );
		if ( $errors ) {
			set_transient( $this->transientKey( 'unit' ), $errors, 5 * MINUTE_IN_SECONDS );
			return;
		}
		update_term_meta( $termId, 'mv_veranstalter_id', (int) $unit['mvId'] );
		update_term_meta( $termId, 'unit_type', $unit['type'] );
		update_term_meta( $termId, 'active', $unit['active'] ? '1' : '0' );
		update_term_meta( $termId, 'email', $unit['email'] );
	}

	public function showUnitErrors(): void {
		if ( Plugin::TAXONOMY !== get_current_screen()->taxonomy ) {
			return;
		}
		$errors = get_transient( $this->transientKey( 'unit' ) );
		if ( $errors ) {
			delete_transient( $this->transientKey( 'unit' ) );
			echo '<div class="notice notice-error"><p><strong>Typ, MV-Nummer, E-Mail und „aktiv“ wurden nicht geändert:</strong> ' . esc_html( implode( ' ', $errors ) ) . '</p></div>';
		}
	}

	public function unitColumns( array $columns ): array {
		return array(
			'cb'         => $columns['cb'] ?? '',
			'name'       => 'Name',
			'dfk_type'   => 'Typ',
			'dfk_mv_id'  => 'MV-Nummer',
			'dfk_email'  => 'E-Mail',
			'dfk_active' => 'Aktiv',
			'posts'      => 'Veranstaltungen',
		);
	}

	public function unitColumnContent( string $content, string $column, int $termId ): string {
		$unit = $this->events->units()[ $termId ] ?? null;
		if ( ! $unit ) {
			return $content;
		}
		return match ( $column ) {
			'dfk_type'   => esc_html( self::UNIT_TYPES[ $unit['type'] ] ?? '' ),
			'dfk_mv_id'  => esc_html( (string) $unit['mvId'] ),
			'dfk_email'  => esc_html( $unit['email'] ),
			'dfk_active' => $unit['active'] ? 'Ja' : 'Nein',
			default      => $content,
		};
	}

	private function isUnitSubmitted(): bool {
		return isset( $_POST['dfk_unit'] ) && is_array( $_POST['dfk_unit'] ) && current_user_can( Plugin::CAPABILITY );
	}

	private function readUnit(): array {
		$raw = wp_unslash( $_POST['dfk_unit'] );
		return array(
			'mvId'   => sanitize_text_field( $raw['mv_id'] ?? '' ),
			'type'   => sanitize_key( $raw['type'] ?? '' ),
			'email'  => sanitize_text_field( $raw['email'] ?? '' ),
			'active' => isset( $raw['active'] ),
		);
	}

	/** @return string[] */
	private function checkUnit( int $termId, array $unit ): array {
		$errors = array();
		if ( ! isset( self::UNIT_TYPES[ $unit['type'] ] ) ) {
			$errors[] = 'Bitte einen Typ wählen.';
		}
		if ( '' !== $unit['email'] && ! is_email( $unit['email'] ) ) {
			$errors[] = 'Die E-Mail-Adresse ist ungültig.';
		}
		if ( ! ctype_digit( $unit['mvId'] ) || (int) $unit['mvId'] < 1 ) {
			$errors[] = 'Bitte die MV-Nummer (InterneID aus T_Veranstalter) angeben.';
			return $errors;
		}
		foreach ( $this->events->units() as $other ) {
			if ( $other['mvId'] === (int) $unit['mvId'] && $other['id'] !== $termId ) {
				$errors[] = 'Die MV-Nummer gehört schon zu „' . $other['name'] . '“.';
			}
		}
		return $errors;
	}

	private function transientKey( string $name ): string {
		return 'dfk_events_' . $name . '_' . get_current_user_id();
	}
}
