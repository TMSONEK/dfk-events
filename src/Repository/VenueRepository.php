<?php

namespace DFK\Events\Repository;

use DFK\Events\Database;
use DFK\Events\Model\Venue;

class VenueRepository {

	/** @return Venue[] */
	public function all(): array {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}dfk_venues ORDER BY is_active DESC, name, city", ARRAY_A );
		return array_map( array( $this, 'toVenue' ), $rows );
	}

	public function find( int $id ): ?Venue {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}dfk_venues WHERE id = %d", $id ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		return $this->toVenue( $row );
	}

	/** Legt den Ort an oder ändert ihn. Liefert seine ID, 0 bei einem Datenbankfehler. */
	public function save( Venue $venue ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'dfk_venues';
		$data  = array(
			'name'        => $venue->name,
			'street'      => $venue->street,
			'postal_code' => $venue->postalCode,
			'city'        => $venue->city,
			'lat'         => $venue->lat,
			'lng'         => $venue->lng,
			'directions'  => $venue->directions,
			'is_active'   => (int) $venue->isActive,
			'updated_at'  => Database::now(),
		);

		if ( $venue->id > 0 ) {
			return false === $wpdb->update( $table, $data, array( 'id' => $venue->id ) ) ? 0 : $venue->id;
		}
		$data['created_at'] = $data['updated_at'];
		return $wpdb->insert( $table, $data ) ? (int) $wpdb->insert_id : 0;
	}

	private function toVenue( array $row ): Venue {
		return new Venue(
			id: (int) $row['id'],
			name: $row['name'],
			street: (string) $row['street'],
			postalCode: (string) $row['postal_code'],
			city: (string) $row['city'],
			lat: null === $row['lat'] ? null : (float) $row['lat'],
			lng: null === $row['lng'] ? null : (float) $row['lng'],
			directions: (string) $row['directions'],
			isActive: (bool) $row['is_active'],
		);
	}
}
