<?php
/**
 * Plugin Name: Rockets Directory
 * Description: Player directory data entry for Rockets — Create/Edit players via Supabase (schema app_directory).
 * Version: 1.0.11
 * Author: Rockets Directory
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: rockets-directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ROCKETS_DIR_VERSION', '1.0.11' );
define( 'ROCKETS_DIR_FILE', __FILE__ );
define( 'ROCKETS_DIR_PATH', plugin_dir_path( __FILE__ ) );
define( 'ROCKETS_DIR_URL', plugin_dir_url( __FILE__ ) );
define( 'ROCKETS_DIR_SCHEMA', 'app_directory' );
define( 'ROCKETS_DIR_TABLE', 'players' );

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Rockets_Directory\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$relative = strtolower( str_replace( '_', '-', $relative ) );
		$parts    = explode( '\\', $relative );
		$file     = 'class-' . array_pop( $parts ) . '.php';
		$path     = ROCKETS_DIR_PATH . 'includes/';

		if ( ! empty( $parts ) ) {
			$path .= implode( '/', $parts ) . '/';
		}

		$path .= $file;

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
);

/**
 * Bootstrap the plugin.
 */
function rockets_directory_init() {
	$plugin = new Rockets_Directory\Plugin();
	$plugin->register();
}
add_action( 'plugins_loaded', 'rockets_directory_init' );
