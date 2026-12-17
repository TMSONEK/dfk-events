<?php
/**
 * Verwaltungsseite „Veranstaltungsorte“: Formular und Liste.
 *
 * @var array                    $input   Feldwerte des Formulars, id 0 = neuer Ort
 * @var DFK\Events\Model\Venue[] $venues  alle Orte
 * @var array|false              $result  Rückmeldung des letzten Speicherns (errors, warning, success)
 * @var string                   $pageUrl Adresse dieser Seite
 * @var string                   $action  Name der admin-post-Aktion
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1>Veranstaltungsorte</h1>

	<?php if ( ! empty( $result['errors'] ) ) : ?>
		<div class="notice notice-error">
			<p><strong>Der Ort wurde nicht gespeichert:</strong></p>
			<ul class="ul-disc">
				<?php foreach ( $result['errors'] as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php elseif ( ! empty( $result['warning'] ) ) : ?>
		<div class="notice notice-warning"><p><?php echo esc_html( $result['warning'] ); ?></p></div>
	<?php elseif ( ! empty( $result['success'] ) ) : ?>
		<div class="notice notice-success"><p><?php echo esc_html( $result['success'] ); ?></p></div>
	<?php endif; ?>

	<h2><?php echo $input['id'] ? 'Ort bearbeiten' : 'Neuer Ort'; ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
		<input type="hidden" name="venue[id]" value="<?php echo esc_attr( (string) $input['id'] ); ?>">
		<?php wp_nonce_field( $action ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="dfk-name">Name</label></th>
				<td><input type="text" class="regular-text" id="dfk-name" name="venue[name]" maxlength="255" required value="<?php echo esc_attr( $input['name'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="dfk-street">Straße und Hausnummer</label></th>
				<td><input type="text" class="regular-text" id="dfk-street" name="venue[street]" maxlength="255" value="<?php echo esc_attr( $input['street'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="dfk-postal-code">PLZ und Ort</label></th>
				<td>
					<input type="text" size="5" id="dfk-postal-code" name="venue[postal_code]" maxlength="5" value="<?php echo esc_attr( $input['postal_code'] ); ?>">
					<input type="text" name="venue[city]" aria-label="Ort" maxlength="255" required value="<?php echo esc_attr( $input['city'] ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="dfk-lat">Breite und Länge</label></th>
				<td>
					<input type="text" size="12" id="dfk-lat" name="venue[lat]" value="<?php echo esc_attr( $input['lat'] ); ?>">
					<input type="text" size="12" name="venue[lng]" aria-label="Länge" value="<?php echo esc_attr( $input['lng'] ); ?>">
					<p class="description">Leer lassen: Die Koordinaten werden beim Speichern aus der Adresse ermittelt.</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="dfk-directions">Anfahrt</label></th>
				<td><textarea class="large-text" rows="4" id="dfk-directions" name="venue[directions]"><?php echo esc_textarea( $input['directions'] ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row">Aktiv</th>
				<td><label><input type="checkbox" name="venue[is_active]" <?php checked( $input['is_active'] ); ?>> Für neue Veranstaltungen wählbar</label></td>
			</tr>
		</table>
		<p class="submit">
			<button type="submit" class="button button-primary">Ort speichern</button>
			<?php if ( $input['id'] ) : ?>
				<a class="button" href="<?php echo esc_url( $pageUrl ); ?>">Abbrechen</a>
			<?php endif; ?>
		</p>
	</form>

	<h2>Alle Orte</h2>
	<table class="widefat striped">
		<thead>
			<tr><th>Name</th><th>Adresse</th><th>Koordinaten</th><th>Aktiv</th></tr>
		</thead>
		<tbody>
			<?php if ( ! $venues ) : ?>
				<tr><td colspan="4">Noch keine Orte angelegt.</td></tr>
			<?php endif; ?>
			<?php foreach ( $venues as $venue ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( add_query_arg( 'venue', $venue->id, $pageUrl ) ); ?>"><strong><?php echo esc_html( $venue->name ); ?></strong></a></td>
					<td><?php echo esc_html( trim( $venue->street . ', ' . $venue->postalCode . ' ' . $venue->city, ', ' ) ); ?></td>
					<td>
						<?php if ( null === $venue->lat ) : ?>
							<strong>fehlen</strong>
						<?php else : ?>
							<?php echo esc_html( number_format( $venue->lat, 6, ',', '' ) . ' / ' . number_format( (float) $venue->lng, 6, ',', '' ) ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo $venue->isActive ? 'Ja' : 'Nein'; ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
