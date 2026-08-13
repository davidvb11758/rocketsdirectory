<?php
/**
 * AJAX endpoints — auth gate between UI and DB layer.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory;

use Rockets_Directory\Db\Players_Repository;
use Rockets_Directory\Db\Supabase_Client;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles rockets_dir_* AJAX actions.
 */
class Ajax {

	/**
	 * Register AJAX hooks (logged-in users only).
	 */
	public function register() {
		$actions = array(
			'rockets_dir_check_id',
			'rockets_dir_lookup',
			'rockets_dir_create',
			'rockets_dir_update',
			'rockets_dir_search',
			'rockets_dir_get',
		);

		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, str_replace( 'rockets_dir_', 'handle_', $action ) ) );
		}
	}

	/**
	 * Check whether a generated ID is available (create gate).
	 */
	public function handle_check_id() {
		$this->guard();

		$fname = isset( $_POST['p_fname'] ) ? sanitize_text_field( wp_unslash( $_POST['p_fname'] ) ) : '';
		$lname = isset( $_POST['p_lname'] ) ? sanitize_text_field( wp_unslash( $_POST['p_lname'] ) ) : '';
		$dob   = isset( $_POST['p_dob'] ) ? sanitize_text_field( wp_unslash( $_POST['p_dob'] ) ) : '';

		$p_id = Player_Id::generate( $fname, $lname, $dob );
		if ( is_wp_error( $p_id ) ) {
			$this->error( $p_id->get_error_message() );
		}

		$repo = $this->repository();
		$existing = $repo->find_by_id( $p_id );
		if ( is_wp_error( $existing ) ) {
			$this->error( $existing->get_error_message() );
		}

		if ( null !== $existing ) {
			$this->error(
				__( 'A player with this ID already exists. Contact an admin if you need a second-team record.', 'rockets-directory' ),
				'duplicate'
			);
		}

		$this->success(
			array(
				'p_id'    => $p_id,
				'p_fname' => $fname,
				'p_lname' => $lname,
				'p_dob'   => $dob,
			)
		);
	}

	/**
	 * Load a player by ID (edit gate).
	 */
	public function handle_lookup() {
		$this->guard();

		$raw = isset( $_POST['p_id'] ) ? sanitize_text_field( wp_unslash( $_POST['p_id'] ) ) : '';
		$p_id = Player_Id::normalize( $raw );
		if ( is_wp_error( $p_id ) ) {
			$this->error( $p_id->get_error_message() );
		}

		$row = $this->repository()->find_by_id( $p_id );
		if ( is_wp_error( $row ) ) {
			$this->error( $row->get_error_message() );
		}
		if ( null === $row ) {
			$this->error(
				__( 'No player found with that Player ID.', 'rockets-directory' ),
				'not_found'
			);
		}

		$this->success( array( 'player' => $row ) );
	}

	/**
	 * Create a new player.
	 */
	public function handle_create() {
		$this->guard();

		$data = $this->posted_player_fields();
		$p_id = isset( $data['p_id'] ) ? Player_Id::normalize( $data['p_id'] ) : '';
		if ( is_wp_error( $p_id ) ) {
			$this->error( $p_id->get_error_message() );
		}
		$data['p_id'] = $p_id;
		unset( $data['p_rec_id'] );

		// Prefer regenerating from name/DOB when present so clients cannot invent IDs.
		if ( ! empty( $data['p_fname'] ) && ! empty( $data['p_lname'] ) && ! empty( $data['p_dob'] ) ) {
			$generated = Player_Id::generate( $data['p_fname'], $data['p_lname'], $data['p_dob'] );
			if ( ! is_wp_error( $generated ) ) {
				$data['p_id'] = $generated;
			}
		}

		if ( empty( $data['status'] ) ) {
			$data['status'] = 'a';
		}

		$result = $this->repository()->create( $data );
		if ( is_wp_error( $result ) ) {
			$code = $result->get_error_code();
			$msg  = 'duplicate' === $code
				? __( 'A player with this ID already exists. Contact an admin if you need a second-team record.', 'rockets-directory' )
				: $result->get_error_message();
			$this->error( $msg, $code );
		}

		$this->success(
			array(
				'player'  => $result,
				'message' => __( 'Player saved successfully.', 'rockets-directory' ),
			)
		);
	}

	/**
	 * Update an existing player.
	 */
	public function handle_update() {
		$this->guard();

		$raw  = isset( $_POST['p_id'] ) ? sanitize_text_field( wp_unslash( $_POST['p_id'] ) ) : '';
		$p_id = Player_Id::normalize( $raw );
		if ( is_wp_error( $p_id ) ) {
			$this->error( $p_id->get_error_message() );
		}

		$data = $this->posted_player_fields();
		unset( $data['p_id'], $data['p_rec_id'] );

		$result = $this->repository()->update( $p_id, $data );
		if ( is_wp_error( $result ) ) {
			$this->error( $result->get_error_message(), $result->get_error_code() );
		}

		$this->success(
			array(
				'player'  => $result,
				'message' => __( 'Player saved successfully.', 'rockets-directory' ),
			)
		);
	}

	/**
	 * Search active players by a single filter field.
	 */
	public function handle_search() {
		$this->guard();

		$field = isset( $_POST['field'] ) ? sanitize_key( wp_unslash( $_POST['field'] ) ) : '';
		$value = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';

		$rows = $this->repository()->search( $field, $value );
		if ( is_wp_error( $rows ) ) {
			$this->error( $rows->get_error_message(), $rows->get_error_code() );
		}

		$this->success(
			array(
				'players' => $rows,
				'count'   => count( $rows ),
			)
		);
	}

	/**
	 * Load one player by p_rec_id for read-only detail (active only).
	 */
	public function handle_get() {
		$this->guard();

		$p_rec_id = isset( $_POST['p_rec_id'] ) ? absint( $_POST['p_rec_id'] ) : 0;
		$row      = $this->repository()->find_by_rec_id( $p_rec_id );
		if ( is_wp_error( $row ) ) {
			$this->error( $row->get_error_message() );
		}
		if ( null === $row ) {
			$this->error(
				__( 'No player found.', 'rockets-directory' ),
				'not_found'
			);
		}

		$status = isset( $row['status'] ) ? strtolower( trim( (string) $row['status'] ) ) : '';
		if ( 'a' !== $status ) {
			$this->error(
				__( 'No active player found.', 'rockets-directory' ),
				'not_found'
			);
		}

		$this->success( array( 'player' => $row ) );
	}

	/**
	 * Require login + nonce.
	 */
	private function guard() {
		if ( ! is_user_logged_in() ) {
			$this->error( __( 'Please log in to manage player records.', 'rockets-directory' ), 'auth', 401 );
		}

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'rockets_directory' ) ) {
			$this->error( __( 'Security check failed. Please refresh and try again.', 'rockets-directory' ), 'nonce', 403 );
		}

		$client = new Supabase_Client();
		if ( ! $client->is_configured() ) {
			$this->error( __( 'Rockets Directory is not configured.', 'rockets-directory' ), 'config' );
		}
	}

	/**
	 * @return Players_Repository
	 */
	private function repository() {
		return new Players_Repository();
	}

	/**
	 * Collect player fields from POST.
	 *
	 * @return array
	 */
	private function posted_player_fields() {
		$keys = array_merge(
			array_keys( Players_Repository::FIELD_LENGTHS ),
			array( 'p_dob', 'date_created', 'date_updated' )
		);

		$out = array();
		foreach ( $keys as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$out[ $key ] = wp_unslash( $_POST[ $key ] );
			}
		}
		return $out;
	}

	/**
	 * JSON success response.
	 *
	 * @param array $data Payload.
	 */
	private function success( array $data ) {
		wp_send_json_success( $data );
	}

	/**
	 * JSON error response.
	 *
	 * @param string $message Message.
	 * @param string $code    Error code.
	 * @param int    $status  HTTP status.
	 */
	private function error( $message, $code = 'error', $status = 200 ) {
		wp_send_json_error(
			array(
				'message' => $message,
				'code'    => $code,
			),
			$status
		);
	}
}
