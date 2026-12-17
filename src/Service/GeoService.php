<?php

namespace DFK\Events\Service;

use DFK\Events\Model\Venue;

/**
 * Ermittelt die Koordinaten eines Veranstaltungsorts über Nominatim (OpenStreetMap).
 */
class GeoService {

	private const URL = 'https://nominatim.openstreetmap.org/search';

	/**
	 * Ergänzt die Koordinaten. Abgefragt wird nur, wenn keine angegeben sind oder sich die
	 * Adresse geändert hat; von Hand geänderte Koordinaten bleiben stehen.
	 */
	public function complete( Venue $venue, ?Venue $stored ): Venue {
		$hasCoordinates = null !== $venue->lat && null !== $venue->lng;
		$isOutdated     = $stored
			&& ! $venue->hasSameAddress( $stored )
			&& $venue->lat === $stored->lat
			&& $venue->lng === $stored->lng;

		if ( $hasCoordinates && ! $isOutdated ) {
			return $venue;
		}

		$found = $this->geocode( $venue );
		if ( ! $found ) {
			return $venue->withCoordinates( null, null );
		}
		return $venue->withCoordinates( $found[0], $found[1] );
	}

	/** @return array{0:float, 1:float}|null */
	private function geocode( Venue $venue ): ?array {
		if ( '' === $venue->postalCode && '' === $venue->city ) {
			return null;
		}

		$query = array_filter(
			array(
				'street'     => $venue->street,
				'postalcode' => $venue->postalCode,
				'city'       => $venue->city,
			)
		);
		$query['countrycodes'] = 'de';
		$query['format']       = 'json';
		$query['limit']        = 1;

		$response = wp_remote_get(
			self::URL . '?' . http_build_query( $query ),
			array(
				'timeout'    => 8,
				'user-agent' => 'DFK-Events WordPress-Plugin', // Nominatim verlangt eine eigene Kennung
			)
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			error_log( 'DFK Events: Nominatim nicht erreichbar oder Anfrage abgelehnt.' );
			return null;
		}

		$hits = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! isset( $hits[0]['lat'], $hits[0]['lon'] ) ) {
			return null;
		}
		return array( round( (float) $hits[0]['lat'], 6 ), round( (float) $hits[0]['lon'], 6 ) );
	}
}
