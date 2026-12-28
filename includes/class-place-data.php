<?php
/**
 * Fetches, normalizes and caches Google place data.
 *
 * Data model (designed around Google Maps Platform terms):
 *  - The Place ID is the only Google value stored permanently.
 *  - Place details live in an expiring transient (TTL chosen in settings).
 *  - Latitude/longitude may be kept up to 30 days, so they go in post meta
 *    with an expiry stamp.
 *  - Photos are never copied into the Media Library; we keep Google's
 *    short-lived photo URL inside the same expiring cache.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Place data repository.
 */
final class Place_Data {

	const ERROR_TTL      = 300;
	const GEO_MAX_AGE    = 30 * DAY_IN_SECONDS;
	const VERSION_OPTION = 'placebridge_cache_version';

	/**
	 * Per-request cache (also used when the TTL is 0).
	 *
	 * @var array<string,array>
	 */
	private static $request_cache = array();

	/**
	 * Data for a listing, from cache or Google. Never throws or returns an
	 * error: on failure you get an empty array and the error is logged.
	 *
	 * @param int $post_id Listing ID.
	 * @return array Normalized place data ('' / empty when unknown).
	 */
	public static function get( $post_id ) {
		$place_id = Post_Types::place_id( $post_id );
		if ( '' === $place_id ) {
			return array();
		}

		$key = self::cache_key( $place_id );
		if ( isset( self::$request_cache[ $key ] ) ) {
			return self::$request_cache[ $key ];
		}

		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			$data                        = isset( $cached['_error'] ) ? array() : $cached;
			self::$request_cache[ $key ] = $data;
			return $data;
		}

