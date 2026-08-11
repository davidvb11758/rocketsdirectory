<?php
/**
 * Create gate: First, Last, DOB before creating the record.
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="rd-screen" data-rd-screen="create-gate" hidden>
	<header class="rd-screen__header">
		<button type="button" class="rd-link-back" data-rd-goto="gate">&larr; <?php esc_html_e( 'Back', 'rockets-directory' ); ?></button>
		<h2 class="rd-screen__title"><?php esc_html_e( 'Create New Player/Coach', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead"><?php esc_html_e( 'Enter the player’s name and date of birth to start a new record.', 'rockets-directory' ); ?></p>
	</header>

	<form class="rd-form" id="rd-create-gate-form" novalidate>
		<div class="rd-grid">
			<div class="rd-field">
				<label for="rd_cg_fname"><?php esc_html_e( 'Player’s first name', 'rockets-directory' ); ?></label>
				<input type="text" id="rd_cg_fname" name="p_fname" maxlength="20" required autocomplete="given-name" />
			</div>
			<div class="rd-field">
				<label for="rd_cg_lname"><?php esc_html_e( 'Player’s last name', 'rockets-directory' ); ?></label>
				<input type="text" id="rd_cg_lname" name="p_lname" maxlength="20" required autocomplete="family-name" />
			</div>
			<div class="rd-field">
				<label for="rd_cg_dob"><?php esc_html_e( 'Player’s birthday', 'rockets-directory' ); ?></label>
				<input type="date" id="rd_cg_dob" name="p_dob" required />
			</div>
		</div>
		<p class="rd-form-error" id="rd-create-gate-error" hidden></p>
		<div class="rd-actions">
			<button type="submit" class="rd-btn rd-btn--primary"><?php esc_html_e( 'Continue', 'rockets-directory' ); ?></button>
		</div>
	</form>
</section>
