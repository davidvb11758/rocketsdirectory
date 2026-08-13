<?php
/**
 * Search results table.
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

	<div class="rd-table-wrap" id="rd-results-table-wrap" hidden>
		<table class="rd-table" id="rd-results-table">
			<thead>
				<tr>
					<th scope="col">
						<button type="button" class="rd-th-sort" data-rd-sort="team">
							<?php esc_html_e( 'Team', 'rockets-directory' ); ?>
							<span class="rd-th-sort__icon" aria-hidden="true"></span>
						</button>
					</th>
					<th scope="col">
						<button type="button" class="rd-th-sort" data-rd-sort="name">
							<?php esc_html_e( 'Player name', 'rockets-directory' ); ?>
							<span class="rd-th-sort__icon" aria-hidden="true"></span>
						</button>
					</th>
					<th scope="col">
						<button type="button" class="rd-th-sort" data-rd-sort="phone">
							<?php esc_html_e( 'Phone', 'rockets-directory' ); ?>
							<span class="rd-th-sort__icon" aria-hidden="true"></span>
						</button>
					</th>
					<th scope="col">
						<button type="button" class="rd-th-sort" data-rd-sort="area">
							<?php esc_html_e( 'Area of state', 'rockets-directory' ); ?>
							<span class="rd-th-sort__icon" aria-hidden="true"></span>
						</button>
					</th>
				</tr>
			</thead>
			<tbody id="rd-result-list"></tbody>
		</table>
	</div>
</section>
