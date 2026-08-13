<?php
/**
 * Search results list.
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="rd-screen" data-rd-screen="search-results" hidden>
	<header class="rd-screen__header">
		<button type="button" class="rd-link-back" data-rd-goto="search">&larr; <?php esc_html_e( 'Change filter', 'rockets-directory' ); ?></button>
		<h2 class="rd-screen__title"><?php esc_html_e( 'Results', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead" id="rd-results-lead"></p>
	</header>

	<p class="rd-form-error" id="rd-results-error" hidden></p>
	<p class="rd-notice rd-notice--info" id="rd-results-empty" hidden>
		<?php esc_html_e( 'No active players matched that filter.', 'rockets-directory' ); ?>
	</p>

	<ul class="rd-result-list" id="rd-result-list" role="list"></ul>
</section>
