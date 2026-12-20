<?php
/**
 * Kommende Veranstaltungen als Slider (Shortcode ansicht="slider"), z. B. für die Startseite.
 * Ohne JavaScript lässt sich die Reihe wischen bzw. scrollen; die Pfeile kommen von slider.js.
 *
 * @var array $view cards und moreUrl
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( ! $view['cards'] ) : ?>
	<p class="dfk-empty">Zurzeit sind keine Veranstaltungen geplant.</p>
<?php else : ?>
	<div class="dfk-slider">
		<div class="dfk-slider-track" tabindex="0" aria-label="Kommende Veranstaltungen">
			<?php foreach ( $view['cards'] as $card ) : ?>
				<article class="dfk-slide">
					<a class="dfk-card-image" href="<?php echo esc_url( $card['url'] ); ?>" tabindex="-1" aria-hidden="true">
						<?php echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML von WordPress ?>
						<span class="dfk-badge-date">
							<span class="dfk-badge-month"><?php echo esc_html( $card['month'] ); ?></span>
							<span class="dfk-badge-day"><?php echo esc_html( $card['day'] ); ?></span>
						</span>
					</a>
					<div class="dfk-slide-body">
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
						</p>
						<h3 class="dfk-slide-title"><a href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( $card['title'] ); ?></a></h3>
						<p class="dfk-time"><?php echo esc_html( $card['when'] ); ?></p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<button type="button" class="dfk-slider-prev" aria-label="Zurück" hidden>‹</button>
		<button type="button" class="dfk-slider-next" aria-label="Weiter" hidden>›</button>
	</div>
	<?php if ( $view['moreUrl'] ) : ?>
		<p class="dfk-slider-more"><a class="dfk-button-outline" href="<?php echo esc_url( $view['moreUrl'] ); ?>">Alle Veranstaltungen →</a></p>
	<?php endif; ?>
<?php endif; ?>
