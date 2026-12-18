<?php
/**
 * Übersicht der kommenden Veranstaltungen.
 *
 * @var array $view Werte vom FrontendController
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="dfk-container">
	<h1 class="dfk-page-title">Veranstaltungen</h1>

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
		<label>
			<span>Veranstalter</span>
			<select name="veranstalter">
				<option value="0">Alle</option>
				<?php foreach ( $view['unitOptions'] as $value => $label ) : ?>
					<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $view['unitId'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<button type="submit" class="dfk-button">Filtern</button>
		<?php if ( $view['isFiltered'] ) : ?>
			<a class="dfk-filter-reset" href="<?php echo esc_url( $view['actionUrl'] ); ?>">Filter zurücksetzen</a>
		<?php endif; ?>
	</form>

	<?php if ( ! $view['cards'] ) : ?>
		<p class="dfk-empty">Zurzeit sind keine passenden Veranstaltungen geplant.</p>
	<?php endif; ?>

	<?php foreach ( $view['cards'] as $card ) : ?>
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
					<?php if ( $card['online'] ) : ?>
						<span class="dfk-tag dfk-tag-light">Online</span>
					<?php endif; ?>
					<?php if ( $card['status'] ) : ?>
						<span class="dfk-tag dfk-tag-status"><?php echo esc_html( $card['status'] ); ?></span>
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
	<?php endforeach; ?>
</div>
