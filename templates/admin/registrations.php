<?php
/**
 * Verwaltungsseite „Anmeldungen“.
 *
 * @var array<int,string> $titles alle Veranstaltungen für die Auswahl
 * @var int               $eventId gewählte Veranstaltung
 * @var array|null        $view    Daten der gewählten Veranstaltung
 * @var array|false       $result  Rückmeldung der letzten Aktion (ok, message)
 * @var string            $action  Name der admin-post-Aktion
 */

use DFK\Events\Controller\RegistrationAdminController;
use DFK\Events\Model\Registration;
use DFK\Events\Plugin;
use DFK\Events\Service\BookingService;
use DFK\Events\Service\DateText;
use DFK\Events\Service\ExtraFields;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap dfk-registrations">
	<h1>Anmeldungen</h1>

	<?php if ( $result ) : ?>
		<div class="notice <?php echo $result['ok'] ? ( empty( $result['warning'] ) ? 'notice-success' : 'notice-warning' ) : 'notice-error'; ?>"><p><?php echo esc_html( $result['message'] ); ?></p></div>
	<?php endif; ?>

	<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
		<input type="hidden" name="post_type" value="<?php echo esc_attr( Plugin::POST_TYPE ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( RegistrationAdminController::PAGE ); ?>">
		<label for="dfk-event-select">Veranstaltung</label>
		<select id="dfk-event-select" name="event" onchange="this.form.submit()">
			<option value="">– bitte wählen –</option>
			<?php foreach ( $titles as $id => $title ) : ?>
				<option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $eventId, $id ); ?>><?php echo esc_html( $title ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button">Anzeigen</button>
	</form>

	<?php if ( $view ) : ?>
		<?php $event = $view['event']; ?>
		<h2><?php echo esc_html( $view['title'] ); ?></h2>
		<p>
			<?php echo esc_html( $view['date'] ); ?> · <a href="<?php echo esc_url( $view['editUrl'] ); ?>">Veranstaltung bearbeiten</a><br>
			<strong>Belegt: <?php echo esc_html( $view['booked'] . ( null === $event->capacity ? ' (unbegrenzt)' : ' von ' . $event->capacity ) ); ?></strong>
			· Warteliste: <?php echo esc_html( (string) $view['waiting'] ); ?> Person(en)
		</p>

		<?php if ( ! $view['bookings'] ) : ?>
			<p>Noch keine Anmeldungen.</p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
				<input type="hidden" name="event" value="<?php echo esc_attr( (string) $event->postId ); ?>">
				<?php wp_nonce_field( $action ); ?>
				<?php if ( $event->isCoffeedate() ) : ?>
					<p>Bei Coffeedates verschickt das Plugin keine Mails an die buchende Person, auch nicht bei einer Stornierung.</p>
				<?php else : ?>
					<p><label><input type="checkbox" name="notify" checked> Anmeldende Person bei Stornierung und Nachrücken per Mail benachrichtigen</label></p>
				<?php endif; ?>

				<table class="widefat dfk-booking-table">
					<thead>
						<tr>
							<th>Buchung</th>
							<th>Name</th>
							<th>E-Mail</th>
							<th>Art</th>
							<th>Status</th>
							<?php if ( $event->isCoffeedate() ) : ?>
								<th>Termin</th>
							<?php endif; ?>
							<?php foreach ( $view['fields'] as $field ) : ?>
								<th><?php echo esc_html( $field['label'] . ( $field['hidden'] ? ' (ausgeblendet)' : '' ) ); ?></th>
							<?php endforeach; ?>
							<th>DRE</th>
							<th>Angemeldet am</th>
							<th>Aktionen</th>
						</tr>
					</thead>
					<?php
					// Rückfrage beim Nachrücken; reichen die Plätze nicht, wird vor der Überbuchung gewarnt (erlaubt).
					$dfk_promote_question = function ( int $bookingId, int $count ) use ( $event, $view ): string {
						$question = 'Buchung ' . $bookingId . ' mit ' . $count . ' Person(en) nachrücken lassen?';
						if ( null === $event->capacity || $view['booked'] + $count <= $event->capacity ) {
							return $question;
						}
						$free = max( 0, $event->capacity - $view['booked'] );
						return 'Achtung: Es ' . ( 1 === $free ? 'ist nur 1 Platz' : 'sind nur ' . $free . ' Plätze' ) . ' frei, die Buchung hat ' . $count . ' Person(en). Danach ist die Veranstaltung überbucht (' . ( $view['booked'] + $count ) . ' von ' . $event->capacity . ").\n\n" . $question;
					};
					?>
					<?php foreach ( $view['bookings'] as $bookingId => $people ) : ?>
						<?php
						$open    = array_filter( $people, fn( Registration $p ) => Registration::STATUS_CANCELLED !== $p->status );
						$waiting = array_filter( $people, fn( Registration $p ) => Registration::STATUS_ACTIVE === $p->status && $p->waitlist );
						?>
						<tbody class="dfk-booking-group">
							<?php foreach ( $people as $person ) : ?>
								<tr class="<?php echo esc_attr( 'dfk-' . ( Registration::STATUS_CANCELLED === $person->status ? 'cancelled' : ( $person->waitlist ? 'waitlist' : 'active' ) ) ); ?>">
									<td><?php echo $person->isBooker ? esc_html( (string) $bookingId ) : ''; ?></td>
									<td class="<?php echo $person->isBooker ? '' : 'dfk-companion'; ?>"><?php echo $person->isBooker ? '<strong>' : ''; ?><?php echo esc_html( $person->firstName . ' ' . $person->lastName ); ?><?php echo $person->isBooker ? '</strong>' : ''; ?></td>
									<td><a href="mailto:<?php echo esc_attr( $person->email ); ?>"><?php echo esc_html( $person->email ); ?></a></td>
									<td><?php echo esc_html( $person->typeLabel() ); ?></td>
									<td><?php echo esc_html( $person->statusLabel() ); ?></td>
									<?php if ( $event->isCoffeedate() ) : ?>
										<td><?php echo esc_html( DateText::slot( (string) $person->slotStartsAt, $event->slotMinutes ) ); ?></td>
									<?php endif; ?>
									<?php foreach ( $view['fields'] as $field ) : ?>
										<td><?php echo nl2br( esc_html( ExtraFields::display( $field, (string) ( $person->extraValues[ $field['key'] ] ?? '' ) ) ) ); ?></td>
									<?php endforeach; ?>
									<td><?php echo isset( $person->extraValues[ BookingService::CONSENT_KEY ] ) ? 'Ja' : ''; ?></td>
									<td><?php echo $person->isBooker ? esc_html( ( new \DateTimeImmutable( $person->createdAt ) )->format( 'd.m.Y H:i' ) ) : ''; ?></td>
									<td>
										<?php if ( Registration::STATUS_ACTIVE === $person->status ) : ?>
											<button type="submit" class="button button-small" name="do" value="<?php echo esc_attr( 'cancel:' . $person->id ); ?>" onclick="return confirm('<?php echo esc_js( $person->firstName . ' ' . $person->lastName . ' stornieren?' ); ?>')">Stornieren</button>
										<?php endif; ?>
										<?php if ( $person->isBooker && $waiting ) : ?>
											<button type="submit" class="button button-small button-primary" name="do" value="<?php echo esc_attr( 'promote:' . $bookingId ); ?>" onclick="return confirm('<?php echo esc_js( $dfk_promote_question( $bookingId, count( $waiting ) ) ); ?>')">Nachrücken</button>
										<?php endif; ?>
										<?php if ( $person->isBooker && count( $people ) > 1 && $open ) : ?>
											<button type="submit" class="button button-small" name="do" value="<?php echo esc_attr( 'cancel_booking:' . $bookingId ); ?>" onclick="return confirm('<?php echo esc_js( 'Die ganze Buchung ' . $bookingId . ' stornieren?' ); ?>')">Ganze Buchung stornieren</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					<?php endforeach; ?>
				</table>
			</form>
		<?php endif; ?>
	<?php elseif ( $eventId ) : ?>
		<p>Die Veranstaltung wurde nicht gefunden.</p>
	<?php endif; ?>
</div>
<style>
	/* Eine Buchung = ein Block: Linie oben, jede zweite Buchung grau, Begleitpersonen eingerückt */
	.dfk-registrations .dfk-booking-group tr:first-child td { border-top: 2px solid #8c8f94; }
	.dfk-registrations .dfk-booking-group:nth-of-type(even) td { background: #f0f0f1; }
	.dfk-registrations .dfk-booking-group td { padding-top: 6px; padding-bottom: 6px; }
	.dfk-registrations td.dfk-companion { padding-left: 28px; }
	.dfk-registrations td.dfk-companion::before { content: "↳ "; color: #8c8f94; }
	.dfk-registrations tr.dfk-cancelled td { color: #8c8f94; text-decoration: line-through; }
	.dfk-registrations tr.dfk-cancelled td:last-child { text-decoration: none; }
	.dfk-registrations tr.dfk-waitlist td:nth-child(5) { color: #b32d2e; font-weight: 600; }
	.dfk-registrations td .button { margin: 0 4px 4px 0; }
</style>
