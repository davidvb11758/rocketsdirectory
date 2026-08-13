<?php
/**
 * Search / filter gate — pick one field and value.
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rd_search_teams = array(
	'11s', '12s', '13B', '13-1', '13R', '14B', '14-1', '14R', '15B', '15-1', '15R',
	'16B', '16-1', '16R', '17B', '17-1', '17R', '17ZL', '18-1', '18R',
);
$rd_search_areas = array(
	'Iowa City / Coralville / North Liberty',
	'Cedar Rapids / Marion',
	'Cedar Falls',
	'Central City / Manchester',
	'Des Moines',
	'Dubuque',
	'Durant / Tipton / Wilton',
	'Fort Madison / Keokuk / Burlington',
	'Quad Cities',
	'Williamsburg / Victor / Belle Plaine',
	'somewhere else',
);
?>
<section class="rd-screen" data-rd-screen="search" hidden>
	<header class="rd-screen__header">
		<button type="button" class="rd-link-back" data-rd-goto="gate">&larr; <?php esc_html_e( 'Back', 'rockets-directory' ); ?></button>
		<h2 class="rd-screen__title"><?php esc_html_e( 'Find Players', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead">
			<?php esc_html_e( 'Choose one filter, enter a value, then view matching active records.', 'rockets-directory' ); ?>
		</p>
	</header>

	<form class="rd-form" id="rd-search-form" novalidate>
		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Filter by', 'rockets-directory' ); ?></legend>
			<div class="rd-filter-options" role="radiogroup" aria-label="<?php esc_attr_e( 'Filter field', 'rockets-directory' ); ?>">
				<label class="rd-filter-option">
					<input type="radio" name="field" value="p_fname" checked />
					<span><?php esc_html_e( 'First name', 'rockets-directory' ); ?></span>
				</label>
				<label class="rd-filter-option">
					<input type="radio" name="field" value="p_lname" />
					<span><?php esc_html_e( 'Last name', 'rockets-directory' ); ?></span>
				</label>
				<label class="rd-filter-option">
					<input type="radio" name="field" value="team" />
					<span><?php esc_html_e( 'Team', 'rockets-directory' ); ?></span>
				</label>
				<label class="rd-filter-option">
					<input type="radio" name="field" value="area_of_state" />
					<span><?php esc_html_e( 'Area of state', 'rockets-directory' ); ?></span>
				</label>
			</div>

			<div class="rd-grid rd-grid--search">
				<div class="rd-field rd-field--wide" id="rd-search-text-wrap">
					<label for="rd_search_text"><?php esc_html_e( 'Search text', 'rockets-directory' ); ?></label>
					<input type="text" id="rd_search_text" name="value_text" maxlength="40" placeholder="<?php esc_attr_e( 'Type part of the name', 'rockets-directory' ); ?>" autocomplete="off" />
				</div>

				<div class="rd-field rd-field--wide" id="rd-search-team-wrap" hidden>
					<label for="rd_search_team"><?php esc_html_e( 'Team', 'rockets-directory' ); ?></label>
					<select id="rd_search_team" name="value_team">
						<option value=""><?php esc_html_e( '— Select team —', 'rockets-directory' ); ?></option>
						<?php foreach ( $rd_search_teams as $team ) : ?>
							<option value="<?php echo esc_attr( $team ); ?>"><?php echo esc_html( $team ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="rd-field rd-field--wide" id="rd-search-area-wrap" hidden>
					<label for="rd_search_area"><?php esc_html_e( 'Area of state', 'rockets-directory' ); ?></label>
					<select id="rd_search_area" name="value_area">
						<option value=""><?php esc_html_e( '— Select area —', 'rockets-directory' ); ?></option>
						<?php foreach ( $rd_search_areas as $area ) : ?>
							<option value="<?php echo esc_attr( $area ); ?>"><?php echo esc_html( $area ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</fieldset>

		<p class="rd-form-error" id="rd-search-error" hidden></p>

		<div class="rd-actions rd-actions--stack">
			<button type="submit" class="rd-btn rd-btn--primary" id="rd-search-btn">
				<?php esc_html_e( 'Search', 'rockets-directory' ); ?>
			</button>
		</div>
	</form>
</section>
