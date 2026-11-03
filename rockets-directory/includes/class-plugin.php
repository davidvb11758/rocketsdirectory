<?php
/**
 * Main plugin bootstrap: shortcode, assets, settings, AJAX.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin entry point.
 */
class Plugin {

	/**
	 * Register WordPress hooks.
	 */
	public function register() {
		$settings = new Settings();
		$settings->register();

		$conflicts = new Conflicts_Report();
		$conflicts->register();

		$ajax = new Ajax();
		$ajax->register();

		add_shortcode( 'rockets_directory', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register front-end CSS/JS (enqueued only when shortcode is present).
	 */
	public function register_assets() {
		wp_register_style(
			'rockets-directory',
			ROCKETS_DIR_URL . 'assets/css/directory.css',
			array(),
			ROCKETS_DIR_VERSION
		);

		wp_register_script(
			'rockets-directory',
			ROCKETS_DIR_URL . 'assets/js/directory.js',
			array(),
			ROCKETS_DIR_VERSION,
			true
		);
	}

	/**
	 * Shortcode callback: [rockets_directory]
	 *
	 * @return string
	 */
	public function render_shortcode() {
		wp_enqueue_style( 'rockets-directory' );
		wp_enqueue_script( 'rockets-directory' );

		wp_localize_script(
			'rockets-directory',
			'rocketsDirectory',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'rockets_directory' ),
				'i18n'    => array(
					'loginRequired' => __( 'Please log in to manage player records.', 'rockets-directory' ),
					'saving'        => __( 'Saving…', 'rockets-directory' ),
					'loading'       => __( 'Loading…', 'rockets-directory' ),
					'saved'         => __( 'Player saved successfully.', 'rockets-directory' ),
					'errorGeneric'  => __( 'Something went wrong. Please try again.', 'rockets-directory' ),
					'notFound'      => __( 'No player found with that Player ID.', 'rockets-directory' ),
					'idTaken'       => __( 'A player with this ID already exists. Contact an admin if you need a second-team record.', 'rockets-directory' ),
					'searchValue'   => __( 'Enter or select a filter value.', 'rockets-directory' ),
					'resultsCount'  => __( '%d active record(s) found. Select a row to view details.', 'rockets-directory' ),
					'noPhone'       => __( '—', 'rockets-directory' ),
				),
			)
		);

		ob_start();

		if ( ! is_user_logged_in() ) {
			$login_url = wp_login_url( get_permalink() );
			echo '<div class="rd-app"><div class="rd-notice rd-notice--info">';
			echo esc_html__( 'Please log in to manage player records.', 'rockets-directory' );
			echo ' <a href="' . esc_url( $login_url ) . '">' . esc_html__( 'Log in', 'rockets-directory' ) . '</a>';
			echo '</div></div>';
			return ob_get_clean();
		}

		$settings = Settings::get();
		if ( empty( $settings['supabase_url'] ) || empty( $settings['service_role_key'] ) ) {
			echo '<div class="rd-app"><div class="rd-notice rd-notice--error">';
			echo esc_html__( 'Rockets Directory is not configured. An administrator must add Supabase credentials under Rockets Directory → Settings.', 'rockets-directory' );
			echo '</div></div>';
			return ob_get_clean();
		}

		echo '<div class="rd-app" id="rd-app" data-screen="gate">';
		$this->load_template( 'gate' );
		$this->load_template( 'create-gate' );
		$this->load_template( 'edit-gate' );
		$this->load_template( 'form-player' );
		$this->load_template( 'search' );
		$this->load_template( 'search-results' );
		$this->load_template( 'search-detail' );
		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Include a template file.
	 *
	 * @param string $name Template basename without .php.
	 */
	private function load_template( $name ) {
		$path = ROCKETS_DIR_PATH . 'templates/' . $name . '.php';
		if ( file_exists( $path ) ) {
			include $path;
		}
	}
}
