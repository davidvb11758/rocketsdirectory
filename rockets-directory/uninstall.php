<?php
/**
 * Uninstall cleanup for Rockets Directory.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'rockets_directory_settings' );
