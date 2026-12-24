<?php
/**
 * Detailseite einer Veranstaltung.
 *
 * @var array $view Werte vom FrontendController
 */

defined( 'ABSPATH' ) || exit;

the_post(); // für the_content()
?>
<header class="dfk-head">
	<div class="dfk-container dfk-head-inner">
		<div class="dfk-head-main">
			<?php if ( $view['status'] ) : ?>
				<p><span class="dfk-tag dfk-tag-status"><?php echo esc_html( $view['status'] ); ?></span></p>
			<?php endif; ?>
			<h1 class="dfk-title"><?php echo esc_html( $view['title'] ); ?></h1>
			<dl class="dfk-facts">
				<div>
					<dt>Datum</dt>
					<dd><?php echo esc_html( $view['date'] ); ?></dd>
				</div>
				<div>
					<dt>Zeit</dt>
					<dd><?php echo esc_html( $view['time'] ); ?></dd>
				</div>
				<div>
					<dt>Lokation</dt>
					<dd>
						<?php foreach ( $view['location'] as $line ) : ?>
							<?php echo esc_html( $line ); ?><br>
						<?php endforeach; ?>
					</dd>
				</div>
				<?php if ( $view['cost'] ) : ?>
					<div>
						<dt>Kostenbeitrag</dt>
						<dd><?php echo esc_html( $view['cost'] ); ?></dd>
					</div>
				<?php endif; ?>
			</dl>
		</div>
		<div class="dfk-share">
			<p class="dfk-share-title">Teilen Sie dieses Event</p>
			<a class="dfk-share-linkedin" href="<?php echo esc_url( $view['shareLinkedin'] ); ?>" target="_blank" rel="noopener">LinkedIn</a>
			<a class="dfk-share-facebook" href="<?php echo esc_url( $view['shareFacebook'] ); ?>" target="_blank" rel="noopener">Facebook</a>
			<a class="dfk-share-whatsapp" href="<?php echo esc_url( $view['shareWhatsapp'] ); ?>" target="_blank" rel="noopener">WhatsApp</a>
			<button type="button" class="dfk-share-print" onclick="window.print()">Drucken</button>
		</div>
	</div>
</header>

<div class="dfk-container dfk-layout">
	<div class="dfk-main">
		<section class="dfk-box">
			<h2 class="dfk-box-title">Veranstaltungs Details</h2>
			<div class="dfk-content">
				<?php the_content(); ?>
			</div>

			<?php if ( $view['closes'] ) : ?>
				<p>Anmeldeschluss: <strong><?php echo esc_html( $view['closes'] ); ?></strong></p>
			<?php endif; ?>

			<?php if ( $view['paidNotice'] ) : ?>
				<p class="dfk-paid-notice"><strong><?php echo esc_html( $view['paidNotice'] ); ?></strong></p>
			<?php endif; ?>

			<?php if ( $view['cancellation'] ) : ?>
				<div class="dfk-cancellation-notice"><?php echo make_clickable( wpautop( esc_html( $view['cancellation'] ) ) ); ?></div>
			<?php endif; ?>

			<?php if ( $view['availability'] ) : ?>
				<div id="anmeldung" class="dfk-registration">
					<p class="dfk-availability"><?php echo esc_html( $view['availability'] ); ?></p>
					<?php
					$form = $view['form'];
					require __DIR__ . '/booking-form.php';
					?>
				</div>
			<?php endif; ?>

			<?php if ( $view['mediaNotice'] ) : ?>
				<?php
				// reiner Text aus dfk_settings: erste Zeile ist die Überschrift, Mailadressen werden zu Links
				list( $dfk_heading, $dfk_text ) = array_pad( explode( "\n", trim( str_replace( "\r\n", "\n", $view['mediaNotice'] ) ), 2 ), 2, '' );
				?>
				<div class="dfk-media-notice">
					<p><strong><?php echo esc_html( $dfk_heading ); ?></strong></p>
					<?php echo make_clickable( wpautop( esc_html( trim( $dfk_text ) ) ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $view['address'] ) : ?>
				<div class="dfk-address">
					<p>
						<?php foreach ( $view['address'] as $line ) : ?>
							<?php echo esc_html( $line ); ?><br>
						<?php endforeach; ?>
					</p>
					<?php if ( $view['directions'] ) : ?>
						<p><?php echo nl2br( esc_html( $view['directions'] ) ); ?></p>
					<?php endif; ?>
					<p><a href="<?php echo esc_url( $view['mapLink'] ); ?>" target="_blank" rel="noopener">+Google Map</a></p>
					<iframe class="dfk-map" src="<?php echo esc_url( $view['mapEmbed'] ); ?>" title="Karte" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
				</div>
			<?php endif; ?>

			<?php if ( $view['previous'] || $view['next'] ) : ?>
				<nav class="dfk-pager" aria-label="Weitere Veranstaltungen">
					<?php if ( $view['previous'] ) : ?>
						<a class="dfk-pager-previous" href="<?php echo esc_url( $view['previous']['url'] ); ?>">← <?php echo esc_html( $view['previous']['title'] ); ?></a>
					<?php endif; ?>
					<?php if ( $view['next'] ) : ?>
						<a class="dfk-pager-next" href="<?php echo esc_url( $view['next']['url'] ); ?>"><?php echo esc_html( $view['next']['title'] ); ?> →</a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		</section>
	</div>

	<aside class="dfk-side">
		<div class="dfk-panel">
			<?php echo $view['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML von WordPress ?>
			<?php if ( $view['icsUrl'] ) : ?>
			<a class="dfk-button" href="<?php echo esc_url( $view['googleUrl'] ); ?>" target="_blank" rel="noopener">+ Google Calendar</a>
			<a class="dfk-button" href="<?php echo esc_url( $view['icsUrl'] ); ?>">+ iCal Export</a>
			<?php endif; ?>
		</div>
		<?php if ( $view['unitName'] ) : ?>
			<div class="dfk-panel">
				<h2 class="dfk-box-title">Veranstalter</h2>
				<p><strong>Name:</strong> <?php echo esc_html( $view['unitName'] ); ?></p>
				<?php if ( $view['unitEmail'] ) : ?>
					<p><strong>E-Mail:</strong> <a href="<?php echo esc_url( 'mailto:' . $view['unitEmail'] ); ?>"><?php echo esc_html( $view['unitEmail'] ); ?></a></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</aside>
</div>
