<?php

namespace DFK\Events;

defined( 'ABSPATH' ) || exit;

/**
 * Legt die Tabellen an (docs/datenbankschema.md) und hält sie versioniert aktuell.
 */
class Database {

	private const VERSION = 1;
	private const OPTION  = 'dfk_events_db_version';

	public static function migrate(): void {
		if ( (int) get_option( self::OPTION ) >= self::VERSION ) {
			return;
		}

		self::createTables();

		$missing = self::missingTables();
		if ( $missing ) {
			// Version nicht hochsetzen, damit der nächste Aufruf es erneut versucht.
			error_log( 'DFK Events: Tabellen konnten nicht angelegt werden: ' . implode( ', ', $missing ) );
			return;
		}

		get_role( 'administrator' )?->add_cap( Plugin::CAPABILITY );
		update_option( self::OPTION, self::VERSION );
	}

	/** Aktuelle deutsche Ortszeit, unabhängig von der Zeitzone in den WordPress-Einstellungen. */
	public static function now(): string {
		return ( new \DateTimeImmutable( 'now', new \DateTimeZone( 'Europe/Berlin' ) ) )->format( 'Y-m-d H:i:s' );
	}

	private static function missingTables(): array {
		global $wpdb;

		$missing = array();
		foreach ( array( 'dfk_events', 'dfk_venues', 'dfk_registrations', 'dfk_settings' ) as $name ) {
			$table = $wpdb->prefix . $name;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
				$missing[] = $table;
			}
		}
		return $missing;
	}

	private static function createTables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$p       = $wpdb->prefix;
		$options = 'ENGINE=InnoDB ' . $wpdb->get_charset_collate();

		// dbDelta braucht genau diese Schreibweise: eine Spalte je Zeile, zwei Leerzeichen nach PRIMARY KEY.
		dbDelta(
			"CREATE TABLE {$p}dfk_events (
			post_id bigint(20) unsigned NOT NULL,
			starts_at datetime NOT NULL,
			ends_at datetime NOT NULL,
			all_day tinyint(1) NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'scheduled',
			format varchar(10) NOT NULL DEFAULT 'onsite',
			venue_id bigint(20) unsigned NULL,
			registration_enabled tinyint(1) NOT NULL DEFAULT 1,
			registration_closes_at datetime NULL,
			capacity int(10) unsigned NULL,
			max_per_booking smallint(5) unsigned NOT NULL DEFAULT 5,
			allow_members tinyint(1) NOT NULL DEFAULT 1,
			allow_non_members tinyint(1) NOT NULL DEFAULT 1,
			allow_multiple_bookings tinyint(1) NOT NULL DEFAULT 0,
			waitlist_enabled tinyint(1) NOT NULL DEFAULT 1,
			show_media_notice tinyint(1) NOT NULL DEFAULT 1,
			extra_fields json NULL,
			purged_at datetime NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (post_id),
			KEY starts_at (starts_at)
			) $options;"
		);

		dbDelta(
			"CREATE TABLE {$p}dfk_venues (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL,
			street varchar(255) NULL,
			postal_code varchar(5) NULL,
			city varchar(255) NULL,
			lat decimal(9,6) NULL,
			lng decimal(9,6) NULL,
			directions text NULL,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id)
			) $options;"
		);

		// Startwert 1.000.000: keine Kollision mit alten TEC-IDs in der MV (Schema S4).
		dbDelta(
			"CREATE TABLE {$p}dfk_registrations (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			booking_id bigint(20) unsigned NOT NULL,
			is_booker tinyint(1) NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NULL,
			first_name varchar(100) NOT NULL,
			last_name varchar(100) NOT NULL,
			email varchar(254) NOT NULL,
			attendee_type varchar(20) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			waitlist tinyint(1) NOT NULL DEFAULT 0,
			extra_values json NULL,
			mv_member_no int(10) unsigned NULL,
			mv_status varchar(30) NULL,
			mv_updated_at datetime NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY event_status (event_id,status,waitlist),
			KEY booking_id (booking_id),
			KEY event_email (event_id,email),
			KEY updated_at (updated_at)
			) AUTO_INCREMENT=1000000 $options;"
		);

		dbDelta(
			"CREATE TABLE {$p}dfk_settings (
			setting_key varchar(64) NOT NULL,
			value text NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (setting_key)
			) $options;"
		);
	}
}
