<?php
/**
 * Players repository — DB access layer only.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory\Db;

use Rockets_Directory\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CRUD (create / read / update) for app_directory.players.
 *
 * PK: p_rec_id (serial). Business unique key: p_id.
 */
class Players_Repository {

	/**
	 * Field max lengths for truncation / light constraints.
	 *
	 * @var array
	 */
	const FIELD_LENGTHS = array(
		'p_id'                   => 10,
		'team'                   => 20,
		'p_fname'                => 20,
		'p_lname'                => 20,
		'p_phone'                => 10,
		'p_email'                => 50,
		'p_handed'               => 1,
		'p_gradyear'             => 4,
		'p_grade'                => 2,
		'p_school'               => 20,
		'p_yearsclub'            => 1,
		'p_yearsschool'          => 1,
		'p_pos1'                 => 2,
		'p_pos2'                 => 2,
		'p_height'               => 6,
		'p_jersey'               => 2,
		'address'                => 30,
		'city'                   => 20,
		'state'                  => 2,
		'zip'                    => 5,
		'area_of_state'          => 40,
		'par1_name'              => 20,
		'par1_phone'             => 10,
		'par1_email'             => 40,
		'par2_name'              => 20,
		'par2_phone'             => 10,
		'par2_email'             => 40,
		'add4_email'             => 40,
		'add5_email'             => 40,
		'activity1_desc'         => 80,
		'activity2_desc'         => 80,
		'activity3_desc'         => 80,
		'pract_w_t'              => 10,
		'tourney_conflict1_desc' => 80,
		'tourney_conflict2_desc' => 80,
		'tourney_conflict3_desc' => 80,
		'tourney_conflict4_desc' => 80,
		'teamage'                => 2,
		'role'                   => 1,
		'p_college_commit'       => 40,
		'status'                 => 1,
		'comments'               => 80,
	);

	/**
	 * Required (NOT NULL) business fields.
	 *
	 * @var array
	 */
	const REQUIRED_FIELDS = array(
		'p_id',
		'team',
		'p_fname',
		'p_lname',
		'p_dob',
		'par1_email',
		'role',
		'status',
		'pract_w_t',
	);

	/**
	 * Digits-only phone fields.
	 *
	 * @var array
	 */
	const PHONE_FIELDS = array( 'p_phone', 'par1_phone', 'par2_phone' );

	/**
	 * Allowed filter fields for directory search.
	 *
	 * @var string[]
	 */
	const SEARCH_FIELDS = array( 'p_fname', 'p_lname', 'team', 'area_of_state' );

	/**
	 * @var Supabase_Client
	 */
	private $client;

	/**
	 * @var string
	 */
	private $table;

	/**
	 * @param Supabase_Client|null $client Optional client.
	 */
	public function __construct( Supabase_Client $client = null ) {
		$settings     = Settings::get();
		$this->client = $client ? $client : new Supabase_Client( $settings );
		$this->table  = (string) $settings['table'];
	}

	/**
	 * Find a player by unique business key p_id.
	 *
	 * @param string $p_id Player ID.
	 * @return array|null|\WP_Error Row, null if not found, or error.
	 */
	public function find_by_id( $p_id ) {
		$result = $this->client->select(
			$this->table,
			array(
				'select' => '*',
				'p_id'   => 'eq.' . $p_id,
				'limit'  => '1',
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result ) ) {
			return null;
		}

		return $result[0];
	}

	/**
	 * Find a player by serial primary key p_rec_id.
	 *
	 * @param int $p_rec_id Record id.
	 * @return array|null|\WP_Error Row, null if not found, or error.
	 */
	public function find_by_rec_id( $p_rec_id ) {
		$p_rec_id = (int) $p_rec_id;
		if ( $p_rec_id < 1 ) {
			return null;
		}

		$result = $this->client->select(
			$this->table,
			array(
				'select'   => '*',
				'p_rec_id' => 'eq.' . $p_rec_id,
				'limit'    => '1',
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result ) ) {
			return null;
		}

		return $result[0];
	}

