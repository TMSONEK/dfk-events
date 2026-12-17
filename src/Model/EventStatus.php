<?php

namespace DFK\Events\Model;

enum EventStatus: string {

	case Scheduled = 'scheduled';
	case Cancelled = 'cancelled';
	case Postponed = 'postponed';

	public function label(): string {
		return match ( $this ) {
			self::Scheduled => 'Findet statt',
			self::Cancelled => 'Abgesagt',
			self::Postponed => 'Verschoben',
		};
	}
}
