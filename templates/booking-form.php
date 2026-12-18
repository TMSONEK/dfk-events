<?php
/**
 * Anmeldeformular auf der Detailseite.
 *
 * @var array $form Werte vom BookingController
 */

defined( 'ABSPATH' ) || exit;

$dfk_person = function ( string $name, array $person, array $types, bool $isBooker ): void {
	?>
	<div class="dfk-fields">
		<label>Vorname<input type="text" name="<?php echo esc_attr( $name ); ?>[first_name]" maxlength="100" autocomplete="<?php echo $isBooker ? 'given-name' : 'off'; ?>" value="<?php echo esc_attr( $person['first_name'] ); ?>"></label>
		<label>Nachname<input type="text" name="<?php echo esc_attr( $name ); ?>[last_name]" maxlength="100" autocomplete="<?php echo $isBooker ? 'family-name' : 'off'; ?>" value="<?php echo esc_attr( $person['last_name'] ); ?>"></label>
		<label>E-Mail<input type="email" name="<?php echo esc_attr( $name ); ?>[email]" maxlength="254" autocomplete="<?php echo $isBooker ? 'email' : 'off'; ?>" value="<?php echo esc_attr( $person['email'] ); ?>"></label>
		<label>Teilnehmerart
			<select name="<?php echo esc_attr( $name ); ?>[type]">
				<option value="">– bitte wählen –</option>
				<?php foreach ( $types as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $person['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</div>
	<?php
};
?>
<?php if ( $form['success'] ) : ?>
	<p class="dfk-message dfk-message-success" role="status"><?php echo esc_html( $form['success'] ); ?></p>
<?php endif; ?>

<?php if ( $form['show'] ) : ?>
	<form class="dfk-booking" method="post" action="#anmeldung" data-max="<?php echo esc_attr( (string) $form['maxPersons'] ); ?>" novalidate>
		<h3>Anmeldung</h3>

		<?php if ( $form['waitlistNote'] ) : ?>
			<p class="dfk-message"><?php echo esc_html( $form['waitlistNote'] ); ?></p>
		<?php endif; ?>

		<?php if ( $form['errors'] ) : ?>
			<div class="dfk-message dfk-message-error" role="alert">
				<p><strong>Bitte prüfen Sie Ihre Angaben:</strong></p>
				<ul>
					<?php foreach ( $form['errors'] as $error ) : ?>
						<li><?php echo esc_html( $error ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<fieldset>
			<legend>Ihre Angaben</legend>
			<?php $dfk_person( 'dfk_booking[booker]', $form['input']['booker'], $form['types'], true ); ?>
			<label class="dfk-check"><input type="checkbox" name="dfk_booking[attends]" <?php checked( $form['input']['attends'] ); ?>> Ich nehme selbst teil</label>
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

		<?php if ( $form['privacyUrl'] ) : ?>
			<p class="dfk-small">Hinweise zur Verarbeitung Ihrer Daten finden Sie in unserer <a href="<?php echo esc_url( $form['privacyUrl'] ); ?>" target="_blank" rel="noopener">Datenschutzerklärung</a>.</p>
		<?php endif; ?>

		<button type="submit" class="dfk-button">Verbindlich anmelden</button>
	</form>
<?php endif; ?>
