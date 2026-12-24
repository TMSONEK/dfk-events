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

use DFK\Events\Controller\MasterDataController;
use DFK\Events\Model\EventFormat;
use DFK\Events\Model\EventStatus;

defined( 'ABSPATH' ) || exit;
?>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><label for="dfk-starts-at">Beginn</label></th>
		<td><input type="datetime-local" id="dfk-starts-at" name="dfk_event[starts_at]" value="<?php echo esc_attr( $input['starts_at'] ); ?>"></td>
	</tr>
	<tr>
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
	<tr>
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
			<button type="button" class="button dfk-quick-open" data-panel="dfk-new-venue" hidden>+ Neuer Ort</button>
			<div id="dfk-new-venue" class="card dfk-quick" data-target="dfk-venue" data-action="<?php echo esc_attr( MasterDataController::QUICK_VENUE ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( MasterDataController::QUICK_VENUE ) ); ?>" hidden>
				<h3>Neuer Ort</h3>
				<p><label>Name<br><input type="text" class="regular-text" maxlength="255" data-field="venue[name]"></label></p>
				<p><label>Straße und Hausnummer<br><input type="text" class="regular-text" maxlength="255" data-field="venue[street]"></label></p>
				<p>
					<label>PLZ <input type="text" size="5" maxlength="5" data-field="venue[postal_code]"></label>
					<label>Ort <input type="text" maxlength="255" data-field="venue[city]"></label>
				</p>
				<p><label>Anfahrt (freiwillig)<br><textarea class="large-text" rows="3" data-field="venue[directions]"></textarea></label></p>
				<p>
					<button type="button" class="button button-primary dfk-quick-save">Anlegen und auswählen</button>
					<button type="button" class="button dfk-quick-cancel">Abbrechen</button>
				</p>
			</div>
			<p class="description dfk-quick-message" role="status"></p>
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
			<button type="button" class="button dfk-quick-open" data-panel="dfk-new-unit" hidden>+ Neuer Veranstalter</button>
			<div id="dfk-new-unit" class="card dfk-quick" data-target="dfk-unit" data-action="<?php echo esc_attr( MasterDataController::QUICK_UNIT ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( MasterDataController::QUICK_UNIT ) ); ?>" hidden>
				<h3>Neuer Veranstalter</h3>
				<p><label>Name<br><input type="text" class="regular-text" maxlength="200" data-field="unit_name"></label></p>
				<p>
					<label>Typ
						<select data-field="dfk_unit[type]">
							<?php foreach ( MasterDataController::UNIT_TYPES as $type => $label ) : ?>
								<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $type, 'regionalgruppe' ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p><label>MV-Nummer (InterneID aus T_Veranstalter)<br><input type="number" min="1" data-field="dfk_unit[mv_id]"></label></p>
				<p><label>E-Mail (leer = zentrale Kontaktadresse)<br><input type="email" class="regular-text" data-field="dfk_unit[email]"></label></p>
				<input type="hidden" value="on" data-field="dfk_unit[active]">
				<p>
					<button type="button" class="button button-primary dfk-quick-save">Anlegen und auswählen</button>
					<button type="button" class="button dfk-quick-cancel">Abbrechen</button>
				</p>
			</div>
			<p class="description dfk-quick-message" role="status"></p>
		</td>
	</tr>
	<tr>
		<th scope="row">Anmeldung</th>
		<td>
			<p><label><input type="checkbox" name="dfk_event[registration_enabled]" <?php checked( $input['registration_enabled'] ); ?>> Anmeldung über die Website</label></p>
			<p><label><input type="checkbox" name="dfk_event[waitlist_enabled]" <?php checked( $input['waitlist_enabled'] ); ?>> Warteliste, wenn ausgebucht</label></p>
			<p><label><input type="checkbox" name="dfk_event[allow_multiple_bookings]" <?php checked( $input['allow_multiple_bookings'] ); ?>> Mehrere Buchungen mit derselben E-Mail-Adresse erlauben</label></p>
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
		<th scope="row"><label for="dfk-capacity">Maximale Teilnehmerzahl</label></th>
		<td>
			<input type="number" min="1" class="small-text" id="dfk-capacity" name="dfk_event[capacity]" value="<?php echo esc_attr( $input['capacity'] ); ?>">
			<span class="description">Leer = unbegrenzt.</span>
			<p><label><input type="checkbox" name="dfk_event[show_seats]" <?php checked( $input['show_seats'] ); ?>> Freie Plätze öffentlich anzeigen</label></p>
		</td>
	</tr>
	<tr>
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
	<tr>
		<th scope="row"><label for="dfk-cost-amount">Kostenbeitrag</label></th>
		<td>
			<p>
				<input type="text" inputmode="decimal" size="8" maxlength="10" id="dfk-cost-amount" name="dfk_event[cost_amount]" value="<?php echo esc_attr( $input['cost_amount'] ); ?>"> € pro Person
				<span class="description">Leer = kostenfrei.</span>
			</p>
			<p><input type="text" class="regular-text" maxlength="200" name="dfk_event[cost_note]" value="<?php echo esc_attr( $input['cost_note'] ); ?>" aria-label="Ergänzung zum Kostenbeitrag" placeholder="Ergänzung, z. B. Gäste 35 €"></p>
			<p><label><input type="checkbox" id="dfk-is-paid" name="dfk_event[is_paid]" <?php checked( $input['is_paid'] ); ?>> Abwicklung über die DFK-Kompetenz GmbH</label></p>
			<p class="description">Mit Kostenbeitrag immer (Vorgabe der Geschäftsführung), der Haken wird dann beim Speichern gesetzt.</p>
			<p><label><input type="checkbox" id="dfk-show-cancellation" name="dfk_event[show_cancellation]" <?php checked( $input['show_cancellation'] ); ?>> Stornobedingungen anzeigen</label></p>
			<p class="description">Zentraler Standardtext. Wird automatisch angehakt, sobald die Veranstaltung kostenpflichtig wird, und lässt sich abwählen.</p>
		</td>
	</tr>
	<tr>
		<th scope="row">Hinweis</th>
		<td><label><input type="checkbox" name="dfk_event[show_media_notice]" <?php checked( $input['show_media_notice'] ); ?>> Hinweis zu Foto- und Filmaufnahmen anzeigen</label></td>
	</tr>
	<?php if ( $listUrl ) : ?>
		<tr>
			<th scope="row">Anmeldungen</th>
			<td><a href="<?php echo esc_url( $listUrl ); ?>">Anmeldeliste öffnen</a></td>
		</tr>
	<?php endif; ?>
	<?php require __DIR__ . '/extra-fields-row.php'; ?>
</table>
