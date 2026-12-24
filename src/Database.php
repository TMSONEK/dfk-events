<?php

namespace DFK\Events;

defined( 'ABSPATH' ) || exit;

/**
 * Legt die Tabellen an (docs/datenbankschema.md) und hält sie versioniert aktuell.
 */
class Database {

	// 1: Tabellen, 2: Startwerte für Texte und Einstellungen
	private const VERSION = 11;
	private const OPTION  = 'dfk_events_db_version';

	/** Absender der Mails (Captain, 18.12.2026) */
	private const MAIL_FROM = 'events@dfk.eu';

	/** Datenschutzrechtliche Einwilligung (DRE), Text aus dem bisherigen Anmeldeformular; Pflicht für die anmeldende Person (Captain, 18.12.2026) */
	private const CONSENT_TEXT = 'Ich bin damit einverstanden, dass der DFK - Verband für Fach- und Führungskräfte und die verbundene Service Gesellschaft (DFK-Kompetenz GmbH) die von mir mitgeteilten Daten verarbeiten darf, um mir in unregelmäßigen Abständen weitere Informationen zu interessanten Angeboten, Neuigkeiten und Veranstaltungen an die gewählte E-Mail-Adresse zu senden. Meine Daten dürfen für diese Zwecke auch an die Service Gesellschaft des DFK weitergegeben und von dieser verarbeitet werden. Ich kann der Zusendung jederzeit widersprechen indem ich auf den entsprechenden Link in der erhaltenen E-Mail klicke oder eine eMail an mitgliederverwaltung@dfk.eu sende.';

	/** Foto- und Filmhinweis (Text vom DFK, 18.12.2026); erste Zeile = Überschrift, Absätze durch Leerzeilen. */
	private const MEDIA_NOTICE = "Einwilligung zu Foto- und Filmaufnahmen sowie deren Veröffentlichung\n\n"
		. "Wir weisen darauf hin, dass während unserer Veranstaltung Fotos und Filmaufnahmen durch von uns beauftragte und autorisierte Personen oder Dienstleister zur Dokumentation unserer Veranstaltungen (Rechtsgrundlage Art. 6 Abs. 1 lit. f DSGVO) gemacht werden. Die Aufnahmen dienen unserer Öffentlichkeitsarbeit sowie der Nutzung, Veröffentlichung und Verbreitung in Druck-, Digital und Online-Medien, wie z.B. Newslettern, Webseiten, Broschüren, Flyern und sozialen Netzwerken. Es wird in diesem Zusammenhang insbesondere darauf hingewiesen, dass Fotos und Videos im Internet von beliebigen Personen abgerufen werden können. Es kann nicht ausgeschlossen werden, dass solche Personen die Fotos/Videos weiterverwenden oder an andere Personen weitergeben.\n\n"
		. "Mit der Anmeldung zur und Teilnahme an der Veranstaltung willigen Sie ein, dass es dem Veranstalter gestattet ist, auf der Veranstaltung gemachte Fotos, Audio- und/oder Filmbeiträge ohne Einschränkung, auch zu Werbezwecken, genehmigungs- und vergütungsfrei medienübergreifend zu veröffentlichen.\n\n"
		. "Sie haben das Recht, diese Einwilligung jederzeit zu widerrufen. Durch den Widerruf der Einwilligung wird die Rechtmäßigkeit der aufgrund der Einwilligung bis zum Widerruf erfolgten Verarbeitung nicht berührt. Das bedeutet, dass die Einwilligung mit Wirkung für die Zukunft widerrufen werden kann. Ihr Foto/Video wird dann unverzüglich aus dem Internetangebot des DFK entfernt.\n\n"
		. "Ihren Widerruf richten Sie in diesem Fall unter Nennung der Veranstaltung bitte an einladungsmanagement@dfk.eu.";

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

