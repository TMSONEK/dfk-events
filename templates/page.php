<?php
/**
 * Rahmen für Übersicht und Detailseite: Kopf und Fuß vom Theme, Inhalt vom FrontendController.
 * Klassische Themes wie Astra liefern Kopf und Fuß über get_header()/get_footer(),
 * Block-Themes über ihre Vorlagenteile "header" und "footer".
 */

defined( 'ABSPATH' ) || exit;

if ( ! wp_is_block_theme() ) {
	get_header();
	echo '<main id="primary" class="dfk-events">';
	do_action( 'dfk_events_content' );
	echo '</main>';
	get_footer();
	return;
}

// Vorlagenteile vor wp_head() erzeugen, damit deren Block-Styles im Kopf landen.
ob_start();
block_template_part( 'header' );
$dfk_header = ob_get_clean();
ob_start();
block_template_part( 'footer' );
$dfk_footer = ob_get_clean();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo $dfk_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML des Themes ?>
	<main id="primary" class="dfk-events">
		<?php do_action( 'dfk_events_content' ); ?>
	</main>
	<?php echo $dfk_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML des Themes ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
