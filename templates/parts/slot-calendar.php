<?php
/**
 * Terminauswahl eines Coffeedates. Ohne JavaScript: alle freien Termine nach Tagen.
 * Mit JavaScript (assets/js/booking.js): Monatskalender, darunter die Uhrzeiten des gewählten Tages.
 *
 * @var array $form Werte vom BookingController (calendar, input)
 */

defined( 'ABSPATH' ) || exit;
?>
<fieldset class="dfk-slots">
	<legend>Termin wählen *</legend>

	<div class="dfk-calendar" hidden>
		<p class="dfk-step"><strong>1. Tag wählen</strong> <span>Die rot umrandeten Tage haben freie Termine.</span></p>
		<?php foreach ( $form['calendar']['months'] as $dfk_index => $dfk_month ) : ?>
			<div class="dfk-month" <?php echo $dfk_index ? 'hidden' : ''; ?>>
				<div class="dfk-month-head">
					<button type="button" class="dfk-month-prev" aria-label="Vorheriger Monat">‹</button>
					<strong aria-live="polite"><?php echo esc_html( $dfk_month['label'] ); ?></strong>
					<button type="button" class="dfk-month-next" aria-label="Nächster Monat">›</button>
				</div>
				<div class="dfk-month-grid">
					<?php foreach ( array( 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ) as $dfk_weekday ) : ?>
						<span class="dfk-weekday" aria-hidden="true"><?php echo esc_html( $dfk_weekday ); ?></span>
					<?php endforeach; ?>
					<?php echo str_repeat( '<span></span>', $dfk_month['blanks'] ); ?>
					<?php foreach ( $dfk_month['days'] as $dfk_day => $dfk_date ) : ?>
						<?php if ( $dfk_date ) : ?>
							<button type="button" class="dfk-day" data-day="<?php echo esc_attr( $dfk_date ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $form['calendar']['days'][ $dfk_date ]['label'] ); ?>"><?php echo esc_html( (string) $dfk_day ); ?></button>
						<?php else : ?>
							<span class="dfk-day-empty"><?php echo esc_html( (string) $dfk_day ); ?></span>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<p class="dfk-step dfk-step-time" hidden><strong>2. Uhrzeit wählen</strong> <span class="dfk-step-hint">Bitte zuerst oben einen Tag anklicken.</span></p>
	<?php foreach ( $form['calendar']['days'] as $dfk_date => $dfk_day ) : ?>
		<div class="dfk-slot-day" data-day="<?php echo esc_attr( $dfk_date ); ?>" role="group" aria-label="<?php echo esc_attr( $dfk_day['label'] ); ?>">
			<p class="dfk-slot-date"><?php echo esc_html( $dfk_day['label'] ); ?></p>
			<div class="dfk-slot-times">
				<?php foreach ( $dfk_day['times'] as $dfk_slot => $dfk_time ) : ?>
					<label class="dfk-slot"><input type="radio" name="dfk_booking[slot]" value="<?php echo esc_attr( $dfk_slot ); ?>" <?php checked( $form['input']['slot'], $dfk_slot ); ?>><span><?php echo esc_html( $dfk_time ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
	<p class="dfk-slot-chosen" role="status" hidden></p>
</fieldset>
