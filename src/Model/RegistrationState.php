<?php

namespace DFK\Events\Model;

/**
 * Ob und wie man sich gerade zu einer Veranstaltung anmelden kann.
 */
enum RegistrationState: string {

	case Open      = 'open';
	case Waitlist  = 'waitlist';  // ausgebucht, Anmeldung auf die Warteliste
	case Full      = 'full';      // ausgebucht, keine Warteliste
	case Closed    = 'closed';    // Anmeldeschluss vorbei
	case None      = 'none';      // keine Anmeldung über die Website
	case Cancelled = 'cancelled'; // Veranstaltung abgesagt

	/** Beschriftung des Buttons in der Übersicht, null = kein Button. */
	public function buttonLabel(): ?string {
		return match ( $this ) {
			self::Open     => 'Jetzt anmelden',
			self::Waitlist => 'Auf die Warteliste',
			default        => null,
		};
	}
}