	/**
	 * Search active players (status = a) by a single filter field.
	 *
	 * @param string $field One of SEARCH_FIELDS.
	 * @param string $value Filter value.
	 * @return array|\WP_Error List of matching rows.
	 */
	public function search( $field, $value ) {
		if ( ! in_array( $field, self::SEARCH_FIELDS, true ) ) {
			return new \WP_Error(
				'validation',
				__( 'Invalid search field.', 'rockets-directory' )
			);
		}

		$value = trim( (string) $value );
		if ( '' === $value ) {
			return new \WP_Error(
				'validation',
				__( 'Enter a value to search.', 'rockets-directory' )
			);
		}

		// Fetch active rows, then filter in PHP.
		// PostgREST URL filters are unreliable here for names (ilike wildcards)
		// and area values (spaces / slashes).
		$query = array(
			'select' => 'p_rec_id,p_id,team,p_fname,p_lname,p_phone,area_of_state,status',
			'status' => 'eq.a',
			'order'  => 'p_lname.asc,p_fname.asc,team.asc',
			'limit'  => '1000',
		);

		if ( 'team' === $field ) {
			$query['team'] = $this->postgrest_eq( $value );
		} elseif ( 'area_of_state' === $field ) {
			$query['area_of_state'] = 'not.is.null';
		}

		$result = $this->client->select( $this->table, $query );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! is_array( $result ) ) {
			return array();
		}

