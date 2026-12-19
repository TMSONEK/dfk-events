<?php
/**
 * Filter und Karten der kommenden Veranstaltungen (Übersichtsseite und Shortcode ansicht="liste").
 *
 * @var array $view Werte vom FrontendController::overviewView()
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( $view['showFilter'] ) : ?>
<form class="dfk-filter" method="get" action="<?php echo esc_url( $view['actionUrl'] ); ?>">
	<label>
		<span>Zeitraum</span>
		<select name="monat">
			<option value="">Alle kommenden</option>
			<?php foreach ( $view['monthOptions'] as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $view['month'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	<?php if ( $view['unitOptions'] ) : ?>
	<label>
		<span>Veranstalter</span>
		<select name="veranstalter">
			<option value="0">Alle</option>
			<?php foreach ( $view['unitOptions'] as $value => $label ) : ?>
				<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $view['unitId'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	<?php endif; ?>
	<button type="submit" class="dfk-button">Filtern</button>
	<?php if ( $view['isFiltered'] ) : ?>
		<a class="dfk-filter-reset" href="<?php echo esc_url( $view['actionUrl'] ); ?>">Filter zurücksetzen</a>
	<?php endif; ?>
</form>
<?php endif; ?>

<?php if ( ! $view['cards'] ) : ?>
	<p class="dfk-empty">Zurzeit sind keine passenden Veranstaltungen geplant.</p>
<?php endif; ?>

<?php foreach ( $view['cards'] as $card ) : ?>
	<?php require __DIR__ . '/event-card.php'; ?>
<?php endforeach; ?>
