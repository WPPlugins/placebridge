<?php
/**
 * Admin AJAX endpoints (search, import, refresh, key test).
 *
 * @package PlaceBridge
 */

namespace PlaceBridge\Admin;

use PlaceBridge\Log;
use PlaceBridge\Place_Data;
use PlaceBridge\Places_Client;
use PlaceBridge\Post_Types;
use PlaceBridge\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * AJAX.
 */
final class Ajax {

	const SEARCH_MASK = 'places.id,places.displayName,places.formattedAddress,nextPageToken';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_placebridge_search', array( __CLASS__, 'search' ) );
		add_action( 'wp_ajax_placebridge_import', array( __CLASS__, 'import' ) );
		add_action( 'wp_ajax_placebridge_refresh', array( __CLASS__, 'refresh' ) );
		add_action( 'wp_ajax_placebridge_test_key', array( __CLASS__, 'test_key' ) );
	}

	/**
	 * Nonce + capability gate.
	 *
	 * @param string $cap Capability.
	 * @param mixed  ...$args Extra args for current_user_can().
	 */
	private static function guard( $cap, ...$args ) {
		check_ajax_referer( 'placebridge_admin', 'nonce' );
		if ( ! current_user_can( $cap, ...$args ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'placebridge' ) ), 403 );
		}
	}

	/**
	 * Text search.
	 */
	public static function search() {
		self::guard( 'edit_posts' );
		$q     = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		$token = isset( $_POST['pageToken'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $_POST['pageToken'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $q ) {
			wp_send_json_error( array( 'message' => __( 'Type something to search for.', 'placebridge' ) ) );
		}

		$res = ( new Places_Client() )->search_text( $q, self::SEARCH_MASK, $token );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}

		$places = array();
		foreach ( isset( $res['places'] ) ? (array) $res['places'] : array() as $p ) {
			$id       = isset( $p['id'] ) ? Post_Types::sanitize_place_id( $p['id'] ) : '';
			$existing = $id ? Post_Types::find_by_place_id( $id ) : 0;
			$places[] = array(
				'id'       => $id,
				'name'     => isset( $p['displayName']['text'] ) ? sanitize_text_field( $p['displayName']['text'] ) : '',
				'address'  => isset( $p['formattedAddress'] ) ? sanitize_text_field( $p['formattedAddress'] ) : '',
				'existing' => $existing ? (string) get_edit_post_link( $existing, 'raw' ) : '',
			);
		}

		wp_send_json_success(
			array(
				'places'        => $places,
				'nextPageToken' => isset( $res['nextPageToken'] ) ? (string) $res['nextPageToken'] : '',
			)
		);
	}

	/**
	 * Create draft listings for selected places.
	 */
	public static function import() {
		self::guard( 'edit_posts' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified in guard(); sanitized below.
		$items = isset( $_POST['places'] ) && is_array( $_POST['places'] ) ? wp_unslash( $_POST['places'] ) : array();
		$items = array_slice( $items, 0, 20 );

		$created = array();
		$skipped = 0;
		foreach ( $items as $item ) {
			$place_id = isset( $item['id'] ) ? Post_Types::sanitize_place_id( $item['id'] ) : '';
			$name     = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
			if ( '' === $place_id || Post_Types::find_by_place_id( $place_id ) ) {
				++$skipped;
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'   => Post_Types::POST_TYPE,
					'post_status' => 'draft',
					'post_title'  => '' !== $name ? $name : $place_id,
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				Log::add( 'error', $post_id->get_error_message() );
				continue;
			}
			update_post_meta( $post_id, Post_Types::META_PLACE_ID, $place_id );
			$data = Place_Data::refresh( $post_id );
			/* translators: %s: listing title. */
			Log::add( 'info', sprintf( __( 'Imported "%s".', 'placebridge' ), $name ), $post_id );
			$created[] = array(
				'id'    => $place_id,
				'edit'  => (string) get_edit_post_link( $post_id, 'raw' ),
				'error' => is_wp_error( $data ) ? $data->get_error_message() : '',
			);
		}

		wp_send_json_success(
			array(
				'created' => $created,
				'skipped' => $skipped,
			)
		);
	}

	/**
	 * Refresh one listing.
	 */
	public static function refresh() {
		$post_id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		self::guard( 'edit_post', $post_id );
		$data = Place_Data::refresh( $post_id );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( array( 'message' => $data->get_error_message() ) );
		}
		Log::add( 'info', __( 'Refreshed from Google.', 'placebridge' ), $post_id );
		wp_send_json_success( array( 'message' => __( 'Refreshed. Reload the page to see the latest values.', 'placebridge' ) ) );
	}

	/**
	 * Test a key with the cheapest call available (Text Search, IDs only).
	 */
	public static function test_key() {
		self::guard( 'manage_options' );
		$key = isset( $_POST['key'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$key = '' !== $key ? $key : Settings::api_key();

		$res = ( new Places_Client( $key ) )->search_text( 'Taj Mahal', 'places.id' );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => __( 'Connected. Your key works with Places API (New).', 'placebridge' ) ) );
	}
}
