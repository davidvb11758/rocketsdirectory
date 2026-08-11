<?php
/**
 * Player ID generation and normalization.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds and normalizes p_id values.
 *
 * User-facing IDs are always the base form (no -1/-2). Admin may append
 * suffixes manually in Supabase for rare multi-team cases.
 */
class Player_Id {

	/**
	 * Generate base player ID from name and DOB.
	 *
	 * Format: first 2 of first + first 2 of last + MMDD (uppercase).
	 *
	 * @param string $fname First name.
	 * @param string $lname Last name.
	 * @param string $dob   Date of birth (Y-m-d or parseable).
	 * @return string|\WP_Error
	 */
	public static function generate( $fname, $lname, $dob ) {
		$fname = self::letters_only( $fname );
		$lname = self::letters_only( $lname );

		if ( strlen( $fname ) < 2 || strlen( $lname ) < 2 ) {
			return new \WP_Error(
				'invalid_name',
				__( 'First and last name must each contain at least 2 letters.', 'rockets-directory' )
			);
		}

		$ts = strtotime( $dob );
		if ( false === $ts ) {
			return new \WP_Error(
				'invalid_dob',
				__( 'Please enter a valid date of birth.', 'rockets-directory' )
			);
		}

		$mmdd = gmdate( 'md', $ts );
		$ff   = function_exists( 'mb_substr' ) ? mb_substr( $fname, 0, 2 ) : substr( $fname, 0, 2 );
		$ll   = function_exists( 'mb_substr' ) ? mb_substr( $lname, 0, 2 ) : substr( $lname, 0, 2 );
		$id   = strtoupper( $ff . $ll . $mmdd );

		return $id;
	}

	/**
	 * Normalize a user-entered Player ID for lookup.
	 *
	 * @param string $raw Raw input.
	 * @return string|\WP_Error
	 */
	public static function normalize( $raw ) {
		$id = strtoupper( preg_replace( '/\s+/', '', (string) $raw ) );

		if ( '' === $id ) {
			return new \WP_Error(
				'empty_id',
				__( 'Please enter a Player ID.', 'rockets-directory' )
			);
		}

		if ( strlen( $id ) > 10 ) {
			return new \WP_Error(
				'id_too_long',
				__( 'Player ID is too long.', 'rockets-directory' )
			);
		}

		return $id;
	}

	/**
	 * Strip non-letter characters for ID generation.
	 *
	 * @param string $value Input.
	 * @return string
	 */
	private static function letters_only( $value ) {
		$value = trim( (string) $value );
		// Keep Unicode letters if available; fall back to A-Z.
		$stripped = preg_replace( '/[^\p{L}]/u', '', $value );
		if ( null === $stripped || '' === $stripped ) {
			$stripped = preg_replace( '/[^a-zA-Z]/', '', $value );
		}
		return (string) $stripped;
	}
}
