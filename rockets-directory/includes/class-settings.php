<?php
/**
 * Admin settings for Supabase connection.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page and option helpers.
 */
class Settings {

	const OPTION_KEY = 'rockets_directory_settings';

	/**
	 * Register admin menu and settings.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Default option values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'supabase_url'     => '',
			'anon_key'         => '',
			'service_role_key' => '',
			'schema'           => ROCKETS_DIR_SCHEMA,
			'table'            => ROCKETS_DIR_TABLE,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, self::defaults() );
	}

	/**
	 * Add Settings submenu.
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Rockets Directory', 'rockets-directory' ),
			__( 'Rockets Directory', 'rockets-directory' ),
			'manage_options',
			'rockets-directory',
			array( $this, 'render_page' ),
			'dashicons-groups',
			58
		);

		add_submenu_page(
			'rockets-directory',
			__( 'Settings', 'rockets-directory' ),
			__( 'Settings', 'rockets-directory' ),
			'manage_options',
			'rockets-directory',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register setting.
	 */
	public function register_settings() {
		register_setting(
			'rockets_directory',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$out = self::defaults();
		if ( ! is_array( $input ) ) {
			return $out;
		}

		$out['supabase_url'] = isset( $input['supabase_url'] )
			? esc_url_raw( trim( untrailingslashit( $input['supabase_url'] ) ) )
			: '';
		$out['anon_key'] = isset( $input['anon_key'] )
			? sanitize_text_field( $input['anon_key'] )
			: '';
		$out['service_role_key'] = isset( $input['service_role_key'] )
			? sanitize_text_field( $input['service_role_key'] )
			: '';
		$out['schema'] = isset( $input['schema'] ) && $input['schema'] !== ''
			? sanitize_key( $input['schema'] )
			: ROCKETS_DIR_SCHEMA;
		$out['table'] = isset( $input['table'] ) && $input['table'] !== ''
			? sanitize_key( $input['table'] )
			: ROCKETS_DIR_TABLE;

		return $out;
	}

	/**
	 * Render settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Rockets Directory Settings', 'rockets-directory' ); ?></h1>
			<p>
				<?php
				echo esc_html__(
					'Connect to your Supabase project (rocketsdirectory). Schema must be app_directory. Run includes/sql/schema.sql in the Supabase SQL editor before using the forms.',
					'rockets-directory'
				);
				?>
			</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'rockets_directory' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="rd_supabase_url"><?php esc_html_e( 'Supabase URL', 'rockets-directory' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="rd_supabase_url" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[supabase_url]" value="<?php echo esc_attr( $settings['supabase_url'] ); ?>" placeholder="https://xxxx.supabase.co" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="rd_anon_key"><?php esc_html_e( 'Anon key (optional)', 'rockets-directory' ); ?></label></th>
						<td>
							<input type="password" class="large-text" id="rd_anon_key" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[anon_key]" value="<?php echo esc_attr( $settings['anon_key'] ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Not used for writes; stored for reference only.', 'rockets-directory' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="rd_service_role_key"><?php esc_html_e( 'Service role key', 'rockets-directory' ); ?></label></th>
						<td>
							<input type="password" class="large-text" id="rd_service_role_key" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[service_role_key]" value="<?php echo esc_attr( $settings['service_role_key'] ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Used server-side only. Never expose this key in the browser.', 'rockets-directory' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="rd_schema"><?php esc_html_e( 'Schema', 'rockets-directory' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="rd_schema" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[schema]" value="<?php echo esc_attr( $settings['schema'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="rd_table"><?php esc_html_e( 'Table', 'rockets-directory' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="rd_table" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[table]" value="<?php echo esc_attr( $settings['table'] ); ?>" />
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p>
				<code>[rockets_directory]</code>
				<?php esc_html_e( '— place this shortcode on a GeneratePress page (logged-in users only).', 'rockets-directory' ); ?>
			</p>
		</div>
		<?php
	}
}
