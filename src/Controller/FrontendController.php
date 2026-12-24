<?php

namespace DFK\Events\Controller;

use DFK\Events\Database;
use DFK\Events\Model\Event;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\EventStatus;
use DFK\Events\Model\RegistrationState;
use DFK\Events\Model\Venue;
use DFK\Events\Plugin;
use DFK\Events\Repository\EventRepository;
use DFK\Events\Repository\RegistrationRepository;
use DFK\Events\Repository\SettingsRepository;
use DFK\Events\Repository\VenueRepository;
use DFK\Events\Service\DateText;
use DFK\Events\Service\EventService;

defined( 'ABSPATH' ) || exit;

/**
 * Öffentliche Seiten: Übersicht, Detailseite und Kalenderexport.
 */
class FrontendController {


	/** Vorlage und Werte für den Inhaltsbereich der aktuellen Seite */
	private string $template = '';
	private array $view      = array();

	public function __construct(
		private EventService $service,
		private EventRepository $events,
		private VenueRepository $venues,
		private RegistrationRepository $registrations,
		private SettingsRepository $settings,
		private BookingController $booking,
	) {}

	public function register(): void {
		add_filter( 'template_include', array( $this, 'chooseTemplate' ) );
		add_action( 'template_redirect', array( $this, 'sendCalendarFile' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueueStyle' ) );
		// Die Vorschau im Elementor-Editor lädt Widgets nachträglich; dann käme die CSS-Datei des Shortcodes zu spät.
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueueForElementor' ) );
		add_action( 'dfk_events_content', array( $this, 'renderContent' ) );
		add_shortcode( 'dfk_veranstaltungen', array( $this, 'shortcode' ) );
	}

	/** Übersicht und Detailseite mit eigener Vorlage; Kopf und Fuß kommen vom Theme. */
	public function chooseTemplate( string $template ): string {
		if ( is_post_type_archive( Plugin::POST_TYPE ) ) {
			$this->template = 'archive-event.php';
			$this->view     = $this->overviewView();
		} elseif ( is_singular( Plugin::POST_TYPE ) ) {
			$event = $this->events->find( get_queried_object_id() );
			if ( ! $event ) {
				return $template; // z. B. Vorschau eines Entwurfs ohne Veranstaltungsdaten
			}
			$this->template = 'single-event.php';
			$this->view     = $this->detailView( $event );
		} else {
			return $template;
		}
		return dirname( __DIR__, 2 ) . '/templates/page.php';
	}

	public function renderContent(): void {
		$view = $this->view; // für die Vorlage
		require dirname( __DIR__, 2 ) . '/templates/' . $this->template;
	}

	public function enqueueStyle(): void {
		if ( is_post_type_archive( Plugin::POST_TYPE ) || is_singular( Plugin::POST_TYPE ) ) {
			$this->enqueueAssets( false );
		}
		if ( is_singular( Plugin::POST_TYPE ) ) {
			$this->enqueueScript( 'booking' );
		}
	}

	/** Stylesheet, beim Slider auch dessen Skript; im Shortcode erst beim Ausgeben (Elementor speichert Inhalte nicht im Beitragstext). */
	public function enqueueForElementor(): void {
		$this->enqueueAssets( true );
	}

	private function enqueueAssets( bool $slider ): void {
		$root = dirname( __DIR__, 2 );
		wp_enqueue_style( 'dfk-events', plugins_url( 'assets/css/frontend.css', $root . '/dfk-events.php' ), array(), (string) filemtime( $root . '/assets/css/frontend.css' ) );
		if ( $slider ) {
			$this->enqueueScript( 'slider' );
		}
	}

	private function enqueueScript( string $name ): void {
		$root = dirname( __DIR__, 2 );
		wp_enqueue_script( 'dfk-events-' . $name, plugins_url( 'assets/js/' . $name . '.js', $root . '/dfk-events.php' ), array(), (string) filemtime( $root . '/assets/js/' . $name . '.js' ), true );
	}

	/** Kalenderdatei (.ics) unter <Adresse der Veranstaltung>?ical=1 */
	public function sendCalendarFile(): void {
		if ( ! isset( $_GET['ical'] ) || ! is_singular( Plugin::POST_TYPE ) ) {
			return;
		}
		$event = $this->events->find( get_queried_object_id() );
		if ( ! $event ) {
			return;
		}

		$post  = get_post( $event->postId );
		$venue = $this->venues->find( (int) $event->venueId );
		$utc   = new \DateTimeZone( 'UTC' );
		$local = new \DateTimeZone( 'Europe/Berlin' );
		$start = new \DateTimeImmutable( $event->startsAt, $local );
		$end   = new \DateTimeImmutable( $event->endsAt, $local );

		if ( $event->allDay ) {
			$dates = array(
				'DTSTART;VALUE=DATE:' . $start->format( 'Ymd' ),
				'DTEND;VALUE=DATE:' . $end->modify( '+1 day' )->format( 'Ymd' ),
			);
		} else {
			$dates = array(
				'DTSTART:' . $start->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
				'DTEND:' . $end->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			);
		}

		$lines = array_merge(
			array(
				'BEGIN:VCALENDAR',
				'VERSION:2.0',
				'PRODID:-//DFK//DFK Events//DE',
				'BEGIN:VEVENT',
				'UID:dfk-event-' . $event->postId . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
				'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			),
			$dates,
			array(
				'SUMMARY:' . $this->icsText( get_the_title( $post ) ),
				'DESCRIPTION:' . $this->icsText( get_permalink( $post ) ),
				'URL:' . get_permalink( $post ),
				'LOCATION:' . $this->icsText( implode( ', ', $this->locationLines( $event, $venue ) ) ),
				'END:VEVENT',
				'END:VCALENDAR',
			)
		);

		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="veranstaltung-' . $event->postId . '.ics"' );
		// Zeilen über 75 Byte werden laut Kalenderformat umbrochen, Folgezeilen beginnen mit einem Leerzeichen.
		$folded = array();
		foreach ( $lines as $line ) {
			$parts = array();
			while ( strlen( $line ) > 74 ) {
				$part    = mb_strcut( $line, 0, 74, 'UTF-8' );
				$parts[] = $part;
				$line    = substr( $line, strlen( $part ) );
			}
			$parts[]  = $line;
			$folded[] = implode( "\r\n ", $parts );
		}
		echo implode( "\r\n", $folded ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Kalenderformat, Texte über icsText()
		exit;
	}

	// ---- Übersicht und Shortcode ----

	/** Seite /dfk-event/: alle kommenden Veranstaltungen mit Filter. */
	private function overviewView(): array {
		list( $month, $unitId ) = $this->readFilter();
		return $this->listView( $month, $unitId, false, (string) get_post_type_archive_link( Plugin::POST_TYPE ) );
	}

	/**
	 * Shortcode für Elementor und den WordPress-Editor:
	 * [dfk_veranstaltungen ansicht="liste|slider" anzahl="8" veranstalter="<MV-Nummer oder Name>" art="alle|coffeedate|veranstaltung" filter="ja|nein" link="<Adresse der Listenseite>"]
	 */
	public function shortcode( mixed $atts ): string {
		$atts = shortcode_atts(
			array(
				'ansicht'      => 'liste',
				'anzahl'       => 0,
				'veranstalter' => '',
				'art'          => 'alle',
				'filter'       => 'ja',
				'link'         => '',
			),
			(array) $atts,
			'dfk_veranstaltungen'
		);

		$fixedUnit = $this->unitFromAttribute( (string) $atts['veranstalter'] );
		if ( '' !== $atts['veranstalter'] && 0 === $fixedUnit ) {
			return current_user_can( 'edit_posts' ) ? '<p><strong>DFK Events:</strong> Veranstalter „' . esc_html( $atts['veranstalter'] ) . '“ nicht gefunden.</p>' : '';
		}
		$limit       = max( 0, (int) $atts['anzahl'] );
		$coffeedates = match ( $atts['art'] ) {
			'coffeedate'    => true,
			'veranstaltung' => false,
			default         => null,
		};
		$this->enqueueAssets( 'slider' === $atts['ansicht'] );

		if ( 'slider' === $atts['ansicht'] ) {
			$view            = $this->listView( '', $fixedUnit, true, '', $coffeedates );
			$view['cards']   = array_slice( $view['cards'], 0, $limit ?: 8 );
			$view['moreUrl'] = $atts['link'] ? esc_url_raw( $atts['link'] ) : (string) get_post_type_archive_link( Plugin::POST_TYPE );
			$template        = 'event-slider.php';
		} else {
			list( $month, $unitId ) = $this->readFilter();
			$view                   = $this->listView( $month, $fixedUnit ?: $unitId, $fixedUnit > 0, (string) get_permalink(), $coffeedates );
			$view['showFilter']     = 'nein' !== $atts['filter'];
			if ( $limit ) {
				$view['cards'] = array_slice( $view['cards'], 0, $limit );
			}
			$template = 'event-list.php';
		}

		ob_start();
		echo '<div class="dfk-events dfk-shortcode">';
		require dirname( __DIR__, 2 ) . '/templates/parts/' . $template;
		echo '</div>';
		return (string) ob_get_clean();
	}

	/** Filter aus der Adresse: ?monat=2027-01&veranstalter=<Term-ID> */
	private function readFilter(): array {
		$month = sanitize_text_field( wp_unslash( $_GET['monat'] ?? '' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			$month = '';
		}
		return array( $month, (int) ( $_GET['veranstalter'] ?? 0 ) );
	}

	/** Veranstalter aus dem Shortcode: MV-Nummer (InterneID) oder Name; 0 = keiner bzw. nicht gefunden. */
	private function unitFromAttribute( string $value ): int {
		$value = trim( $value );
		if ( '' === $value ) {
			return 0;
		}
		foreach ( $this->events->units() as $unit ) {
			if ( ( ctype_digit( $value ) && $unit['mvId'] === (int) $value ) || 0 === strcasecmp( $unit['name'], $value ) ) {
				return $unit['id'];
			}
		}
		return 0;
	}

	/**
	 * Karten der kommenden Veranstaltungen und Werte für den Filter.
	 *
	 * @param bool $unitFixed Veranstalter ist vorgegeben (Shortcode), dann keine Auswahl im Filter
	 */
	private function listView( string $month, int $unitId, bool $unitFixed, string $actionUrl, ?bool $coffeedates = null ): array {
		$overview = $this->service->overview( $month, $unitId, $coffeedates );
		$units    = $this->events->units();
		$booked   = $this->registrations->bookedSeats( array_map( fn( $item ) => $item['event']->postId, $overview['events'] ) );
		$now      = Database::now();

		$cards = array();
		foreach ( $overview['events'] as $item ) {
			$event = $item['event'];
			$start = new \DateTimeImmutable( $event->startsAt );
			$state = $this->service->registrationState( $event, $booked[ $event->postId ] ?? 0, $now );

			$cards[] = array(
				'title'       => get_the_title( $event->postId ),
				'url'         => get_permalink( $event->postId ),
				'image'       => get_the_post_thumbnail( $event->postId, 'medium_large' ),
				'day'         => $start->format( 'j' ),
				'month'       => DateText::MONTHS_SHORT[ (int) $start->format( 'n' ) ],
				'unit'        => $units[ $item['unitId'] ]['name'] ?? '',
				'when'        => $this->cardTime( $event ),
				'format'      => EventFormat::Onsite !== $event->format ? $event->format->label() : '',
				'status'      => $this->statusLabel( $event ),
				'excerpt'     => wp_trim_words( get_the_excerpt( $event->postId ), 30, ' …' ),
				'cost'        => null === $event->costAmount ? '' : 'Kostenbeitrag ' . number_format( $event->costAmount, 2, ',', '.' ) . ' €',
				'buttonLabel' => $event->isCoffeedate() && RegistrationState::Open === $state ? 'Termin buchen' : $state->buttonLabel(),
			);
		}

		$monthOptions = array();
		foreach ( $overview['months'] as $value ) {
			$monthOptions[ $value ] = DateText::MONTHS[ (int) substr( $value, 5, 2 ) ] . ' ' . substr( $value, 0, 4 );
		}
		$unitOptions = array();
		if ( ! $unitFixed ) {
			foreach ( $units as $unit ) {
				if ( in_array( $unit['id'], $overview['unitIds'], true ) ) {
					$unitOptions[ $unit['id'] ] = $unit['name'];
				}
			}
		}

		return array(
			'cards'        => $cards,
			'actionUrl'    => $actionUrl,
			'month'        => $month,
			'unitId'       => $unitId,
			'monthOptions' => $monthOptions,
			'unitOptions'  => $unitOptions,
			'showFilter'   => true,
			'isFiltered'   => '' !== $month || ( ! $unitFixed && 0 !== $unitId ),
		);
	}

	// ---- Detailseite ----

	private function detailView( Event $event ): array {
		$post   = get_post( $event->postId );
		$url    = get_permalink( $post );
		$title  = get_the_title( $post );
		$venue  = $this->venues->find( (int) $event->venueId );
		$unit   = $this->events->units()[ $this->events->unitIdOf( $event->postId ) ] ?? null;
		$booked = $this->registrations->bookedSeats( array( $event->postId ) )[ $event->postId ] ?? 0;
		$state  = $this->service->registrationState( $event, $booked, Database::now() );

		$start = new \DateTimeImmutable( $event->startsAt );
		$end   = new \DateTimeImmutable( $event->endsAt );
		$date  = $this->longDate( $start );
		if ( $start->format( 'Y-m-d' ) !== $end->format( 'Y-m-d' ) ) {
			$date .= ' – ' . $this->longDate( $end );
		}
		$time = 'ganztägig';
		if ( ! $event->allDay ) {
			$time = $start->format( 'H:i' ) . ' - ' . $end->format( 'H:i' );
		}
		if ( $event->isCoffeedate() ) {
			$time = DateText::timeRange( $event );
		}

		$closes = '';
		if ( $event->registrationEnabled && $event->registrationClosesAt ) {
			$closesAt = new \DateTimeImmutable( $event->registrationClosesAt );
			$closes   = $closesAt->format( 'd.m.Y' ); // ohne Uhrzeit: gilt bis zum Ende des Tages
		}

		$mapQuery = '';
		if ( $venue && EventFormat::Online !== $event->format ) {
			$mapQuery = trim( $venue->street . ', ' . $venue->postalCode . ' ' . $venue->city, ', ' );
			if ( null !== $venue->lat && null !== $venue->lng ) {
				$mapQuery = $venue->lat . ',' . $venue->lng;
			}
		}

		list( $previousId, $nextId ) = $this->events->neighbours( $event );

		$mediaNotice = '';
		if ( $event->showMediaNotice ) {
			$mediaNotice = $this->settings->get( 'media_notice' );
		}

		return array(
			'title'         => $title,
			'status'        => $this->statusLabel( $event ),
			'date'          => $date,
			'time'          => $time,
			'location'      => $this->locationLines( $event, $venue ),
			'image'         => get_the_post_thumbnail( $post, 'large' ),
			'shareLinkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ),
			'shareFacebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
			'shareWhatsapp' => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
			// Beim Coffeedate zählt der gebuchte Termin, der Zeitraum aller Termine hilft im Kalender nicht.
			'googleUrl'     => $event->isCoffeedate() ? '' : $this->googleCalendarUrl( $event, $title, $url, $venue ),
			'icsUrl'        => $event->isCoffeedate() ? '' : add_query_arg( 'ical', '1', $url ),
			'unitName'      => $unit['name'] ?? '',
			'unitEmail'     => ( $unit['email'] ?? '' ) ?: $this->settings->get( 'contact_email' ),
			'closes'        => $closes,
			'availability'  => $this->availabilityText( $event, $state, $booked ),
			'form'          => $this->booking->formView( $event, $state, $this->service->freeSlots( $event, Database::now() ) ),
			'mediaNotice'   => $mediaNotice,
			'paidNotice'    => $event->isPaid ? $this->settings->get( 'paid_notice' ) : '',
			'cost'          => $event->costText(),
			'cancellation'  => $event->showCancellation ? $this->settings->get( 'cancellation_notice' ) : '',
			'address'       => $mapQuery ? $this->locationLines( $event, $venue ) : array(),
			'directions'    => $venue ? $venue->directions : '',
			'mapEmbed'      => $mapQuery ? 'https://maps.google.com/maps?q=' . rawurlencode( $mapQuery ) . '&z=15&output=embed' : '',
			'mapLink'       => $mapQuery ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $mapQuery ) : '',
			'previous'      => $previousId ? array( 'title' => get_the_title( $previousId ), 'url' => get_permalink( $previousId ) ) : null,
			'next'          => $nextId ? array( 'title' => get_the_title( $nextId ), 'url' => get_permalink( $nextId ) ) : null,
		);
	}

	private function availabilityText( Event $event, RegistrationState $state, int $booked ): string {
		switch ( $state ) {
			case RegistrationState::Open:
				if ( null === $event->capacity || ! $event->showSeats ) {
					return 'Anmeldung möglich.';
				}
				$left = $this->service->seatsLeft( $event, $booked, Database::now() );
				if ( $event->isCoffeedate() ) {
					return 1 === $left ? 'Noch 1 Termin frei.' : "Noch $left Termine frei.";
				}
				return 1 === $left ? 'Noch 1 Platz frei.' : "Noch $left Plätze frei.";
			case RegistrationState::Waitlist:
				return 'Ausgebucht – Anmeldung auf die Warteliste möglich.';
			case RegistrationState::Full:
				return $event->isCoffeedate() ? 'Zurzeit sind keine Termine frei.' : 'Ausgebucht.';
			case RegistrationState::Closed:
				return 'Die Anmeldung ist geschlossen.';
			case RegistrationState::Cancelled:
				return 'Die Veranstaltung ist abgesagt.';
		}
		return ''; // keine Anmeldung über die Website
	}

	// ---- Hilfen für die Darstellung ----

	/** z. B. "18. November @ 14:20 - 16:00"; das Jahr nur, wenn es nicht das laufende ist. */
	private function cardTime( Event $event ): string {
		$start    = new \DateTimeImmutable( $event->startsAt );
		$end      = new \DateTimeImmutable( $event->endsAt );
		$withYear = $start->format( 'Y' ) !== ( new \DateTimeImmutable( Database::now() ) )->format( 'Y' );
		$date     = $this->longDate( $start, $withYear );
		if ( $event->isCoffeedate() ) {
			$last = $this->longDate( $end, $withYear );
			return $date === $last ? 'Termine am ' . $date : 'Termine vom ' . $date . ' bis ' . $last;
		}

		if ( $start->format( 'Y-m-d' ) !== $end->format( 'Y-m-d' ) ) {
			if ( $event->allDay ) {
				return $date . ' - ' . $this->longDate( $end, $withYear );
			}
			return $date . ' @ ' . $start->format( 'H:i' ) . ' - ' . $this->longDate( $end, $withYear ) . ' @ ' . $end->format( 'H:i' );
		}
		if ( $event->allDay ) {
			return $date . ', ganztägig';
		}
		return $date . ' @ ' . $start->format( 'H:i' ) . ' - ' . $end->format( 'H:i' );
	}

	private function longDate( \DateTimeImmutable $date, bool $withYear = true ): string {
		return DateText::long( $date->format( 'Y-m-d H:i:s' ), $withYear );
	}

	/** "Abgesagt" bzw. "Verschoben", leer bei planmäßigen Veranstaltungen. */
	private function statusLabel( Event $event ): string {
		if ( EventStatus::Scheduled === $event->status ) {
			return '';
		}
		return $event->status->label();
	}

	/** @return string[] Zeilen der Ortsangabe */
	private function locationLines( Event $event, ?Venue $venue ): array {
		if ( EventFormat::Online === $event->format || ! $venue ) {
			return array( 'Online-Veranstaltung' );
		}
		$lines = array_values(
			array_filter(
				array(
					trim( $venue->name . ', ' . $venue->street, ', ' ),
					trim( $venue->postalCode . ' ' . $venue->city ),
				)
			)
		);
		if ( EventFormat::Hybrid === $event->format ) {
			$lines[] = 'und online';
		}
		return $lines;
	}

	private function googleCalendarUrl( Event $event, string $title, string $url, ?Venue $venue ): string {
		$start = new \DateTimeImmutable( $event->startsAt );
		$end   = new \DateTimeImmutable( $event->endsAt );
		$dates = $start->format( 'Ymd\THis' ) . '/' . $end->format( 'Ymd\THis' );
		if ( $event->allDay ) {
			$dates = $start->format( 'Ymd' ) . '/' . $end->modify( '+1 day' )->format( 'Ymd' );
		}

		return 'https://calendar.google.com/calendar/render?' . http_build_query(
			array(
				'action'   => 'TEMPLATE',
				'text'     => $title,
				'dates'    => $dates,
				'ctz'      => 'Europe/Berlin',
				'details'  => $url,
				'location' => implode( ', ', $this->locationLines( $event, $venue ) ),
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}

	private function icsText( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $text );
	}
}
