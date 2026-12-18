<?php

namespace DFK\Events;

use DFK\Events\Controller\BookingController;
use DFK\Events\Controller\EventAdminController;
use DFK\Events\Controller\FrontendController;
use DFK\Events\Controller\MasterDataController;
use DFK\Events\Controller\RegistrationAdminController;
use DFK\Events\Controller\RestController;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\SettingsRepository;
use DFK\Events\Repository\VenueRepository;
use DFK\Events\Service\BookingService;
use DFK\Events\Service\EventService;
use DFK\Events\Service\GeoService;
use DFK\Events\Service\MailService;
use DFK\Events\Service\PurgeService;
use DFK\Events\Service\RegistrationService;

defined( 'ABSPATH' ) || exit;

/**
 * Einstiegspunkt: erzeugt die Objekte und meldet die WordPress-Hooks an.
 */
class Plugin {

	public const POST_TYPE  = 'dfk_event';
	public const TAXONOMY   = 'dfk_unit';
	public const CAPABILITY = 'manage_dfk_events'; // hat nur die Rolle Administrator

	// Hochzählen, wenn sich Adressen ändern (z. B. Slug); dann werden die Permalinks einmal neu geschrieben.
	private const REWRITE_VERSION = 2;

	public function register(): void {
		add_action( 'init', array( $this, 'registerTypes' ) );
		add_action( 'init', array( $this, 'refreshRewriteRules' ), 20 );
		add_action( 'after_setup_theme', array( $this, 'enableThumbnails' ), 100 );

		// Nach einem Update per Upload läuft kein Aktivierungs-Hook, daher bei jedem Aufruf prüfen
		// (kostet nur den Blick in eine ohnehin geladene Option).
		add_action( 'init', array( Database::class, 'migrate' ), 5 );

		$events        = new EventRepository();
		$venues        = new VenueRepository();
		$registrations = new RegistrationRepository();
		$settings      = new SettingsRepository();
		$service       = new EventService( $events, $venues, $registrations );
		$mail          = new MailService( $settings, $registrations, $events, $venues );

		( new EventAdminController( $service, $events, $venues, $registrations ) )->register();
		( new MasterDataController( $venues, $events, new GeoService() ) )->register();
		( new RegistrationAdminController( new RegistrationService( $events, $registrations, $mail ), $events, $registrations, $service, $venues ) )->register();

		( new RestController( $service, $events, $venues, $registrations ) )->register();

		// Tägliche Bereinigung der Anmeldungen (ADR 0005)
		$purge = new PurgeService( $events, $registrations, $settings );
		add_action( PurgeService::HOOK, array( $purge, 'run' ) );
		add_action( 'init', array( $this, 'scheduleCron' ) );

		$booking = new BookingController( new BookingService( $service, $events, $registrations, $mail ), $settings );
		$booking->register();
		( new FrontendController( $service, $events, $venues, $registrations, $settings, $booking ) )->register();
	}

	/** Beitragsbilder für Veranstaltungen, auch wenn das Theme sie nur für bestimmte Typen erlaubt. */
	public function enableThumbnails(): void {
		$support = get_theme_support( 'post-thumbnails' );
		if ( true === $support ) {
			return;
		}
		$types = array( self::POST_TYPE );
		if ( is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ) {
			$types = array_merge( $support[0], $types );
		}
		add_theme_support( 'post-thumbnails', $types );
	}

	public function refreshRewriteRules(): void {
		if ( (int) get_option( 'dfk_events_rewrite_version' ) !== self::REWRITE_VERSION ) {
			flush_rewrite_rules();
			update_option( 'dfk_events_rewrite_version', self::REWRITE_VERSION );
		}
	}

	/** Plant die tägliche Bereinigung ein, falls noch nicht geschehen (auch nach Update per Upload). */
	public function scheduleCron(): void {
		if ( ! wp_next_scheduled( PurgeService::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', PurgeService::HOOK );
		}
	}

	public function deactivate(): void {
		wp_clear_scheduled_hook( PurgeService::HOOK );
		flush_rewrite_rules();
	}

	public function activate(): void {
		Database::migrate();
		$this->registerTypes();
		flush_rewrite_rules();
	}

	public function registerTypes(): void {
		$cap = self::CAPABILITY;

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => 'Veranstaltungen',
					'singular_name'      => 'Veranstaltung',
					'menu_name'          => 'DFK Events',
					'all_items'          => 'Veranstaltungen',
					'add_new'            => 'Neue Veranstaltung',
					'add_new_item'       => 'Neue Veranstaltung',
					'edit_item'          => 'Veranstaltung bearbeiten',
					'view_item'          => 'Veranstaltung ansehen',
					'search_items'       => 'Veranstaltungen suchen',
					'not_found'          => 'Keine Veranstaltungen gefunden.',
					'not_found_in_trash' => 'Keine Veranstaltungen im Papierkorb.',
				),
				'public'       => true,
				'has_archive'  => true, // Übersicht unter /<Slug>/
				'menu_icon'    => 'dashicons-calendar-alt',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'rewrite'      => array(
					'slug'       => DFK_EVENTS_SLUG,
					'with_front' => false,
				),
				'show_in_rest' => false, // klassischer Editor mit Metabox
				'map_meta_cap' => true,
				'capabilities' => array(
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'create_posts'           => $cap,
				),
			)
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'          => 'Veranstalter',
					'singular_name' => 'Veranstalter',
					'menu_name'     => 'Veranstalter',
					'all_items'     => 'Alle Veranstalter',
					'edit_item'     => 'Veranstalter bearbeiten',
					'update_item'   => 'Veranstalter speichern',
					'add_new_item'  => 'Neuer Veranstalter',
					'search_items'  => 'Veranstalter suchen',
					'not_found'     => 'Keine Veranstalter gefunden.',
					'back_to_items' => 'Zurück zu den Veranstaltern',
				),
				'public'             => false,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'show_in_quick_edit' => false,
				'meta_box_cb'        => false, // Auswahl steht in der eigenen Metabox
				'rewrite'            => false,
				'capabilities'       => array(
					'manage_terms' => $cap,
					'edit_terms'   => $cap,
					'delete_terms' => 'do_not_allow', // statt Löschen: inaktiv setzen
					'assign_terms' => $cap,
				),
			)
		);
	}
}
