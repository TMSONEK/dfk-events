<?php
/**
 * Eine Veranstaltung als Karte (Übersicht und Shortcode-Liste).
 *
 * @var array $card Werte vom FrontendController::cards()
 */

defined( 'ABSPATH' ) || exit;
?>
<article class="dfk-card">
	<a class="dfk-card-image" href="<?php echo esc_url( $card['url'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML von WordPress ?>
		<span class="dfk-badge-date">
			<span class="dfk-badge-month"><?php echo esc_html( $card['month'] ); ?></span>
			<span class="dfk-badge-day"><?php echo esc_html( $card['day'] ); ?></span>
		</span>
	</a>
	<div class="dfk-card-body">
		<p class="dfk-card-meta">
			<?php if ( $card['unit'] ) : ?>
				<span class="dfk-tag"><?php echo esc_html( $card['unit'] ); ?></span>
			<?php endif; ?>
			<?php if ( $card['format'] ) : ?>
				<span class="dfk-tag dfk-tag-light"><?php echo esc_html( $card['format'] ); ?></span>
			<?php endif; ?>
			<?php if ( $card['status'] ) : ?>
				<span class="dfk-tag dfk-tag-status"><?php echo esc_html( $card['status'] ); ?></span>
			<?php endif; ?>
			<?php if ( $card['cost'] ) : ?>
				<span class="dfk-tag dfk-tag-light"><?php echo esc_html( $card['cost'] ); ?></span>
			<?php endif; ?>
			<span class="dfk-time"><?php echo esc_html( $card['when'] ); ?></span>
		</p>
		<h2 class="dfk-card-title"><a href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( $card['title'] ); ?></a></h2>
		<p class="dfk-card-excerpt"><?php echo esc_html( $card['excerpt'] ); ?></p>
		<?php if ( $card['buttonLabel'] ) : ?>
			<a class="dfk-button-outline" href="<?php echo esc_url( $card['url'] . '#anmeldung' ); ?>"><?php echo esc_html( $card['buttonLabel'] ); ?> →</a>
		<?php endif; ?>
	</div>
</article>
