<?php
/**
 * Verwaltungsseite „Übersicht“: alle Veranstaltungen mit Belegung, freien Plätzen und Warteliste.
 *
 * @var bool   $past        vergangene statt kommende Veranstaltungen
 * @var array  $rows        eine Zeile je Veranstaltung
 * @var string $overviewUrl Adresse dieser Seite
 */

use DFK\Events\Model\RegistrationState;

defined( 'ABSPATH' ) || exit;

$dfk_total_booked  = array_sum( array_column( $rows, 'booked' ) );
$dfk_total_waiting = array_sum( array_column( $rows, 'waiting' ) );
?>
<div class="wrap dfk-overview">
	<h1>Übersicht der Veranstaltungen</h1>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( $overviewUrl ); ?>" class="<?php echo $past ? '' : 'current'; ?>">Kommende</a> |</li>
		<li><a href="<?php echo esc_url( add_query_arg( 'vergangen', '1', $overviewUrl ) ); ?>" class="<?php echo $past ? 'current' : ''; ?>">Vergangene</a></li>
	</ul>

	<?php if ( ! $rows ) : ?>
		<p class="clear">Keine Veranstaltungen.</p>
	<?php else : ?>
		<table class="widefat striped clear">
			<thead>
				<tr>
					<th>Beginn</th>
					<th>Veranstaltung</th>
					<th>Veranstalter</th>
					<th>Ort</th>
					<th>Anmeldeschluss</th>
					<th class="num">Angemeldet</th>
					<th class="num">Plätze</th>
					<th class="num">Frei</th>
					<th class="num">Warteliste</th>
					<th>Anmeldung</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['start'] ); ?></td>
						<td>
							<a href="<?php echo esc_url( $row['editUrl'] ); ?>"><strong><?php echo esc_html( $row['title'] ); ?></strong></a>
							<?php if ( $row['draft'] ) : ?>
								<span class="dfk-draft">Entwurf</span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $row['unit'] ); ?></td>
						<td><?php echo esc_html( $row['place'] ); ?></td>
						<td><?php echo esc_html( $row['closes'] ); ?></td>
						<td class="num"><a href="<?php echo esc_url( $row['listUrl'] ); ?>"><?php echo esc_html( (string) $row['booked'] ); ?></a></td>
						<td class="num"><?php echo esc_html( null === $row['capacity'] ? '–' : (string) $row['capacity'] ); ?></td>
						<td class="num"><?php echo esc_html( null === $row['free'] ? 'unbegrenzt' : (string) $row['free'] ); ?></td>
						<td class="num"><?php echo $row['waiting'] ? '<a href="' . esc_url( $row['listUrl'] ) . '"><strong>' . esc_html( (string) $row['waiting'] ) . '</strong></a>' : '0'; ?></td>
						<td><span class="dfk-state dfk-state-<?php echo esc_attr( $row['state']->value ); ?>"><?php echo esc_html( $row['state']->label() ); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr>
					<th colspan="5"><?php echo esc_html( count( $rows ) . ' Veranstaltung(en)' ); ?></th>
					<th class="num"><?php echo esc_html( (string) $dfk_total_booked ); ?></th>
					<th colspan="2"></th>
					<th class="num"><?php echo esc_html( (string) $dfk_total_waiting ); ?></th>
					<th></th>
				</tr>
			</tfoot>
		</table>
		<p class="description">Angemeldet = belegte Plätze ohne Warteliste und Stornierte. Ein Klick auf die Zahl öffnet die Anmeldeliste.<?php echo $past ? ' Anmeldungen werden 30 Tage nach der Veranstaltung gelöscht.' : ''; ?></p>
	<?php endif; ?>
</div>
<style>
	.dfk-overview .num { text-align: right; }
	.dfk-overview .dfk-draft { margin-left: 6px; padding: 1px 6px; border-radius: 3px; background: #dcdcde; font-size: 12px; }
	.dfk-overview .dfk-state { display: inline-block; padding: 1px 8px; border-radius: 10px; background: #dcdcde; white-space: nowrap; }
	.dfk-overview .dfk-state-open { background: #d1e7dd; }
	.dfk-overview .dfk-state-waitlist,
	.dfk-overview .dfk-state-full { background: #f8d7da; }
	.dfk-overview .dfk-state-cancelled { background: #f8d7da; text-decoration: line-through; }
</style>