		$data = self::load( $post_id, $place_id );
		return is_wp_error( $data ) ? array() : $data;
	}

	/**
	 * Force a fresh fetch (admin "Refresh" button, import).
	 *
	 * @param int $post_id Listing ID.
	 * @return array|WP_Error
	 */
	public static function refresh( $post_id ) {
		$place_id = Post_Types::place_id( $post_id );
		if ( '' === $place_id ) {
			return new WP_Error( 'placebridge_no_place', __( 'This listing has no Place ID yet.', 'placebridge' ) );
		}
		self::forget( $place_id );
		$data = self::load( $post_id, $place_id );
		if ( ! is_wp_error( $data ) ) {
			Locations::maybe_assign( $post_id, $data );

			/**
			 * Fires after a listing was refreshed from Google by an editor or the importer.
			 * PlaceBridge Pro uses this for AI content and change logs.
			 *
			 * @param int   $post_id Listing ID.
			 * @param array $data    Normalized place data.
			 */
			do_action( 'placebridge_after_refresh', $post_id, $data );
		}
		return $data;
	}

	/**
	 * Fetch from Google, normalize, cache, and record status on the post.
	 *
	 * @param int    $post_id  Listing ID.
	 * @param string $place_id Place ID.
	 * @return array|WP_Error
	 */
	private static function load( $post_id, $place_id ) {
		$key    = self::cache_key( $place_id );
		$fields = Settings::enabled_fields();
		$client = new Places_Client();
		$raw    = $client->get_place( $place_id, Fields::mask_for( $fields ) );

		if ( is_wp_error( $raw ) ) {
			// Short negative cache so a broken key or ID does not hammer the API on every view.
			set_transient( $key, array( '_error' => $raw->get_error_message() ), self::ERROR_TTL );
			self::$request_cache[ $key ] = array();
			update_post_meta( $post_id, Post_Types::META_ERROR, $raw->get_error_message() );
			Log::add( 'error', $raw->get_error_message(), $post_id );
			return $raw;
		}

		$data = self::normalize( $raw );

		$count = (int) Settings::get( 'photo_count', 3 );
		if ( $count > 0 && ! empty( $data['photos'] ) ) {
			$width          = (int) Settings::get( 'photo_width', 1200 );
			$data['photos'] = array_slice( $data['photos'], 0, $count );
			foreach ( $data['photos'] as $i => $photo ) {
				$uri = $client->photo_uri( $photo['name'], $width );
				if ( is_wp_error( $uri ) ) {
					unset( $data['photos'][ $i ] );
					continue;
				}
				$data['photos'][ $i ]['url'] = $uri;
			}
			$data['photos'] = array_values( $data['photos'] );
		} else {
			$data['photos'] = array();
		}

		$data['fetched_at'] = time();

		/**
		 * Filter normalized place data before it is cached.
		 *
		 * @param array $data    Normalized data.
		 * @param array $raw     Raw API response.
		 * @param int   $post_id Listing ID.
		 */
		$data = apply_filters( 'placebridge_place_data', $data, $raw, $post_id );

		$ttl = (int) Settings::get( 'cache_ttl', 0 );
		if ( $ttl > 0 ) {
			set_transient( $key, $data, $ttl );
		}
		self::$request_cache[ $key ] = $data;

		if ( null !== $data['lat'] && null !== $data['lng'] ) {
			update_post_meta( $post_id, Post_Types::META_LAT, $data['lat'] );
			update_post_meta( $post_id, Post_Types::META_LNG, $data['lng'] );
			update_post_meta( $post_id, Post_Types::META_GEO_UNTIL, time() + self::GEO_MAX_AGE );
		}
		update_post_meta( $post_id, Post_Types::META_FETCHED, time() );
		delete_post_meta( $post_id, Post_Types::META_ERROR );

		return $data;
	}

	/**
	 * Map the API response to a flat, predictable array.
	 *
	 * @param array $raw Place resource.
	 * @return array
	 */
	public static function normalize( array $raw ) {
		$text = static function ( $value ) {
			return is_array( $value ) && isset( $value['text'] ) ? (string) $value['text'] : '';
		};

		$components = array();
		foreach ( isset( $raw['addressComponents'] ) ? (array) $raw['addressComponents'] : array() as $c ) {
			$components[] = array(
				'long'  => isset( $c['longText'] ) ? (string) $c['longText'] : '',
				'short' => isset( $c['shortText'] ) ? (string) $c['shortText'] : '',
				'types' => isset( $c['types'] ) ? array_map( 'strval', (array) $c['types'] ) : array(),
			);
		}

		$reviews = array();
		foreach ( isset( $raw['reviews'] ) ? (array) $raw['reviews'] : array() as $r ) {
			$author    = isset( $r['authorAttribution'] ) ? (array) $r['authorAttribution'] : array();
			$reviews[] = array(
				'author'       => isset( $author['displayName'] ) ? (string) $author['displayName'] : '',
				'author_uri'   => isset( $author['uri'] ) ? (string) $author['uri'] : '',
				'author_photo' => isset( $author['photoUri'] ) ? (string) $author['photoUri'] : '',
				'rating'       => isset( $r['rating'] ) ? (int) $r['rating'] : 0,
				'text'         => $text( isset( $r['text'] ) ? $r['text'] : null ),
				'time'         => isset( $r['relativePublishTimeDescription'] ) ? (string) $r['relativePublishTimeDescription'] : '',
			);
		}

		$photos = array();
		foreach ( isset( $raw['photos'] ) ? (array) $raw['photos'] : array() as $p ) {
			if ( empty( $p['name'] ) ) {
				continue;
			}
			$attr = array();
			foreach ( isset( $p['authorAttributions'] ) ? (array) $p['authorAttributions'] : array() as $a ) {
				$attr[] = array(
					'name' => isset( $a['displayName'] ) ? (string) $a['displayName'] : '',
					'uri'  => isset( $a['uri'] ) ? (string) $a['uri'] : '',
				);
			}
			$photos[] = array(
				'name'         => (string) $p['name'],
				'width'        => isset( $p['widthPx'] ) ? (int) $p['widthPx'] : 0,
				'height'       => isset( $p['heightPx'] ) ? (int) $p['heightPx'] : 0,
				'attributions' => $attr,
				'url'          => '',
			);
		}

		$price_map = array(
			'PRICE_LEVEL_FREE'           => 0,
			'PRICE_LEVEL_INEXPENSIVE'    => 1,
			'PRICE_LEVEL_MODERATE'       => 2,
			'PRICE_LEVEL_EXPENSIVE'      => 3,
			'PRICE_LEVEL_VERY_EXPENSIVE' => 4,
		);

		$national = isset( $raw['nationalPhoneNumber'] ) ? (string) $raw['nationalPhoneNumber'] : '';
		$intl     = isset( $raw['internationalPhoneNumber'] ) ? (string) $raw['internationalPhoneNumber'] : '';

		return array(
			'place_id'           => isset( $raw['id'] ) ? (string) $raw['id'] : '',
			'name'               => $text( isset( $raw['displayName'] ) ? $raw['displayName'] : null ),
			'address'            => isset( $raw['formattedAddress'] ) ? (string) $raw['formattedAddress'] : '',
			'address_components' => $components,
			'lat'                => isset( $raw['location']['latitude'] ) ? (float) $raw['location']['latitude'] : null,
			'lng'                => isset( $raw['location']['longitude'] ) ? (float) $raw['location']['longitude'] : null,
			'category'           => self::category( $raw, $text ),
			'status'             => isset( $raw['businessStatus'] ) ? (string) $raw['businessStatus'] : '',
			'maps_url'           => isset( $raw['googleMapsUri'] ) ? (string) $raw['googleMapsUri'] : '',
			'phone'              => '' !== $national ? $national : $intl,
			'phone_intl'         => $intl,
			'website'            => isset( $raw['websiteUri'] ) ? (string) $raw['websiteUri'] : '',
			'hours'              => isset( $raw['regularOpeningHours']['weekdayDescriptions'] ) ? array_map( 'strval', (array) $raw['regularOpeningHours']['weekdayDescriptions'] ) : array(),
			'rating'             => isset( $raw['rating'] ) ? (float) $raw['rating'] : null,
			'rating_count'       => isset( $raw['userRatingCount'] ) ? (int) $raw['userRatingCount'] : 0,
			'price_level'        => isset( $raw['priceLevel'], $price_map[ $raw['priceLevel'] ] ) ? $price_map[ $raw['priceLevel'] ] : null,
			'summary'            => $text( isset( $raw['editorialSummary'] ) ? $raw['editorialSummary'] : null ),
			'reviews'            => $reviews,
			'photos'             => $photos,
		);
	}

	/**
	 * Category label. Google only sends primaryTypeDisplayName for its
	 * standard place types; otherwise fall back to the first specific type.
	 *
	 * @param array    $raw  Place resource.
	 * @param callable $text Text extractor.
	 * @return string
	 */
	private static function category( array $raw, $text ) {
		$label = $text( isset( $raw['primaryTypeDisplayName'] ) ? $raw['primaryTypeDisplayName'] : null );
		if ( '' !== $label ) {
			return $label;
		}
		$generic = array( 'point_of_interest', 'establishment', 'political', 'premise', 'store', 'food', 'health', 'finance', 'place_of_worship' );
		$types   = array_merge( isset( $raw['primaryType'] ) ? array( (string) $raw['primaryType'] ) : array(), isset( $raw['types'] ) ? (array) $raw['types'] : array() );
		foreach ( $types as $type ) {
			if ( '' !== $type && ! in_array( $type, $generic, true ) ) {
				return ucfirst( str_replace( '_', ' ', (string) $type ) );
			}
		}
		return '';
	}

	/**
	 * Coordinates that are still within the 30-day window.
	 *
	 * @param int $post_id Listing ID.
	 * @return array{lat:float,lng:float}|null
	 */
	public static function coordinates( $post_id ) {
		$until = (int) get_post_meta( $post_id, Post_Types::META_GEO_UNTIL, true );
		if ( $until < time() ) {
			if ( $until ) {
				delete_post_meta( $post_id, Post_Types::META_LAT );
				delete_post_meta( $post_id, Post_Types::META_LNG );
				delete_post_meta( $post_id, Post_Types::META_GEO_UNTIL );
			}
			return null;
		}
		return array(
			'lat' => (float) get_post_meta( $post_id, Post_Types::META_LAT, true ),
			'lng' => (float) get_post_meta( $post_id, Post_Types::META_LNG, true ),
		);
	}

	/**
	 * Drop cached data for one place.
	 *
	 * @param string $place_id Place ID.
	 */
	public static function forget( $place_id ) {
		$key = self::cache_key( $place_id );
		delete_transient( $key );
		unset( self::$request_cache[ $key ] );
	}

	/**
	 * Invalidate every cached place at once (settings changed).
	 */
	public static function bump_cache_version() {
		update_option( self::VERSION_OPTION, (int) get_option( self::VERSION_OPTION, 1 ) + 1, false );
		self::$request_cache = array();
	}

	/**
	 * Transient key. Includes a version so a settings change invalidates all.
	 *
	 * @param string $place_id Place ID.
	 * @return string
	 */
	private static function cache_key( $place_id ) {
		return 'placebridge_' . (int) get_option( self::VERSION_OPTION, 1 ) . '_' . md5( $place_id );
	}
}
