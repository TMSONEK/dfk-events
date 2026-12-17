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
	private const UNIT_TYPES = array(
		'dfk'            => 'DFK',
		'regionalgruppe' => 'Regionalgruppe',
		'netzwerk'       => 'Netzwerk',
		'kooperation'    => 'Kooperation',
	);

	public function __construct(
		private VenueRepository $venues,
		private EventRepository $events,
		private GeoService $geo,
	) {}

	public function register(): void {
		$taxonomy = Plugin::TAXONOMY;

		add_action( 'admin_menu', array( $this, 'addVenuePage' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'saveVenue' ) );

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

		$input = $result['input'] ?? null; // nach einem Fehler: die abgelehnten Eingaben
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

		$raw   = wp_unslash( (array) ( $_POST['venue'] ?? array() ) );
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
			$this->finishVenue( $input['id'], array( 'errors' => $errors, 'input' => $input ) );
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
		if ( ! $this->venues->save( $venue ) ) {
			$this->finishVenue( $input['id'], array( 'errors' => array( 'Der Ort konnte nicht in die Datenbank geschrieben werden.' ), 'input' => $input ) );
		}
		if ( null === $venue->lat ) {
			$this->finishVenue( 0, array( 'warning' => 'Der Ort ist gespeichert, aber ohne Koordinaten: Die Adresse wurde nicht gefunden. Bitte Adresse prüfen oder Koordinaten von Hand eintragen.' ) );
		}
		$this->finishVenue( 0, array( 'success' => 'Der Ort ist gespeichert.' ) );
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
