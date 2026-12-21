<?php
/**
 * Zeile „Zusatzfelder“, gemeinsam für die Masken Veranstaltung und Coffeedate.
 * Verwendet $input, $locked, $copyFrom, $fieldTypes und $fieldScopes der Maske.
 */

defined( 'ABSPATH' ) || exit;
?>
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
