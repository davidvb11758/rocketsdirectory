<?php
/**
 * Shared team option list.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical team values used in forms, search, and reports.
 */
class Teams {

	/**
	 * @return string[]
	 */
	public static function all() {
		return array(
			'11s',
			'12s',
			'13B',
			'13-1',
			'13R',
			'14B',
			'14-1',
			'14R',
			'15B',
			'15-1',
			'15R',
			'16B',
			'16-1',
			'16R',
			'17B',
			'17-1',
			'17R',
			'17ZL',
			'18-1',
			'18R',
		);
	}
}
