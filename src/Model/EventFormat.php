<?php

namespace DFK\Events\Model;

enum EventFormat: string {

	case Onsite = 'onsite';
	case Online = 'online';
	case Hybrid = 'hybrid';

	public function label(): string {
		return match ( $this ) {
			self::Onsite => 'Präsenz',
			self::Online => 'Online',
			self::Hybrid => 'Hybrid',
		};
	}
}
