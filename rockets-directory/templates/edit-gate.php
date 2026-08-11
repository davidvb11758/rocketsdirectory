<?php
/**
 * Edit gate: enter Player ID to load a record.
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="rd-screen" data-rd-screen="edit-gate" hidden>
	<header class="rd-screen__header">
		<button type="button" class="rd-link-back" data-rd-goto="gate">&larr; <?php esc_html_e( 'Back', 'rockets-directory' ); ?></button>
		<h2 class="rd-screen__title"><?php esc_html_e( 'Edit Player/Coach', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead"><?php esc_html_e( 'Enter the Player ID to load the record.', 'rockets-directory' ); ?></p>
	</header>

	<form class="rd-form" id="rd-edit-gate-form" novalidate>
		<div class="rd-grid">
			<div class="rd-field rd-field--wide">
				<label for="rd_eg_pid"><?php esc_html_e( 'Player ID', 'rockets-directory' ); ?></label>
				<input type="text" id="rd_eg_pid" name="p_id" maxlength="10" required autocomplete="off" autocapitalize="characters" spellcheck="false" />
				<p class="rd-field-hint">
					<?php
					esc_html_e(
						'Player ID is: First 2 char of first name + First 2 char of last name + mmdd (from players birthday). For example DaRo1225.',
						'rockets-directory'
					);
					?>
				</p>
			</div>
		</div>
		<p class="rd-form-error" id="rd-edit-gate-error" hidden></p>
		<div class="rd-actions">
			<button type="submit" class="rd-btn rd-btn--primary"><?php esc_html_e( 'Load Player', 'rockets-directory' ); ?></button>
		</div>
	</form>
</section>
