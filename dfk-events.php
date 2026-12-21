<?php
/**
 * Plugin Name: DFK Events
 * Description: Veranstaltungen, Anmeldungen und Wartelisten des DFK.
 * Version: 0.1.0
 * Requires PHP: 8.1
 * Author: SONEK
 */

defined( 'ABSPATH' ) || exit;

// Endgültige Adresse der Veranstaltungen (Captain, 21.12.2026). /event/ gehört The Events Calendar.
const DFK_EVENTS_SLUG = 'dfk-event';

// Autoloader: DFK\Events\Service\EventService -> src/Service/EventService.php
spl_autoload_register(
	function ( string $class ): void {
		$prefix = 'DFK\\Events\\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);

$dfk_events_plugin = new DFK\Events\Plugin();
$dfk_events_plugin->register();

register_activation_hook( __FILE__, array( $dfk_events_plugin, 'activate' ) );
register_deactivation_hook( __FILE__, array( $dfk_events_plugin, 'deactivate' ) );
