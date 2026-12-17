<?php

namespace DFK\Events\Model;

/**
 * Ein Veranstaltungsort (Tabelle dfk_venues).
 */
class Venue {

	public function __construct(
		public readonly int $id, // 0 = noch nicht gespeichert
		public readonly string $name,
		public readonly string $street = '',
		public readonly string $postalCode = '',
		public readonly string $city = '',
		public readonly ?float $lat = null,
		public readonly ?float $lng = null,
		public readonly string $directions = '',
		public readonly bool $isActive = true,
	) {}

	public function hasSameAddress( Venue $other ): bool {
		return $this->street === $other->street
			&& $this->postalCode === $other->postalCode
			&& $this->city === $other->city;
	}

	public function withCoordinates( ?float $lat, ?float $lng ): Venue {
		return new Venue( $this->id, $this->name, $this->street, $this->postalCode, $this->city, $lat, $lng, $this->directions, $this->isActive );
	}
}
