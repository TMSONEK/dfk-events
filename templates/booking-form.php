<?php
/**
 * Anmeldeformular auf der Detailseite.
 *
 * @var array $form Werte vom BookingController
 */

defined( 'ABSPATH' ) || exit;

/** Ein Zusatzfeld; name ist der Feldname ohne Schlüssel, z. B. dfk_booking[guests][0][extra] */
$dfk_extra = function ( string $name, array $field, string $value ): void {
	$name  = $name . '[' . $field['key'] . ']';
	$label = $field['label'] . ( $field['required'] ? ' *' : '' );
	if ( 'checkbox' === $field['type'] ) {
		?>
		<label class="dfk-check dfk-wide"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( '' !== $value ); ?>> <?php echo esc_html( $label ); ?></label>
		<?php
		return;
	}
	?>
	<label class="<?php echo 'textarea' === $field['type'] ? 'dfk-wide' : ''; ?>"><?php echo esc_html( $label ); ?>
		<?php if ( 'textarea' === $field['type'] ) : ?>
			<textarea name="<?php echo esc_attr( $name ); ?>" rows="3" maxlength="2000"><?php echo esc_textarea( $value ); ?></textarea>
		<?php elseif ( 'select' === $field['type'] ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>">
				<option value="">– bitte wählen –</option>
				<?php foreach ( $field['options'] as $option ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $option ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php else : ?>
			<input type="<?php echo 'date' === $field['type'] ? 'date' : 'text'; ?>" name="<?php echo esc_attr( $name ); ?>" maxlength="200" value="<?php echo esc_attr( $value ); ?>">
		<?php endif; ?>
	</label>
	<?php
};

$dfk_person = function ( string $name, array $person, array $types, bool $isBooker ) use ( $form, $dfk_extra ): void {
	?>
	<div class="dfk-fields">
		<label>Vorname<input type="text" name="<?php echo esc_attr( $name ); ?>[first_name]" maxlength="100" autocomplete="<?php echo $isBooker ? 'given-name' : 'off'; ?>" value="<?php echo esc_attr( $person['first_name'] ); ?>"></label>
		<label>Nachname<input type="text" name="<?php echo esc_attr( $name ); ?>[last_name]" maxlength="100" autocomplete="<?php echo $isBooker ? 'family-name' : 'off'; ?>" value="<?php echo esc_attr( $person['last_name'] ); ?>"></label>
		<label>E-Mail<input type="email" name="<?php echo esc_attr( $name ); ?>[email]" maxlength="254" autocomplete="<?php echo $isBooker ? 'email' : 'off'; ?>" value="<?php echo esc_attr( $person['email'] ); ?>"></label>
		<?php if ( $isBooker ) : ?>
			<label>E-Mail wiederholen<input type="email" name="dfk_booking[email_confirm]" maxlength="254" autocomplete="off" value="<?php echo esc_attr( $form['input']['email_confirm'] ); ?>"></label>
		<?php endif; ?>
		<label>Teilnehmerart
			<select name="<?php echo esc_attr( $name ); ?>[type]">
				<option value="">– bitte wählen –</option>
				<?php foreach ( $types as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $person['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php foreach ( $form['personFields'] as $field ) : ?>
			<?php $dfk_extra( $name . '[extra]', $field, (string) ( $person['extra'][ $field['key'] ] ?? '' ) ); ?>
		<?php endforeach; ?>
	</div>
	<?php
};
?>
<?php if ( $form['success'] ) : ?>
	<p class="dfk-message dfk-message-success" role="status"><?php echo esc_html( $form['success'] ); ?></p>
<?php endif; ?>

<?php if ( $form['show'] ) : ?>
	<form class="dfk-booking" method="post" action="#anmeldung" data-max="<?php echo esc_attr( (string) $form['maxPersons'] ); ?>" novalidate>
		<h3><?php echo esc_html( $form['title'] ); ?></h3>

		<?php if ( $form['waitlistNote'] ) : ?>
			<p class="dfk-message"><?php echo esc_html( $form['waitlistNote'] ); ?></p>
		<?php endif; ?>

		<?php if ( $form['errors'] ) : ?>
			<div class="dfk-message dfk-message-error" role="alert">
				<p><strong>Bitte prüfen Sie Ihre Angaben:</strong></p>
				<ul>
					<?php foreach ( $form['errors'] as $error ) : ?>
						<li><?php echo make_clickable( esc_html( $error ) ); // E-Mail-Adressen als mailto-Link ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php
		if ( $form['calendar'] ) {
			require __DIR__ . '/parts/slot-calendar.php';
		}
		?>

		<fieldset>
			<legend>Ihre Angaben</legend>
			<?php $dfk_person( 'dfk_booking[booker]', $form['input']['booker'], $form['types'], true ); ?>
			<?php if ( ! $form['calendar'] ) : ?>
				<label class="dfk-check"><input type="checkbox" name="dfk_booking[attends]" <?php checked( $form['input']['attends'] ); ?>> Ich nehme selbst teil</label>
			<?php endif; ?>
			<?php if ( $form['bookingFields'] ) : ?>
				<div class="dfk-fields dfk-booking-fields">
					<?php foreach ( $form['bookingFields'] as $field ) : ?>
						<?php $dfk_extra( 'dfk_booking[extra]', $field, (string) ( $form['input']['extra'][ $field['key'] ] ?? '' ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</fieldset>

		<?php foreach ( $form['input']['guests'] as $index => $guest ) : ?>
			<fieldset class="dfk-guest">
				<legend>Weitere Person</legend>
				<?php $dfk_person( 'dfk_booking[guests][' . $index . ']', $guest, $form['types'], false ); ?>
			</fieldset>
		<?php endforeach; ?>

		<?php if ( $form['input']['guests'] ) : ?>
			<button type="button" class="dfk-button-outline dfk-add-guest" hidden>+ Weitere Person anmelden</button>
		<?php endif; ?>

		<div class="dfk-hp" aria-hidden="true">
			<label>Website<input type="text" name="dfk_website" tabindex="-1" autocomplete="off"></label>
		</div>
		<input type="hidden" name="dfk_token" value="<?php echo esc_attr( $form['token'] ); ?>">

		<?php if ( $form['consentText'] ) : ?>
			<fieldset class="dfk-consent">
				<legend>Datenschutzrechtliche Einwilligung *</legend>
				<label class="dfk-check"><input type="checkbox" name="dfk_booking[consent]" <?php checked( $form['input']['consent'] ); ?>> Ja</label>
				<p class="dfk-small"><?php echo make_clickable( esc_html( $form['consentText'] ) ); ?></p>
			</fieldset>
		<?php endif; ?>

		<?php if ( $form['privacyUrl'] ) : ?>
			<p class="dfk-small">Hinweise zur Verarbeitung Ihrer Daten finden Sie in unserer <a href="<?php echo esc_url( $form['privacyUrl'] ); ?>" target="_blank" rel="noopener">Datenschutzerklärung</a>.</p>
		<?php endif; ?>

		<button type="submit" class="dfk-button"><?php echo esc_html( $form['submitLabel'] ); ?></button>
	</form>
<?php endif; ?>
