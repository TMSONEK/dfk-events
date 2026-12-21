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
			<p><label><input type="checkbox" name="dfk_event[waitlist_enabled]" <?php checked( $input['waitlist_enabled'] ); ?>> Warteliste, wenn ausgebucht</label></p>
			<p><label><input type="checkbox" name="dfk_event[allow_multiple_bookings]" <?php checked( $input['allow_multiple_bookings'] ); ?>> Mehrere Buchungen mit derselben E-Mail-Adresse erlauben</label></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="dfk-closes-at">Anmeldeschluss</label></th>
		<td>
			<input type="datetime-local" id="dfk-closes-at" name="dfk_event[registration_closes_at]" value="<?php echo esc_attr( $input['registration_closes_at'] ); ?>">
			<p class="description">Leer = kein eigener Anmeldeschluss.</p>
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