		self::insertDefaultSettings();
		self::createViews(); // Fehler werden protokolliert; die Website funktioniert auch ohne Views
		get_role( 'administrator' )?->add_cap( Plugin::CAPABILITY );
		update_option( self::OPTION, self::VERSION );
	}

	/**
	 * Führt $work in einer Datenbanktransaktion aus. Wirft $work eine Ausnahme,
	 * wird alles zurückgenommen und die Ausnahme weitergereicht.
	 */
	public static function transaction( callable $work ): mixed {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
		try {
			$result = $work();
			$wpdb->query( 'COMMIT' );
			return $result;
		} catch ( \Throwable $error ) {
			$wpdb->query( 'ROLLBACK' );
			throw $error;
		}
	}

	/** Startwerte (ADR 0010, docs/mailtexte.md); vorhandene Werte, z. B. aus dem CRM, bleiben unverändert. */
	private static function insertDefaultSettings(): void {
		global $wpdb;
		$signature = "\n\nMit freundlichen Grüßen\nIhr DFK – Verband für Fach- und Führungskräfte e.V.";

		$defaults = array(
			'mail_from_name'                 => 'DFK – Verband für Fach- und Führungskräfte e.V.',
			'mail_from_address'              => self::MAIL_FROM, // leer = Absender von WordPress
			'contact_email'                  => '',
			'media_notice'                   => self::MEDIA_NOTICE,
			'paid_notice'                    => 'Diese Veranstaltung wird über die DFK-Kompetenz GmbH als Servicegesellschaft des Verbandes abgewickelt.',
			// Vorläufiger Standardsatz, die genauen Stornobedingungen folgen (Issue #2)
			'cancellation_notice'            => 'Bitte beachten Sie: Nach dem Anmeldeschluss ist eine kostenlose Absage oder Stornierung leider nicht mehr möglich. Der Kostenbeitrag wird auch fällig, wenn Sie nach der verbindlichen Anmeldebestätigung absagen oder der Veranstaltung fernbleiben und kein Ersatz für Sie gefunden werden kann.',
			'consent_text'                   => self::CONSENT_TEXT,
			'purge_days'                     => '30',
			'coffeedate_mail_to'             => 'essen@dfk.eu', // Coffeedate-Buchungen gehen nur an den DFK, nicht an die buchende Person
			'mail_coffeedate_subject'        => 'Coffeedate-Anfrage: {termin}',
			'mail_coffeedate_body'           => "Neue Buchung für „{veranstaltung}“\n\nTermin: {termin}\nName: {vorname} {nachname}\nE-Mail: {email}\nTeilnehmerart: {teilnehmerart}\n{angaben}\n\nDie Person hat keine automatische Mail bekommen. Bitte laden Sie sie persönlich ein und schicken Sie den Link zum Coffeedate.",
			'mail_booking_confirmed_subject' => 'Ihre Anmeldung: {veranstaltung} am {datum}',
			'mail_booking_confirmed_body'    => "Guten Tag {vorname} {nachname},\n\nvielen Dank für Ihre Anmeldung. Wir freuen uns, Sie bei folgender Veranstaltung begrüßen zu dürfen:\n\n{veranstaltung}\n{datum}, {uhrzeit}\n{ort}\nVeranstalter: {veranstalter}{kostenbeitrag}\n\nAngemeldete Personen:\n{teilnehmerliste}\n\nAlle Informationen zur Veranstaltung: {link}\n\nFalls Sie oder eine der angemeldeten Personen nicht teilnehmen können, geben Sie uns bitte kurz Bescheid: {kontakt}" . $signature,
			'mail_booking_waitlist_subject'  => 'Warteliste: {veranstaltung} am {datum}',
			'mail_booking_waitlist_body'     => "Guten Tag {vorname} {nachname},\n\nvielen Dank für Ihr Interesse. Die Veranstaltung ist derzeit ausgebucht. Wir haben Ihre Anmeldung daher auf die Warteliste gesetzt:\n\n{veranstaltung}\n{datum}, {uhrzeit}\n{ort}\n\nPersonen auf der Warteliste:\n{teilnehmerliste}\n\nSobald ein Platz frei wird, melden wir uns bei Ihnen. Verbindlich ist Ihre Anmeldung erst, wenn wir Ihnen den Platz bestätigt haben." . $signature,
			'mail_cancelled_subject'         => 'Stornierung: {veranstaltung} am {datum}',
			'mail_cancelled_body'            => "Guten Tag {vorname} {nachname},\n\nwir bestätigen die Stornierung Ihrer Anmeldung bzw. einzelner Personen für:\n\n{veranstaltung}\n{datum}, {uhrzeit}\n\nAktueller Stand Ihrer Buchung:\n{teilnehmerliste}\n\nBei Fragen erreichen Sie uns unter {kontakt}." . $signature,
			'mail_changed_subject'           => 'Änderung Ihrer Anmeldung: {veranstaltung} am {datum}',
			'mail_changed_body'              => "Guten Tag {vorname} {nachname},\n\nan Ihrer Anmeldung hat sich etwas geändert:\n\n{veranstaltung}\n{datum}, {uhrzeit}\n{ort}\n\nAktueller Stand Ihrer Buchung:\n{teilnehmerliste}\n\nAlle Informationen zur Veranstaltung: {link}\n\nBei Fragen erreichen Sie uns unter {kontakt}." . $signature,
		);

		foreach ( $defaults as $key => $value ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$wpdb->prefix}dfk_settings (setting_key, value, updated_at) VALUES (%s, %s, %s)",
					$key,
					$value,
					self::now()
				)
			);
		}

		// Version 10: Kostenbeitrag in die Bestätigung, auch in schon gespeicherte (ggf. angepasste) Texte
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}dfk_settings SET value = REPLACE(value, %s, %s), updated_at = %s WHERE setting_key = 'mail_booking_confirmed_body' AND value NOT LIKE %s",
				'Veranstalter: {veranstalter}',
				'Veranstalter: {veranstalter}{kostenbeitrag}',
				self::now(),
				'%{kostenbeitrag}%'
			)
		);

		// Versionen 3 und 4: Foto-Hinweis und Absender waren in Version 2 leer angelegt worden.
		foreach ( array( 'media_notice' => self::MEDIA_NOTICE, 'mail_from_address' => self::MAIL_FROM ) as $key => $value ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}dfk_settings SET value = %s, updated_at = %s WHERE setting_key = %s AND value = ''",
					$value,
					self::now(),
					$key
				)
			);
		}
	}

	/** Aktuelle deutsche Ortszeit, unabhängig von der Zeitzone in den WordPress-Einstellungen. */
	public static function now(): string {
		return ( new \DateTimeImmutable( 'now', new \DateTimeZone( 'Europe/Berlin' ) ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Views für die MV (docs/datenbankschema.md Abschnitt 4). Die MV liest nur diese Views; bei
	 * Änderungen an der Spaltenform kommt eine neue Version (_v2), die alte bleibt bis zur Umstellung.
	 * Liefert false, wenn eine View nicht angelegt werden konnte (z. B. fehlendes Recht CREATE VIEW).
	 */
	private static function createViews(): bool {
		global $wpdb;
		$p = $wpdb->prefix;

		$views = array(
			"{$p}dfk_mv_orte_v1" => "SELECT v.id AS OrtID, v.name AS Name, v.street AS Strasse, v.postal_code AS PLZ, v.city AS Stadt,
				v.lat AS Lat, v.lng AS Lng, v.updated_at AS LastUpdate
				FROM {$p}dfk_venues v",

			"{$p}dfk_mv_veranstaltungen_v1" => "SELECT e.post_id AS VeranstaltungID, p.post_title AS Titel,
				CAST(um.meta_value AS UNSIGNED) AS VeranstalterInterneID, t.name AS Veranstalter,
				e.starts_at AS Startdatum, e.ends_at AS Enddatum, e.registration_closes_at AS Anmeldeschluss,
				e.format AS Format, e.venue_id AS OrtID, v.name AS Ort, v.postal_code AS PLZ, v.city AS Stadt,
				e.status AS Status, e.capacity AS MaxTeilnehmer, (p.post_status = 'publish') AS Veroeffentlicht,
				e.updated_at AS LastUpdate, e.cost_amount AS Kostenbeitrag, e.cost_note AS KostenErgaenzung, e.is_paid AS UeberKompetenz
				FROM {$p}dfk_events e
				JOIN {$wpdb->posts} p ON p.ID = e.post_id
				LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = e.post_id
					AND tr.term_taxonomy_id IN (SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'dfk_unit')
				LEFT JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				LEFT JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				LEFT JOIN {$wpdb->termmeta} um ON um.term_id = t.term_id AND um.meta_key = 'mv_veranstalter_id'
				LEFT JOIN {$p}dfk_venues v ON v.id = e.venue_id
				WHERE p.post_status <> 'trash'",

			// DRE: Zeitpunkt der datenschutzrechtlichen Einwilligung, NULL = keine. Termin: nur bei Coffeedates
			"{$p}dfk_mv_anmeldungen_v1" => "SELECT r.id AS AnmeldungID, r.event_id AS VeranstaltungID, r.booking_id AS BuchungID,
				IF(r.is_booker = 1, 'H', 'B') AS GastStatus,
				r.first_name AS Vorname, r.last_name AS Nachname, r.email AS EMail,
				IF(r.attendee_type = 'member', 'Mitglied', 'Nichtmitglied') AS TeilnehmerartAngabe,
				r.mv_member_no AS MitgliedNr, r.mv_status AS MVStatus, r.mv_updated_at AS MVGeprueftAm,
				CASE r.status WHEN 'active' THEN 'aktiv' WHEN 'cancelled' THEN 'storniert' ELSE 'nimmt_nicht_teil' END AS Status,
				r.waitlist AS Warteliste,
				CAST(JSON_UNQUOTE(JSON_EXTRACT(r.extra_values, '$._dre')) AS DATETIME) AS DRE,
				JSON_REMOVE(r.extra_values, '$._dre') AS Zusatzangaben,
				r.created_at AS Anmeldedatum, r.updated_at AS LastUpdate, r.slot_starts_at AS Termin
				FROM {$p}dfk_registrations r",

			// Zusatzangaben als Zeilen: Felddefinition der Veranstaltung mal Werte der Anmeldung
			"{$p}dfk_mv_zusatzangaben_v1" => "SELECT r.id AS AnmeldungID, f.field_key AS Feld, f.label AS Bezeichnung,
				JSON_UNQUOTE(JSON_EXTRACT(r.extra_values, CONCAT('$.\"', f.field_key, '\"'))) AS Wert
				FROM {$p}dfk_registrations r
				JOIN {$p}dfk_events e ON e.post_id = r.event_id
				JOIN JSON_TABLE(e.extra_fields, '$[*]' COLUMNS (field_key VARCHAR(64) PATH '$.key', label VARCHAR(200) PATH '$.label')) f
				WHERE JSON_EXTRACT(r.extra_values, CONCAT('$.\"', f.field_key, '\"')) IS NOT NULL",
		);

		$ok = true;
		foreach ( $views as $name => $select ) {
			if ( false === $wpdb->query( "CREATE OR REPLACE VIEW $name AS $select" ) ) {
				error_log( 'DFK Events: View ' . $name . ' konnte nicht angelegt werden: ' . $wpdb->last_error );
				$ok = false;
			}
		}
		return $ok;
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
			show_seats tinyint(1) NOT NULL DEFAULT 1,
			show_media_notice tinyint(1) NOT NULL DEFAULT 1,
			is_paid tinyint(1) NOT NULL DEFAULT 0,
			cost_amount decimal(8,2) NULL,
			cost_note varchar(200) NULL,
			show_cancellation tinyint(1) NOT NULL DEFAULT 0,
			extra_fields json NULL,
			slot_minutes smallint(5) unsigned NULL,
			slots json NULL,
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
			slot_starts_at datetime NULL,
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
