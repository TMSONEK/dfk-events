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
	<?php require __DIR__ . '/parts/event-list.php'; ?>
</div>
