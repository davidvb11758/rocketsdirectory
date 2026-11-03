<?php
/**
 * Full player create / edit form (responsive multi-section).
 *
 * @package Rockets_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper to render a text field.
 *
 * @param string $name  Field name.
 * @param string $label Label.
 * @param array  $attrs Extra attributes.
 */
$rd_field = static function ( $name, $label, $attrs = array() ) {
	$type        = isset( $attrs['type'] ) ? $attrs['type'] : 'text';
	$maxlength   = isset( $attrs['maxlength'] ) ? (int) $attrs['maxlength'] : null;
	$class       = 'rd-field';
	if ( ! empty( $attrs['wide'] ) ) {
		$class .= ' rd-field--wide';
	}
	if ( ! empty( $attrs['new_row'] ) ) {
		$class .= ' rd-field--new-row';
	}
	$readonly    = ! empty( $attrs['readonly'] );
	$required    = ! empty( $attrs['required'] );
	$inputmode   = isset( $attrs['inputmode'] ) ? $attrs['inputmode'] : null;
	$value       = isset( $attrs['value'] ) ? (string) $attrs['value'] : null;
	$placeholder = isset( $attrs['placeholder'] ) ? (string) $attrs['placeholder'] : null;
	$id          = 'rd_f_' . $name;
	?>
	<div class="<?php echo esc_attr( $class ); ?>">
		<label for="<?php echo esc_attr( $id ); ?>">
			<?php echo esc_html( $label ); ?>
			<?php if ( $required ) : ?>
				<span class="rd-required" aria-hidden="true">*</span>
			<?php endif; ?>
		</label>
		<input
			type="<?php echo esc_attr( $type ); ?>"
			id="<?php echo esc_attr( $id ); ?>"
			name="<?php echo esc_attr( $name ); ?>"
			<?php if ( $maxlength ) : ?>
				maxlength="<?php echo esc_attr( (string) $maxlength ); ?>"
			<?php endif; ?>
			<?php if ( $inputmode ) : ?>
				inputmode="<?php echo esc_attr( $inputmode ); ?>"
			<?php endif; ?>
			<?php if ( null !== $placeholder && '' !== $placeholder ) : ?>
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
			<?php endif; ?>
			<?php if ( null !== $value ) : ?>
				value="<?php echo esc_attr( $value ); ?>"
			<?php endif; ?>
			<?php echo $readonly ? 'readonly' : ''; ?>
			<?php echo $required ? 'required' : ''; ?>
		/>
	</div>
	<?php
};

/**
 * Helper to render a select dropdown.
 *
 * @param string   $name    Field name.
 * @param string   $label   Label.
 * @param string[] $options Option values (value === label).
 * @param array    $attrs   Extra attributes (required, wide, new_row, blank_label).
 */
$rd_select = static function ( $name, $label, array $options, $attrs = array() ) {
	$class = 'rd-field';
	if ( ! empty( $attrs['wide'] ) ) {
		$class .= ' rd-field--wide';
	}
	if ( ! empty( $attrs['new_row'] ) ) {
		$class .= ' rd-field--new-row';
	}
	$required    = ! empty( $attrs['required'] );
	$blank_label = isset( $attrs['blank_label'] ) ? (string) $attrs['blank_label'] : '— Select —';
	$id          = 'rd_f_' . $name;
	?>
	<div class="<?php echo esc_attr( $class ); ?>">
		<label for="<?php echo esc_attr( $id ); ?>">
			<?php echo esc_html( $label ); ?>
			<?php if ( $required ) : ?>
				<span class="rd-required" aria-hidden="true">*</span>
			<?php endif; ?>
		</label>
		<select
			id="<?php echo esc_attr( $id ); ?>"
			name="<?php echo esc_attr( $name ); ?>"
			<?php echo $required ? 'required' : ''; ?>
		>
			<option value=""><?php echo esc_html( $blank_label ); ?></option>
			<?php foreach ( $options as $opt ) : ?>
				<option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<?php
};

