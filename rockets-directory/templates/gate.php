<?php
/**
 * Initial gate: Create New Player/Coach vs Edit Player/Coach.
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="rd-screen" data-rd-screen="gate">
	<header class="rd-screen__header">
		<h2 class="rd-screen__title"><?php esc_html_e( 'Player/Coach Directory', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead">
			<?php esc_html_e( 'Create or edit a player record, or find and view active players.', 'rockets-directory' ); ?>
		</p>
		<p class="rd-screen__lead">
			<?php esc_html_e( 'You may return to this record and update any/all fields.', 'rockets-directory' ); ?>
		</p>
	</header>
	<div class="rd-actions rd-actions--stack">
		<button type="button" class="rd-btn rd-btn--primary" data-rd-goto="create-gate">
			<?php esc_html_e( 'Create New Player/Coach', 'rockets-directory' ); ?>
		</button>
		<button type="button" class="rd-btn rd-btn--secondary" data-rd-goto="edit-gate">
			<?php esc_html_e( 'Edit Player/Coach', 'rockets-directory' ); ?>
		</button>
		<button type="button" class="rd-btn rd-btn--secondary" data-rd-goto="search">
			<?php esc_html_e( 'Find / View Players', 'rockets-directory' ); ?>
		</button>
	</div>
</section>
