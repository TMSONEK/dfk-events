<?php

namespace DFK\Events\Repository;

/**
 * Texte und Einstellungen aus dfk_settings, gepflegt über das CRM (ADR 0010).
 */
class SettingsRepository {

	/** @var array<string, string>|null alle Werte, einmal je Seitenaufruf gelesen */
	private ?array $values = null;

	/** Liefert den Wert oder einen leeren Text, wenn der Schlüssel fehlt. */
	public function get( string $key ): string {
		global $wpdb;
		if ( null === $this->values ) {
			$rows         = $wpdb->get_results( "SELECT setting_key, value FROM {$wpdb->prefix}dfk_settings", ARRAY_A );
			$this->values = array_column( $rows, 'value', 'setting_key' );
		}
		return $this->values[ $key ] ?? '';
	}
}
