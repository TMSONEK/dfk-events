<?php
/**
 * Metabox „Coffeedate“: einzelne Online-Termine für je eine Person.
 *
 * @var array                       $input  Feldwerte
 * @var bool                        $locked      es gibt schon Anmeldungen
 * @var array<int,string>           $copyFrom    Veranstaltungen mit Zusatzfeldern
 * @var array                       $fieldTypes  Feldtypen
 * @var array                       $fieldScopes Geltung (je Person, je Buchung)
 * @var string                      $listUrl     Adresse der Anmeldeliste, leer ohne Anmeldungen
 */

use DFK\Events\Model\EventStatus;

defined( 'ABSPATH' ) || exit;
?>
<table class="form-table" role="presentation">
	<tr>
		<td colspan="2"><p class="description">Einzelne Online-Termine für je eine Person. Buchungen gehen per Mail an den DFK, die buchende Person bekommt keine automatische Mail.</p></td>
	</tr>
	<tr>
		<th scope="row"><label for="dfk-slot-minutes">Dauer je Termin</label></th>
		<td><input type="number" min="1" max="480" class="small-text" id="dfk-slot-minutes" name="dfk_event[slot_minutes]" value="<?php echo esc_attr( $input['slot_minutes'] ); ?>"> Minuten</td>
	</tr>
	<tr>
		<th scope="row">Termine</th>
		<td>
			<div id="dfk-slots">
				<?php foreach ( array_merge( $input['slots'], array( '' ) ) as $slot ) : ?>
					<p><input type="datetime-local" name="dfk_event[slots][]" value="<?php echo esc_attr( $slot ); ?>" aria-label="Termin"></p>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="button" id="dfk-add-slot" hidden>+ Weiterer Termin</button></p>
			<p class="description">Ein leeres Feld entfernt den Termin. Gebuchte Termine lassen sich erst nach der Stornierung entfernen.</p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="dfk-status">Status</label></th>
		<td>
			<select id="dfk-status" name="dfk_event[status]">
				<?php foreach ( EventStatus::cases() as $status ) : ?>
					<option value="<?php echo esc_attr( $status->value ); ?>" <?php selected( $input['status'], $status->value ); ?>><?php echo esc_html( $status->label() ); ?></option>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<tr>
		<th scope="row">Anmeldung</th>
		<td>
			<p><label><input type="checkbox" name="dfk_event[registration_enabled]" <?php checked( $input['registration_enabled'] ); ?>> Anmeldung über die Website</label></p>
			<p><label><input type="checkbox" name="dfk_event[show_seats]" <?php checked( $input['show_seats'] ); ?>> Zahl der freien Termine öffentlich anzeigen</label></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="dfk-closes-at">Anmeldeschluss</label></th>
		<td>
			<input type="date" id="dfk-closes-at" name="dfk_event[registration_closes_at]" value="<?php echo esc_attr( $input['registration_closes_at'] ); ?>">
			<p class="description">Gilt bis zum Ende des Tages (23:59 Uhr). Leer = Anmeldung bis zum Beginn.</p>
		</td>
	</tr>
	<tr>
		<th scope="row">Teilnehmerkreis</th>
		<td>
			<p><label><input type="checkbox" name="dfk_event[allow_members]" <?php checked( $input['allow_members'] ); ?>> Mitglieder</label></p>
			<p><label><input type="checkbox" name="dfk_event[allow_non_members]" <?php checked( $input['allow_non_members'] ); ?>> Nichtmitglieder</label></p>
		</td>
	</tr>
	<?php if ( $listUrl ) : ?>
		<tr>
			<th scope="row">Anmeldungen</th>
			<td><a href="<?php echo esc_url( $listUrl ); ?>">Anmeldeliste öffnen</a></td>
		</tr>
	<?php endif; ?>
	<?php require __DIR__ . '/extra-fields-row.php'; ?>
</table>
