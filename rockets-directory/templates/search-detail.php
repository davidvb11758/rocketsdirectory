<?php
/**
 * Read-only player detail view.
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="rd-screen" data-rd-screen="search-detail" hidden>
	<header class="rd-screen__header">
		<button type="button" class="rd-link-back" id="rd-detail-back" data-rd-goto="search-results">&larr; <?php esc_html_e( 'Back to results', 'rockets-directory' ); ?></button>
		<h2 class="rd-screen__title" id="rd-detail-title"><?php esc_html_e( 'Player details', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead" id="rd-detail-lead"></p>
	</header>

	<p class="rd-form-error" id="rd-detail-error" hidden></p>

	<div class="rd-detail" id="rd-detail" hidden>
		<section class="rd-section">
			<h3 class="rd-detail__legend"><?php esc_html_e( 'Player', 'rockets-directory' ); ?></h3>
			<dl class="rd-detail-grid">
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Team', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="team"></dd>
				</div>
				<div class="rd-detail-item rd-detail-item--wide">
					<dt><?php esc_html_e( 'Name', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="name"></dd>
				</div>
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Phone', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="p_phone"></dd>
				</div>
				<div class="rd-detail-item rd-detail-item--wide">
					<dt><?php esc_html_e( 'Email', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="p_email"></dd>
				</div>
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Birthday', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="p_dob"></dd>
				</div>
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Jersey', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="p_jersey"></dd>
				</div>
			</dl>
		</section>

		<section class="rd-section">
			<h3 class="rd-detail__legend"><?php esc_html_e( 'Address', 'rockets-directory' ); ?></h3>
			<div class="rd-address-block" aria-label="<?php esc_attr_e( 'Mailing address', 'rockets-directory' ); ?>">
				<div data-rd-detail="address"></div>
				<div data-rd-detail="city_state_zip"></div>
				<div data-rd-detail="area_of_state"></div>
			</div>
		</section>

		<section class="rd-section">
			<h3 class="rd-detail__legend"><?php esc_html_e( 'Parents / contacts', 'rockets-directory' ); ?></h3>
			<dl class="rd-detail-grid">
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Parent 1 name', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="par1_name"></dd>
				</div>
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Parent 1 phone', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="par1_phone"></dd>
				</div>
				<div class="rd-detail-item rd-detail-item--wide">
					<dt><?php esc_html_e( 'Parent 1 email', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="par1_email"></dd>
				</div>
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Parent 2 name', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="par2_name"></dd>
				</div>
				<div class="rd-detail-item">
					<dt><?php esc_html_e( 'Parent 2 phone', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="par2_phone"></dd>
				</div>
				<div class="rd-detail-item rd-detail-item--wide">
					<dt><?php esc_html_e( 'Parent 2 email', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="par2_email"></dd>
				</div>
				<div class="rd-detail-item rd-detail-item--wide">
					<dt><?php esc_html_e( 'Additional email 4', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="add4_email"></dd>
				</div>
				<div class="rd-detail-item rd-detail-item--wide">
					<dt><?php esc_html_e( 'Additional email 5', 'rockets-directory' ); ?></dt>
					<dd data-rd-detail="add5_email"></dd>
				</div>
			</dl>
		</section>
	</div>
</section>
