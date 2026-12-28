<?php
/**
 * Minimal client for Google Places API (New).
 *
 * Every call sends an explicit field mask, and the API key travels in a
 * header so it never ends up in URLs, logs or page markup.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * HTTP client.
 */
final class Places_Client {

	const BASE = 'https://places.googleapis.com/v1/';

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Constructor.
	 *
	 * @param string|null $key API key; defaults to the saved key.
	 */
	public function __construct( $key = null ) {
		$this->key = null === $key ? Settings::api_key() : (string) $key;
	}

	/**
	 * Place Details (New).
	 *
	 * @param string $place_id Place ID.
	 * @param string $mask     Field mask.
	 * @return array|WP_Error
	 */
	public function get_place( $place_id, $mask ) {
		if ( ! preg_match( '/^[A-Za-z0-9_\-]{10,512}$/', (string) $place_id ) ) {
			return new WP_Error( 'placebridge_bad_place_id', __( 'That does not look like a valid Place ID.', 'placebridge' ) );
		}
		return $this->request( 'GET', 'places/' . rawurlencode( $place_id ), $mask, null, $this->locale_args() );
	}

	/**
	 * Text Search (New).
	 *
	 * @param string $query      Search text.
	 * @param string $mask       Field mask (prefix fields with "places.").
	 * @param string $page_token Next page token.
	 * @return array|WP_Error
	 */
	public function search_text( $query, $mask, $page_token = '' ) {
		$body = array(
			'textQuery' => (string) $query,
			'pageSize'  => 20,
		);
		$body = array_merge( $body, $this->locale_args() );
		if ( $page_token ) {
			$body['pageToken'] = (string) $page_token;
		}
		return $this->request( 'POST', 'places:searchText', $mask, $body );
	}

	/**
	 * Resolve a photo resource name to a short-lived public image URL.
	 * skipHttpRedirect=true returns JSON instead of the bytes, so the API key
	 * is never exposed to visitors.
	 *
	 * @param string $photo_name places/{id}/photos/{ref}.
	 * @param int    $max_width  Max width in px.
	 * @return string|WP_Error
	 */
	public function photo_uri( $photo_name, $max_width ) {
		if ( ! preg_match( '#^places/[A-Za-z0-9_\-]+/photos/[A-Za-z0-9_\-]+$#', (string) $photo_name ) ) {
			return new WP_Error( 'placebridge_bad_photo', __( 'Invalid photo reference.', 'placebridge' ) );
		}
		$res = $this->request(
			'GET',
			$photo_name . '/media',
			'',
			null,
			array(
				'maxWidthPx'       => max( 1, min( 4800, (int) $max_width ) ),
				'skipHttpRedirect' => 'true',
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return isset( $res['photoUri'] ) ? (string) $res['photoUri'] : new WP_Error( 'placebridge_no_photo', __( 'Google returned no photo URL.', 'placebridge' ) );
	}

	/**
	 * Language / region parameters (same names in query string and JSON body).
	 *
	 * @return array
	 */
	private function locale_args() {
		$args = array();
		$lang = Settings::get( 'language', '' );
		$reg  = Settings::get( 'region', '' );
		if ( $lang ) {
			$args['languageCode'] = $lang;
		}
		if ( $reg ) {
			$args['regionCode'] = $reg;
		}
		return $args;
	}

	/**
	 * Perform a request.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   Path after /v1/.
	 * @param string     $mask   Field mask ('' for none).
	 * @param array|null $body   JSON body.
	 * @param array      $query  Query args.
	 * @return array|WP_Error
	 */
	private function request( $method, $path, $mask, $body = null, $query = array() ) {
		if ( '' === $this->key ) {
			return new WP_Error( 'placebridge_no_key', __( 'Add your Google Places API key in PlaceBridge settings first.', 'placebridge' ) );
		}

		$url     = add_query_arg( array_map( 'rawurlencode', $query ), self::BASE . $path );
		$headers = array(
			'X-Goog-Api-Key' => $this->key,
			'Content-Type'   => 'application/json',
		);
		if ( '' !== $mask ) {
			$headers['X-Goog-FieldMask'] = $mask;
		}

		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => $headers,
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		/**
		 * Filter outgoing request args (e.g. to add a Referer for key restrictions).
		 *
		 * @param array  $args Request args.
		 * @param string $path API path.
		 */
		$args = apply_filters( 'placebridge_http_args', $args, $path );

		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			Log::add( 'error', $response->get_error_message() );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $data ) && isset( $data['error']['message'] ) ? $data['error']['message'] : sprintf( 'HTTP %d', $code );
			if ( 403 === $code ) {
				$message .= ' ' . __( 'Check that "Places API (New)" is enabled in this key\'s Google Cloud project, that the key\'s API restrictions allow it, that it is not limited to website referrers, and that billing is active.', 'placebridge' );
			}
			/* translators: %s: error message from Google. */
			$error = new WP_Error( 'placebridge_api_error', sprintf( __( 'Google Places API: %s', 'placebridge' ), $message ), array( 'status' => $code ) );
			Log::add( 'error', $error->get_error_message() );
			return $error;
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'placebridge_bad_json', __( 'Unexpected response from Google Places API.', 'placebridge' ) );
		}
		return $data;
	}
}
