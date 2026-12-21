<?php

namespace DFK\Events\Model;

/**
 * Eine Person einer Buchung (Tabelle dfk_registrations): die anmeldende Person oder ein Gast.
 */
class Registration {

	public const STATUS_ACTIVE        = 'active';
	public const STATUS_CANCELLED     = 'cancelled';
	public const STATUS_NOT_ATTENDING = 'not_attending'; // anmeldende Person, die selbst nicht kommt

	public const TYPE_MEMBER     = 'member';
	public const TYPE_NON_MEMBER = 'non_member';

	public function __construct(
		public readonly int $id,
		public readonly int $eventId,
		public readonly int $bookingId,
		public readonly bool $isBooker,
		public readonly ?int $userId,
		public readonly string $firstName,
		public readonly string $lastName,
		public readonly string $email,
		public readonly string $attendeeType,
		public readonly string $status = self::STATUS_ACTIVE,
		public readonly bool $waitlist = false,
		public readonly array $extraValues = array(), // Schlüssel des Zusatzfelds => Wert
		public readonly string $createdAt = '',
		public readonly ?string $slotStartsAt = null, // gebuchter Termin eines Coffeedates
	) {}

	public function statusLabel(): string {
		if ( self::STATUS_CANCELLED === $this->status ) {
			return 'Storniert';
		}
		if ( self::STATUS_NOT_ATTENDING === $this->status ) {
			return 'Nimmt nicht teil';
		}
		return $this->waitlist ? 'Warteliste' : 'Angemeldet';
	}

	public function typeLabel(): string {
		return self::TYPE_MEMBER === $this->attendeeType ? 'Mitglied' : 'Nichtmitglied';
	}
}
