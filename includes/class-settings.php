<?php
/**
 * Settings storage, defaults and sanitizing.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Settings access.
 */
final class Settings {

	const OPTION = 'placebridge_settings';

	/**
	 * Request-level cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Allowed cache durations (seconds => label).
	 *
	 * @return array<int,string>
	 */
	public static function ttl_choices() {
		return array(
			0                => __( 'Do not cache (every view calls Google)', 'placebridge' ),
			HOUR_IN_SECONDS  => __( '1 hour', 'placebridge' ),
			6 * HOUR_IN_SECONDS  => __( '6 hours', 'placebridge' ),
			12 * HOUR_IN_SECONDS => __( '12 hours', 'placebridge' ),
			DAY_IN_SECONDS   => __( '24 hours', 'placebridge' ),
		);
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array(
			'api_key'          => '',
			'fields'           => Fields::default_keys(),
			'language'         => '',
			'region'           => '',
			'cache_ttl'        => 12 * HOUR_IN_SECONDS,
			'photo_count'      => 3,
			'photo_width'      => 1200,
			'review_count'     => 3,
			'auto_display'     => 1,
			'archive_layout'   => 1,
			'assign_locations' => 1,
			'slug'             => 'listings',
			'label_singular'   => __( 'Listing', 'placebridge' ),
			'label_plural'     => __( 'Listings', 'placebridge' ),
			'delete_data'      => 0,
		);

		/**
		 * Filter default settings.
		 *
		 * @param array $defaults Defaults.
		 */
		return apply_filters( 'placebridge_settings_defaults', $defaults );
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Reset request cache (after saving).
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * API key: the PLACEBRIDGE_API_KEY constant in wp-config.php wins.
	 *
	 * @return string
	 */
	public static function api_key() {
		if ( defined( 'PLACEBRIDGE_API_KEY' ) && PLACEBRIDGE_API_KEY ) {
			return (string) PLACEBRIDGE_API_KEY;
		}
		return (string) self::get( 'api_key', '' );
	}

	/**
	 * Whether the API key comes from wp-config.php.
	 *
	 * @return bool
	 */
	public static function key_from_constant() {
		return defined( 'PLACEBRIDGE_API_KEY' ) && PLACEBRIDGE_API_KEY;
	}

	/**
	 * Enabled field keys (only ones that still exist).
	 *
	 * @return string[]
	 */
	public static function enabled_fields() {
		$known = array_keys( Fields::all() );
		return array_values( array_intersect( (array) self::get( 'fields', array() ), $known ) );
	}

	/**
	 * Whether a field is enabled.
	 *
	 * @param string $key Field key.
	 * @return bool
	 */
	public static function field_enabled( $key ) {
		return in_array( $key, self::enabled_fields(), true );
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$old      = self::all();
		$defaults = self::defaults();
		$out      = array();

		// API key: keep the stored key when the masked placeholder comes back unchanged.
		$key = isset( $input['api_key'] ) ? trim( sanitize_text_field( $input['api_key'] ) ) : '';
		if ( '' !== $key && preg_match( '/^\*+$/', $key ) ) {
			$key = $old['api_key'];
		}
		$out['api_key'] = preg_replace( '/[^A-Za-z0-9_\-]/', '', $key );

		$known         = array_keys( Fields::all() );
		$fields        = isset( $input['fields'] ) ? array_map( 'sanitize_key', (array) $input['fields'] ) : array();
		$out['fields'] = array_values( array_intersect( $fields, $known ) );

		$out['language'] = isset( $input['language'] ) ? substr( preg_replace( '/[^A-Za-z\-]/', '', $input['language'] ), 0, 10 ) : '';
		$out['region']   = isset( $input['region'] ) ? strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $input['region'] ), 0, 2 ) ) : '';

		$ttl              = isset( $input['cache_ttl'] ) ? absint( $input['cache_ttl'] ) : $defaults['cache_ttl'];
		$out['cache_ttl'] = array_key_exists( $ttl, self::ttl_choices() ) ? $ttl : $defaults['cache_ttl'];

		$out['photo_count']  = isset( $input['photo_count'] ) ? min( 10, absint( $input['photo_count'] ) ) : $defaults['photo_count'];
		$out['photo_width']  = isset( $input['photo_width'] ) ? max( 200, min( 4800, absint( $input['photo_width'] ) ) ) : $defaults['photo_width'];
		$out['review_count'] = isset( $input['review_count'] ) ? min( 5, absint( $input['review_count'] ) ) : $defaults['review_count'];

		foreach ( array( 'auto_display', 'archive_layout', 'assign_locations', 'delete_data' ) as $flag ) {
			$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}

		$slug        = isset( $input['slug'] ) ? sanitize_title( $input['slug'] ) : '';
		$out['slug'] = '' !== $slug ? $slug : $defaults['slug'];

		$out['label_singular'] = isset( $input['label_singular'] ) && '' !== trim( $input['label_singular'] ) ? sanitize_text_field( $input['label_singular'] ) : $defaults['label_singular'];
		$out['label_plural']   = isset( $input['label_plural'] ) && '' !== trim( $input['label_plural'] ) ? sanitize_text_field( $input['label_plural'] ) : $defaults['label_plural'];

		if ( $out['slug'] !== $old['slug'] ) {
			update_option( 'placebridge_flush_rewrite', 1, false );
		}

		// Anything that changes what we fetch invalidates the cache.
		if ( $out['fields'] !== $old['fields'] || $out['language'] !== $old['language'] || $out['region'] !== $old['region'] || $out['photo_count'] !== $old['photo_count'] || $out['photo_width'] !== $old['photo_width'] ) {
			Place_Data::bump_cache_version();
		}

		/**
		 * Filter sanitized settings. Add-ons can sanitize their own keys here.
		 *
		 * @param array $out   Sanitized settings.
		 * @param array $input Raw input.
		 */
		$out = apply_filters( 'placebridge_sanitize_settings', $out, $input );

		self::flush_cache();
		return $out;
	}
}