		return $this->filter_search_rows( $result, $field, $value );
	}

	/**
	 * Active players (status = a) on any of the given teams.
	 *
	 * @param string[] $teams Team codes.
	 * @return array|\WP_Error
	 */
	public function find_active_by_teams( array $teams ) {
		$allowed = \Rockets_Directory\Teams::all();
		$wanted  = array();
		foreach ( $teams as $team ) {
			$team = trim( (string) $team );
			if ( '' === $team ) {
				continue;
			}
			foreach ( $allowed as $opt ) {
				if ( 0 === strcasecmp( $opt, $team ) ) {
					$wanted[ strtolower( $opt ) ] = $opt;
					break;
				}
			}
		}

		if ( empty( $wanted ) ) {
			return new \WP_Error(
				'validation',
				__( 'Select at least one team.', 'rockets-directory' )
			);
		}

		$result = $this->client->select(
			$this->table,
			array(
				'select' => 'team,p_fname,p_lname,pract_w_t,activity1_desc,activity2_desc,activity3_desc,tourney_conflict1_desc,tourney_conflict2_desc,tourney_conflict3_desc,tourney_conflict4_desc,comments,date_updated,status',
				'status' => 'eq.a',
				'order'  => 'team.asc,p_lname.asc,p_fname.asc',
				'limit'  => '2000',
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! is_array( $result ) ) {
			return array();
		}

		$wanted_keys = array_keys( $wanted );
		$filtered    = array_filter(
			$result,
			static function ( $row ) use ( $wanted_keys ) {
				$team = isset( $row['team'] ) ? strtolower( trim( (string) $row['team'] ) ) : '';
				return in_array( $team, $wanted_keys, true );
			}
		);

		return array_values( $filtered );
	}

	/**
	 * Apply case-insensitive PHP filters to active search rows.
	 *
	 * @param array  $rows  Rows from Supabase.
	 * @param string $field Filter field.
	 * @param string $value Filter value.
	 * @return array
	 */
	private function filter_search_rows( array $rows, $field, $value ) {
		$normalize = static function ( $text ) {
			$text = function_exists( 'mb_strtolower' )
				? mb_strtolower( trim( (string) $text ), 'UTF-8' )
				: strtolower( trim( (string) $text ) );
			$text = preg_replace( '/\s+/', ' ', $text );
			return $text;
		};

		$needle = $normalize( $value );

		$filtered = array_filter(
			$rows,
			static function ( $row ) use ( $field, $needle, $normalize ) {
				if ( 'p_fname' === $field || 'p_lname' === $field ) {
					$hay = isset( $row[ $field ] ) ? $normalize( $row[ $field ] ) : '';
					if ( '' === $hay || '' === $needle ) {
						return false;
					}
					if ( function_exists( 'mb_strpos' ) ) {
						return false !== mb_strpos( $hay, $needle, 0, 'UTF-8' );
					}
					return false !== strpos( $hay, $needle );
				}

				if ( 'team' === $field ) {
					$hay = isset( $row['team'] ) ? $normalize( $row['team'] ) : '';
					return $hay === $needle;
				}

				if ( 'area_of_state' === $field ) {
					$hay = isset( $row['area_of_state'] ) ? $normalize( $row['area_of_state'] ) : '';
					return $hay === $needle;
				}

				return false;
			}
		);

		return array_values( $filtered );
	}

	/**
	 * Build a PostgREST eq. filter, quoting when needed.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function postgrest_eq( $value ) {
		return 'eq.' . $this->postgrest_quote_value( $value );
	}

	/**
	 * Quote a PostgREST filter value when it contains reserved / special characters.
	 *
	 * @param string $value Filter value.
	 * @return string
	 */
	private function postgrest_quote_value( $value ) {
		if ( preg_match( '/[^A-Za-z0-9_-]/', $value ) ) {
			return '"' . str_replace( '"', '""', $value ) . '"';
		}
		return $value;
	}

	/**
	 * Insert a new player row. p_rec_id is assigned by the database.
	 *
	 * @param array $data Field values including p_id.
	 * @return array|\WP_Error Inserted row.
	 */
	public function create( array $data ) {
		$row = $this->sanitize_row( $data, true );

		// Serial PK — never accept client-supplied p_rec_id on create.
		unset( $row['p_rec_id'] );

		if ( empty( $row['status'] ) ) {
			$row['status'] = 'a';
		}

		$today = gmdate( 'Y-m-d' );
		if ( empty( $row['date_created'] ) ) {
			$row['date_created'] = $today;
		}
		$row['date_updated'] = $today;

		$missing = $this->missing_required( $row );
		if ( ! empty( $missing ) ) {
			return new \WP_Error(
				'validation',
				sprintf(
					/* translators: %s: comma-separated field names */
					__( 'Missing required fields: %s', 'rockets-directory' ),
					implode( ', ', $missing )
				)
			);
		}

		$result = $this->client->insert( $this->table, $row );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return isset( $result[0] ) ? $result[0] : $result;
	}

	/**
	 * Update an existing player by unique p_id.
	 * Does not change p_id or p_rec_id.
	 *
	 * @param string $p_id Player ID.
	 * @param array  $data Fields to update.
	 * @return array|\WP_Error Updated row.
	 */
	public function update( $p_id, array $data ) {
		$row = $this->sanitize_row( $data, false );
		unset( $row['p_id'], $row['p_rec_id'], $row['date_created'] );
		$row['date_updated'] = gmdate( 'Y-m-d' );

		if ( array_key_exists( 'status', $row ) && '' === (string) $row['status'] ) {
			$row['status'] = 'a';
		}

		// UI posts the full form; enforce required fields when present in the payload.
		$check_fields = array( 'team', 'p_fname', 'p_lname', 'p_dob', 'par1_email', 'role', 'status', 'pract_w_t' );
		$missing_posted = array();
		foreach ( $check_fields as $field ) {
			if ( array_key_exists( $field, $data ) && $this->is_empty_value( isset( $row[ $field ] ) ? $row[ $field ] : null ) ) {
				$missing_posted[] = $field;
			}
		}
		if ( ! empty( $missing_posted ) ) {
			return new \WP_Error(
				'validation',
				sprintf(
					__( 'Missing required fields: %s', 'rockets-directory' ),
					implode( ', ', $missing_posted )
				)
			);
		}

		$result = $this->client->update(
			$this->table,
			array( 'p_id' => 'eq.' . $p_id ),
			$row
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result ) ) {
			return new \WP_Error(
				'not_found',
				__( 'No player found with that Player ID.', 'rockets-directory' )
			);
		}

		return $result[0];
	}

	/**
	 * List required fields that are missing/empty on a row.
	 *
	 * @param array    $row     Sanitized row.
	 * @param string[] $exclude Fields to skip.
	 * @return string[]
	 */
	private function missing_required( array $row, array $exclude = array() ) {
		$missing = array();
		foreach ( self::REQUIRED_FIELDS as $field ) {
			if ( in_array( $field, $exclude, true ) ) {
				continue;
			}
			$value = isset( $row[ $field ] ) ? $row[ $field ] : null;
			if ( $this->is_empty_value( $value ) ) {
				$missing[] = $field;
			}
		}
		return $missing;
	}

	/**
	 * @param mixed $value Value.
	 * @return bool
	 */
	private function is_empty_value( $value ) {
		return null === $value || '' === trim( (string) $value );
	}

	/**
	 * Sanitize / truncate incoming field values.
	 *
	 * @param array $data   Raw data.
	 * @param bool  $is_new Whether creating.
	 * @return array
	 */
	private function sanitize_row( array $data, $is_new ) {
		$out = array();

		foreach ( self::FIELD_LENGTHS as $field => $len ) {
			if ( ! array_key_exists( $field, $data ) ) {
				continue;
			}
			$value = $data[ $field ];
			if ( null === $value ) {
				$out[ $field ] = null;
				continue;
			}
			// Strip leading and trailing blanks before save.
			$value = trim( (string) $value );
			$value = sanitize_text_field( $value );

			if ( in_array( $field, self::PHONE_FIELDS, true ) ) {
				$value = preg_replace( '/\D+/', '', $value );
			}

			if ( 'state' === $field || 'p_id' === $field || 'role' === $field ) {
				$value = strtoupper( $value );
			}

			if ( 'status' === $field ) {
				$value = strtolower( $value );
			}

			// Jersey is char(2): optional; a single digit is stored with a preceding blank.
			if ( 'p_jersey' === $field ) {
				if ( '' === $value ) {
					$out[ $field ] = null;
					continue;
				}
				$out[ $field ] = str_pad( $this->truncate( $value, $len ), $len, ' ', STR_PAD_LEFT );
				continue;
			}

			$out[ $field ] = $this->truncate( $value, $len );
		}

		// Date fields.
		foreach ( array( 'p_dob', 'date_created', 'date_updated' ) as $date_field ) {
			if ( ! array_key_exists( $date_field, $data ) ) {
				continue;
			}
			$raw = trim( (string) $data[ $date_field ] );
			if ( '' === $raw ) {
				$out[ $date_field ] = null;
				continue;
			}
			$ts = strtotime( $raw );
			$out[ $date_field ] = false !== $ts ? gmdate( 'Y-m-d', $ts ) : null;
		}

		if ( $is_new && isset( $data['p_id'] ) ) {
			$out['p_id'] = $this->truncate( strtoupper( trim( sanitize_text_field( (string) $data['p_id'] ) ) ), 10 );
		}

		// Autopopulate teamage from first 2 characters of team.
		if ( isset( $out['team'] ) ) {
			$team = trim( (string) $out['team'] );
			$out['teamage'] = $this->truncate(
				function_exists( 'mb_substr' ) ? mb_substr( $team, 0, 2 ) : substr( $team, 0, 2 ),
				2
			);
		}

		return $out;
	}

	/**
	 * Truncate string to max length (multibyte-safe when possible).
	 *
	 * @param string $value Value.
	 * @param int    $len   Max length.
	 * @return string
	 */
	private function truncate( $value, $len ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $len );
		}
		return substr( $value, 0, $len );
	}
}
