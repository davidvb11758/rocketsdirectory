<?php
/**
 * Low-level Supabase PostgREST HTTP client.
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory\Db;

use Rockets_Directory\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to Supabase REST API using the service role key.
 */
class Supabase_Client {

	/**
	 * @var string
	 */
	private $base_url;

	/**
	 * @var string
	 */
	private $service_key;

	/**
	 * @var string
	 */
	private $schema;

	/**
	 * @param array|null $settings Optional settings override.
	 */
	public function __construct( $settings = null ) {
		$settings          = $settings ? $settings : Settings::get();
		$this->base_url    = untrailingslashit( (string) $settings['supabase_url'] );
		$this->service_key = (string) $settings['service_role_key'];
		$this->schema      = (string) $settings['schema'];
	}

	/**
	 * Whether credentials appear configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return '' !== $this->base_url && '' !== $this->service_key;
	}

	/**
	 * GET rows from a table.
	 *
	 * @param string $table Table name.
	 * @param array  $query Query string params (e.g. select, filters).
	 * @return array|\WP_Error Decoded JSON array of rows, or error.
	 */
	public function select( $table, array $query = array() ) {
		$url = $this->rest_url( $table );
		if ( ! empty( $query ) ) {
			$url .= '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		}

		return $this->request( 'GET', $url );
	}

	/**
	 * INSERT one or more rows.
	 *
	 * @param string $table Table name.
	 * @param array  $row   Associative row (or list of rows).
	 * @return array|\WP_Error Inserted row(s).
	 */
	public function insert( $table, array $row ) {
		$url = $this->rest_url( $table );
		return $this->request(
			'POST',
			$url,
			$row,
			array(
				'Prefer' => 'return=representation',
			)
		);
	}

	/**
	 * UPDATE rows matching filters.
	 *
	 * @param string $table   Table name.
	 * @param array  $query   Filters (e.g. p_id=eq.XXX).
	 * @param array  $payload Fields to update.
	 * @return array|\WP_Error Updated row(s).
	 */
	public function update( $table, array $query, array $payload ) {
		$url = $this->rest_url( $table );
		if ( ! empty( $query ) ) {
			$url .= '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		}

		return $this->request(
			'PATCH',
			$url,
			$payload,
			array(
				'Prefer' => 'return=representation',
			)
		);
	}

	/**
	 * Build REST URL for a table in the configured schema.
	 *
	 * @param string $table Table name.
	 * @return string
	 */
	private function rest_url( $table ) {
		return $this->base_url . '/rest/v1/' . rawurlencode( $table );
	}

	/**
	 * Perform an HTTP request.
	 *
	 * @param string     $method  HTTP method.
	 * @param string     $url     Full URL.
	 * @param array|null $body    JSON body.
	 * @param array      $headers Extra headers.
	 * @return array|\WP_Error
	 */
	private function request( $method, $url, $body = null, array $headers = array() ) {
		if ( ! $this->is_configured() ) {
			return new \WP_Error(
				'not_configured',
				__( 'Supabase is not configured.', 'rockets-directory' )
			);
		}

		$default_headers = array(
			'apikey'               => $this->service_key,
			'Authorization'        => 'Bearer ' . $this->service_key,
			'Content-Type'         => 'application/json',
			'Accept'               => 'application/json',
			'Accept-Profile'       => $this->schema,
			'Content-Profile'      => $this->schema,
		);

		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => array_merge( $default_headers, $headers ),
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code >= 200 && $code < 300 ) {
			if ( null === $data && '' !== trim( $raw ) ) {
				return new \WP_Error(
					'invalid_json',
					__( 'Unexpected response from Supabase.', 'rockets-directory' )
				);
			}
			return is_array( $data ) ? $data : array();
		}

		$message = __( 'Supabase request failed.', 'rockets-directory' );
		if ( is_array( $data ) ) {
			if ( ! empty( $data['message'] ) ) {
				$message = $data['message'];
			} elseif ( ! empty( $data['error'] ) ) {
				$message = is_string( $data['error'] ) ? $data['error'] : $message;
			} elseif ( ! empty( $data['hint'] ) ) {
				$message = $data['hint'];
			}
		}

		// Unique violation.
		if ( 409 === $code || ( is_array( $data ) && isset( $data['code'] ) && '23505' === (string) $data['code'] ) ) {
			return new \WP_Error( 'duplicate', $message, array( 'status' => $code ) );
		}

		return new \WP_Error(
			'supabase_error',
			$message,
			array(
				'status' => $code,
				'body'   => $data,
			)
		);
	}
}
