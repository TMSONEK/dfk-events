<?php
/**
 * Metabox „Veranstaltungsdaten“.
 *
 * @var array                       $input  Feldwerte
 * @var DFK\Events\Model\Venue[]    $venues alle Orte
 * @var array                       $units  alle Veranstalter
 * @var bool                        $locked      es gibt schon Anmeldungen
 * @var array<int,string>           $copyFrom    Veranstaltungen mit Zusatzfeldern
 * @var array                       $fieldTypes  Feldtypen
 * @var array                       $fieldScopes Geltung (je Person, je Buchung)
 * @var string                      $listUrl     Adresse der Anmeldeliste, leer ohne Anmeldungen
 */

use DFK\Events\Model\EventFormat;
use DFK\Events\Model\EventStatus;

defined( 'ABSPATH' ) || exit;
?>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row">Sonderformat</th>
		<td>
			<label><input type="checkbox" id="dfk-coffeedate" name="dfk_event[coffeedate]" <?php checked( $input['coffeedate'] ); ?>> Coffeedate</label>
			<p class="description">Einzelne Online-Termine für je eine Person. Buchungen gehen per Mail an den DFK, die buchende Person bekommt keine automatische Mail.</p>
		</td>
	</tr>
	<tr class="dfk-coffeedate-only">
		<th scope="row"><label for="dfk-slot-minutes">Dauer je Termin</label></th>
		<td><input type="number" min="1" max="480" class="small-text" id="dfk-slot-minutes" name="dfk_event[slot_minutes]" value="<?php echo esc_attr( $input['slot_minutes'] ); ?>"> Minuten</td>
	</tr>
	<tr class="dfk-coffeedate-only">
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
	<tr class="dfk-not-coffeedate">
		<th scope="row"><label for="dfk-starts-at">Beginn</label></th>
		<td><input type="datetime-local" id="dfk-starts-at" name="dfk_event[starts_at]" value="<?php echo esc_attr( $input['starts_at'] ); ?>"></td>
	</tr>
	<tr class="dfk-not-coffeedate">
		<th scope="row"><label for="dfk-ends-at">Ende</label></th>
		<td>
			<input type="datetime-local" id="dfk-ends-at" name="dfk_event[ends_at]" value="<?php echo esc_attr( $input['ends_at'] ); ?>">
			<p>
				<label><input type="checkbox" name="dfk_event[all_day]" <?php checked( $input['all_day'] ); ?>> Ganztägig</label>
				<span class="description">(die Uhrzeiten werden dann nicht verwendet)</span>
			</p>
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
	<tr class="dfk-not-coffeedate">
		<th scope="row"><label for="dfk-format">Veranstaltungsart</label></th>
		<td>
			<select id="dfk-format" name="dfk_event[format]">
				<?php foreach ( EventFormat::cases() as $format ) : ?>
					<option value="<?php echo esc_attr( $format->value ); ?>" <?php selected( $input['format'], $format->value ); ?>><?php echo esc_html( $format->label() ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description">Reine Online-Veranstaltungen haben keinen Ort und gehören immer dem DFK.</p>
		</td>
	</tr>
	<tr class="dfk-not-online">
		<th scope="row"><label for="dfk-venue">Veranstaltungsort</label></th>
		<td>
			<select id="dfk-venue" name="dfk_event[venue_id]">
				<option value="">– bitte wählen –</option>
				<?php foreach ( $venues as $venue ) : ?>
					<?php if ( $venue->isActive || (string) $venue->id === $input['venue_id'] ) : ?>
						<option value="<?php echo esc_attr( (string) $venue->id ); ?>" <?php selected( $input['venue_id'], (string) $venue->id ); ?>><?php echo esc_html( $venue->name . ', ' . $venue->city ); ?></option>
					<?php endif; ?>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<tr class="dfk-not-online">
		<th scope="row"><label for="dfk-unit">Veranstalter</label></th>
		<td>
			<select id="dfk-unit" name="dfk_event[unit_id]">
				<option value="">– bitte wählen –</option>
				<?php foreach ( $units as $unit ) : ?>
					<?php if ( $unit['active'] || (string) $unit['id'] === $input['unit_id'] ) : ?>
						<option value="<?php echo esc_attr( (string) $unit['id'] ); ?>" <?php selected( $input['unit_id'], (string) $unit['id'] ); ?>><?php echo esc_html( $unit['name'] ); ?></option>
					<?php endif; ?>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<tr>
		<th scope="row">Anmeldung</th>
		<td>
			<p><label><input type="checkbox" name="dfk_event[registration_enabled]" <?php checked( $input['registration_enabled'] ); ?>> Anmeldung über die Website</label></p>
			<p class="dfk-not-coffeedate"><label><input type="checkbox" name="dfk_event[waitlist_enabled]" <?php checked( $input['waitlist_enabled'] ); ?>> Warteliste, wenn ausgebucht</label></p>
			<p class="dfk-not-coffeedate"><label><input type="checkbox" name="dfk_event[allow_multiple_bookings]" <?php checked( $input['allow_multiple_bookings'] ); ?>> Mehrere Buchungen mit derselben E-Mail-Adresse erlauben</label></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="dfk-closes-at">Anmeldeschluss</label></th>
		<td>
			<input type="datetime-local" id="dfk-closes-at" name="dfk_event[registration_closes_at]" value="<?php echo esc_attr( $input['registration_closes_at'] ); ?>">
			<p class="description">Leer = kein eigener Anmeldeschluss.</p>
		</td>
	</tr>
	<tr class="dfk-not-coffeedate">
		<th scope="row"><label for="dfk-capacity">Maximale Teilnehmerzahl</label></th>
		<td>
			<input type="number" min="1" class="small-text" id="dfk-capacity" name="dfk_event[capacity]" value="<?php echo esc_attr( $input['capacity'] ); ?>">
			<span class="description">Leer = unbegrenzt.</span>
			<p><label><input type="checkbox" name="dfk_event[show_seats]" <?php checked( $input['show_seats'] ); ?>> Freie Plätze öffentlich anzeigen</label></p>
		</td>
	</tr>
	<tr class="dfk-not-coffeedate">
		<th scope="row"><label for="dfk-max-per-booking">Personen je Buchung</label></th>
		<td><input type="number" min="1" class="small-text" id="dfk-max-per-booking" name="dfk_event[max_per_booking]" value="<?php echo esc_attr( $input['max_per_booking'] ); ?>"> <span class="description">höchstens</span></td>
	</tr>
	<tr>
		<th scope="row">Teilnehmerkreis</th>
		<td>
			<p><label><input type="checkbox" name="dfk_event[allow_members]" <?php checked( $input['allow_members'] ); ?>> Mitglieder</label></p>
			<p><label><input type="checkbox" name="dfk_event[allow_non_members]" <?php checked( $input['allow_non_members'] ); ?>> Nichtmitglieder</label></p>
		</td>
	</tr>
	<tr class="dfk-not-coffeedate">
		<th scope="row">Hinweis</th>
		<td><label><input type="checkbox" name="dfk_event[show_media_notice]" <?php checked( $input['show_media_notice'] ); ?>> Hinweis zu Foto- und Filmaufnahmen anzeigen</label></td>
	</tr>
	<?php if ( $listUrl ) : ?>
		<tr>
			<th scope="row">Anmeldungen</th>
			<td><a href="<?php echo esc_url( $listUrl ); ?>">Anmeldeliste öffnen</a></td>
		</tr>
	<?php endif; ?>
	<tr>
		<th scope="row">Zusatzfelder</th>
		<td>
			<p class="description">
				Weitere Angaben im Anmeldeformular, z. B. Essenswunsch. Keine sensiblen Daten wie Ausweisnummern abfragen.
				<?php if ( $locked ) : ?>
					<br><strong>Es gibt schon Anmeldungen:</strong> Typ und Geltung vorhandener Felder sind fest, entfernte Felder werden nur ausgeblendet.
				<?php endif; ?>
			</p>
			<table class="widefat dfk-extra-fields">
				<thead>
					<tr><th>Bezeichnung</th><th>Typ</th><th>Gilt</th><th>Pflicht</th><th>Optionen (Auswahlfeld, eine je Zeile)</th><th><?php echo $locked ? 'Ausblenden' : 'Entfernen'; ?></th></tr>
				</thead>
				<tbody>
					<?php
					$dfk_field_row = function ( string $index, array $row, bool $fixed ) use ( $fieldTypes, $fieldScopes ): void {
						$name = 'dfk_event[extra_fields][' . $index . ']';
						?>
						<tr>
							<td>
								<input type="hidden" name="<?php echo esc_attr( $name ); ?>[key]" value="<?php echo esc_attr( $row['key'] ); ?>">
								<input type="text" class="regular-text" maxlength="200" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $row['label'] ); ?>" aria-label="Bezeichnung">
							</td>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[type]" aria-label="Typ" <?php disabled( $fixed ); ?>>
									<?php foreach ( $fieldTypes as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[scope]" aria-label="Gilt" <?php disabled( $fixed ); ?>>
									<?php foreach ( $fieldScopes as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['scope'], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[required]" aria-label="Pflicht" <?php checked( $row['required'] ); ?>></td>
							<td><textarea rows="2" cols="24" name="<?php echo esc_attr( $name ); ?>[options]" aria-label="Optionen"><?php echo esc_textarea( $row['options'] ); ?></textarea></td>
							<td><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove]" aria-label="Entfernen" <?php checked( $row['remove'] ); ?>></td>
						</tr>
						<?php
					};
					$dfk_empty = array( 'key' => '', 'label' => '', 'type' => 'text', 'scope' => 'attendee', 'required' => false, 'options' => '', 'remove' => false );
					foreach ( $input['extra_fields'] as $index => $row ) {
						$dfk_field_row( (string) $index, $row, $locked && '' !== $row['key'] );
					}
					$dfk_field_row( (string) count( $input['extra_fields'] ), $dfk_empty, false ); // eine leere Zeile für ein neues Feld
					?>
				</tbody>
			</table>
			<template id="dfk-extra-field-template"><?php $dfk_field_row( '__index__', $dfk_empty, false ); ?></template>
			<p><button type="button" class="button" id="dfk-add-extra-field" hidden>+ Weiteres Feld</button></p>
			<?php if ( $copyFrom ) : ?>
				<p>
					<label for="dfk-copy-fields">Felder übernehmen aus</label>
					<select id="dfk-copy-fields" name="dfk_event[copy_fields_from]">
						<option value="">–</option>
						<?php foreach ( $copyFrom as $id => $title ) : ?>
							<option value="<?php echo esc_attr( (string) $id ); ?>"><?php echo esc_html( $title ); ?></option>
						<?php endforeach; ?>
					</select>
					<span class="description">wird beim Speichern angehängt</span>
				</p>
			<?php endif; ?>
		</td>
	</tr>
</table>