$rd_teams = \Rockets_Directory\Teams::all();
$rd_gradyears = array( '2027', '2028', '2029', '2030', '2031', '2032', '2033', '2034', '2035', '2036', '2037', '2038' );
$rd_grades    = array( '3', '4', '5', '6', '7', '8', '9', '10', '11', '12' );
$rd_handed    = array( 'R', 'L' );
$rd_positions = array( 'OH', 'MH', 'RS', 'DS', 'S' );
$rd_states    = array( 'IA', 'IL', 'WI' );
$rd_areas     = array(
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
$rd_pract     = array( 'W', 'T', 'E' );
$rd_roles     = array( 'P', 'C' );
?>
<section class="rd-screen" data-rd-screen="form" hidden>
	<header class="rd-screen__header">
		<button type="button" class="rd-link-back" data-rd-goto="gate">&larr; <?php esc_html_e( 'Start over', 'rockets-directory' ); ?></button>
		<h2 class="rd-screen__title" id="rd-form-title"><?php esc_html_e( 'Player Record', 'rockets-directory' ); ?></h2>
		<p class="rd-screen__lead" id="rd-form-lead"></p>
	</header>

	<form class="rd-form" id="rd-player-form" novalidate>
		<input type="hidden" name="mode" id="rd_mode" value="create" />
		<input type="hidden" name="p_id" id="rd_f_p_id" value="" />
		<input type="hidden" name="teamage" id="rd_f_teamage" value="" />
		<input type="hidden" name="status" id="rd_f_status" value="a" />

		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Player', 'rockets-directory' ); ?></legend>
			<div class="rd-grid">
				<?php
				$rd_select( 'team', __( 'Team', 'rockets-directory' ), $rd_teams, array( 'required' => true ) );
				$rd_field(
					'p_fname',
					__( 'Player’s first name', 'rockets-directory' ),
					array(
						'maxlength'   => 20,
						'required'    => true,
						'placeholder' => "enter player's first name",
					)
				);
				$rd_field(
					'p_lname',
					__( 'Player’s last name', 'rockets-directory' ),
					array(
						'maxlength'   => 20,
						'required'    => true,
						'placeholder' => "enter player's last name",
					)
				);
				$rd_field(
					'p_dob',
					__( 'Player’s birthday', 'rockets-directory' ),
					array(
						'type'        => 'date',
						'required'    => true,
						'placeholder' => 'format   mm/dd/yyyy',
					)
				);
				$rd_field(
					'p_phone',
					__( 'Player’s phone', 'rockets-directory' ),
					array(
						'maxlength'   => 10,
						'inputmode'   => 'numeric',
						'placeholder' => 'eg  3191231234',
					)
				);
				$rd_field(
					'p_email',
					__( 'Player’s email', 'rockets-directory' ),
					array(
						'maxlength'   => 50,
						'type'        => 'email',
						'wide'        => true,
						'placeholder' => 'eg mary-smith@gmail.com',
					)
				);
				$rd_select( 'p_handed', __( 'Handed', 'rockets-directory' ), $rd_handed );
				$rd_select( 'p_gradyear', __( 'Grad year', 'rockets-directory' ), $rd_gradyears );
				$rd_select( 'p_grade', __( 'Grade', 'rockets-directory' ), $rd_grades );
				$rd_field(
					'p_school',
					__( 'School', 'rockets-directory' ),
					array(
						'maxlength'   => 20,
						'placeholder' => 'eg.  “CR Jefferson HS”',
					)
				);
				$rd_field(
					'p_yearsclub',
					__( 'Years club', 'rockets-directory' ),
					array(
						'maxlength'   => 1,
						'inputmode'   => 'numeric',
						'placeholder' => 'eg. 3',
					)
				);
				$rd_field(
					'p_yearsschool',
					__( 'Years school', 'rockets-directory' ),
					array(
						'maxlength'   => 1,
						'inputmode'   => 'numeric',
						'placeholder' => 'eg. 1',
					)
				);
				$rd_select( 'p_pos1', __( 'Position 1', 'rockets-directory' ), $rd_positions );
				$rd_select( 'p_pos2', __( 'Position 2', 'rockets-directory' ), $rd_positions );
				$rd_field(
					'p_height',
					__( 'Height', 'rockets-directory' ),
					array(
						'maxlength'   => 6,
						'placeholder' => 'eg.  5-11',
					)
				);
				$rd_select(
					'role',
					__( 'Role', 'rockets-directory' ),
					$rd_roles,
					array(
						'required'    => true,
						'blank_label' => 'P=Player, C=Coach',
					)
				);
				$rd_field(
					'p_jersey',
					__( 'Jersey', 'rockets-directory' ),
					array(
						'maxlength'   => 2,
						'placeholder' => 'eg. 7',
					)
				);
				$rd_field(
					'p_college_commit',
					__( 'College Commitment', 'rockets-directory' ),
					array(
						'maxlength'   => 40,
						'wide'        => true,
						'placeholder' => 'eg University of Iowa',
					)
				);
				?>
			</div>
		</fieldset>

		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Address', 'rockets-directory' ); ?></legend>
			<div class="rd-grid">
				<?php
				$rd_field(
					'address',
					__( 'Address', 'rockets-directory' ),
					array(
						'maxlength'   => 30,
						'wide'        => true,
						'placeholder' => 'eg.  123 Main St',
					)
				);
				$rd_field(
					'city',
					__( 'City', 'rockets-directory' ),
					array(
						'maxlength'   => 20,
						'placeholder' => 'eg. Coralville',
					)
				);
				$rd_select( 'state', __( 'State', 'rockets-directory' ), $rd_states );
				$rd_field(
					'zip',
					__( 'ZIP', 'rockets-directory' ),
					array(
						'maxlength'   => 5,
						'inputmode'   => 'numeric',
						'placeholder' => 'eg.  52240',
					)
				);
				$rd_select(
					'area_of_state',
					__( 'Area of state', 'rockets-directory' ),
					$rd_areas,
					array( 'wide' => true )
				);
				?>
			</div>
		</fieldset>

		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Parents / contacts', 'rockets-directory' ); ?></legend>
			<div class="rd-grid">
				<?php
				$rd_field(
					'par1_name',
					__( 'Parent 1 name', 'rockets-directory' ),
					array(
						'maxlength'   => 20,
						'placeholder' => 'eg. Sally Smith',
					)
				);
				$rd_field(
					'par1_phone',
					__( 'Parent 1 phone', 'rockets-directory' ),
					array(
						'maxlength'   => 10,
						'inputmode'   => 'numeric',
						'placeholder' => 'eg  3191231234',
					)
				);
				$rd_field(
					'par1_email',
					__( 'Parent 1 email', 'rockets-directory' ),
					array(
						'maxlength'   => 40,
						'type'        => 'email',
						'required'    => true,
						'placeholder' => 'eg mary-smith@gmail.com',
					)
				);
				$rd_field(
					'par2_name',
					__( 'Parent 2 name', 'rockets-directory' ),
					array(
						'maxlength'   => 20,
						'new_row'     => true,
						'placeholder' => 'eg. John Doe',
					)
				);
				$rd_field(
					'par2_phone',
					__( 'Parent 2 phone', 'rockets-directory' ),
					array(
						'maxlength'   => 10,
						'inputmode'   => 'numeric',
						'placeholder' => 'eg  3191231234',
					)
				);
				$rd_field(
					'par2_email',
					__( 'Parent 2 email', 'rockets-directory' ),
					array(
						'maxlength'   => 40,
						'type'        => 'email',
						'placeholder' => 'eg mary-smith@gmail.com',
					)
				);
				$rd_field(
					'add4_email',
					__( 'Additional email 4', 'rockets-directory' ),
					array(
						'maxlength'   => 40,
						'type'        => 'email',
						'wide'        => true,
						'new_row'     => true,
						'placeholder' => 'eg mary-smith@gmail.com',
					)
				);
				$rd_field(
					'add5_email',
					__( 'Additional email 5', 'rockets-directory' ),
					array(
						'maxlength'   => 40,
						'type'        => 'email',
						'wide'        => true,
						'placeholder' => 'eg mary-smith@gmail.com',
					)
				);
				?>
			</div>
		</fieldset>

		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Activities & practice', 'rockets-directory' ); ?></legend>
			<div class="rd-grid">
				<?php
				$rd_field(
					'activity1_desc',
					__( 'Activity 1', 'rockets-directory' ),
					array(
						'maxlength'   => 80,
						'wide'        => true,
						'placeholder' => 'eg. Wed.  6:30-8:00pm.  Youth Group. Sept-March. Can miss occasionally',
					)
				);
				$rd_field(
					'activity2_desc',
					__( 'Activity 2', 'rockets-directory' ),
					array(
						'maxlength'   => 80,
						'wide'        => true,
						'placeholder' => 'eg. Weekdays. 3:30-5:30pm. HS BB practice. Thurs 2:30-4:30',
					)
				);
				$rd_field( 'activity3_desc', __( 'Activity 3', 'rockets-directory' ), array( 'maxlength' => 80, 'wide' => true ) );
				$rd_select(
					'pract_w_t',
					__( 'Which day(s) are you able to practice?', 'rockets-directory' ),
					$rd_pract,
					array(
						'required'    => true,
						'wide'        => true,
						'blank_label' => 'W=Wednesday, T=Thursday, E=either',
					)
				);
				?>
			</div>
		</fieldset>

		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Tournament conflicts', 'rockets-directory' ); ?></legend>
			<div class="rd-grid">
				<?php
				$rd_field(
					'tourney_conflict1_desc',
					__( 'Conflict 1', 'rockets-directory' ),
					array(
						'maxlength'   => 80,
						'wide'        => true,
						'placeholder' => 'eg. March 10. Sister’s wedding',
					)
				);
				$rd_field(
					'tourney_conflict2_desc',
					__( 'Conflict 2', 'rockets-directory' ),
					array(
						'maxlength'   => 80,
						'wide'        => true,
						'placeholder' => 'eg. Dec 27-Jan 8. Vacation',
					)
				);
				$rd_field( 'tourney_conflict3_desc', __( 'Conflict 3', 'rockets-directory' ), array( 'maxlength' => 80, 'wide' => true ) );
				$rd_field( 'tourney_conflict4_desc', __( 'Conflict 4', 'rockets-directory' ), array( 'maxlength' => 80, 'wide' => true ) );
				?>
			</div>
		</fieldset>

		<fieldset class="rd-section">
			<legend><?php esc_html_e( 'Notes', 'rockets-directory' ); ?></legend>
			<div class="rd-grid">
				<?php
				$rd_field(
					'comments',
					__( 'Comments', 'rockets-directory' ),
					array(
						'maxlength'   => 80,
						'wide'        => true,
						'placeholder' => 'Provide any comments to Kyla or your coach',
					)
				);
				?>
			</div>
		</fieldset>

		<p class="rd-hint"><?php esc_html_e( '* Required fields', 'rockets-directory' ); ?></p>
		<p class="rd-form-error" id="rd-form-error" hidden></p>
		<p class="rd-form-success" id="rd-form-success" hidden></p>

		<div class="rd-actions rd-actions--sticky">
			<button type="submit" class="rd-btn rd-btn--primary" id="rd-save-btn">
				<?php esc_html_e( 'Save Player', 'rockets-directory' ); ?>
			</button>
		</div>
	</form>
</section>
