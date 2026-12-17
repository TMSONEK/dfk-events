<?php
/**
 * Zusätzliche Felder am Veranstalter. WordPress erwartet beim Bearbeiten Tabellenzeilen,
 * beim Anlegen div-Blöcke.
 *
 * @var bool  $isEdit
 * @var array $unit  type, active, mvId, email
 * @var array $types Schlüssel => Bezeichnung
 */

defined( 'ABSPATH' ) || exit;

$open   = $isEdit ? '<tr class="form-field"><th scope="row">' : '<div class="form-field">';
$middle = $isEdit ? '</th><td>' : '';
$close  = $isEdit ? '</td></tr>' : '</div>';

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $open, $middle, $close sind feste Texte
?>
<?php echo $open; ?>
<label for="dfk-unit-type">Typ</label>
<?php echo $middle; ?>
<select id="dfk-unit-type" name="dfk_unit[type]">
	<?php foreach ( $types as $key => $label ) : ?>
		<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $unit['type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
	<?php endforeach; ?>
</select>
<?php echo $close; ?>

<?php echo $open; ?>
<label for="dfk-unit-mv-id">MV-Nummer</label>
<?php echo $middle; ?>
<input type="number" min="1" id="dfk-unit-mv-id" name="dfk_unit[mv_id]" value="<?php echo esc_attr( $unit['mvId'] ? (string) $unit['mvId'] : '' ); ?>">
<p class="description">InterneID aus T_Veranstalter</p>
<?php echo $close; ?>

<?php echo $open; ?>
<label for="dfk-unit-email">E-Mail</label>
<?php echo $middle; ?>
<input type="email" id="dfk-unit-email" name="dfk_unit[email]" value="<?php echo esc_attr( $unit['email'] ); ?>">
<p class="description">Leer = zentrale Kontaktadresse</p>
<?php echo $close; ?>

<?php echo $open; ?>
<label for="dfk-unit-active">Aktiv</label>
<?php echo $middle; ?>
<input type="checkbox" id="dfk-unit-active" name="dfk_unit[active]" <?php checked( $unit['active'] ); ?>>
<p class="description">Für neue Veranstaltungen wählbar</p>
<?php echo $close; ?>
