<?php
/**
 * Listing post type and taxonomies.
 *
 * Internal names are fixed so data survives label/slug changes; only the
 * labels and the public URL slug are configurable.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Registers content types and listing meta.
 */
final class Post_Types {

	const POST_TYPE = 'placebridge_listing';
	const LOCATION  = 'placebridge_location';
	const CATEGORY  = 'placebridge_category';

	const META_PLACE_ID  = '_placebridge_place_id';
	const META_OVERRIDES = '_placebridge_overrides';
	const META_LAT       = '_placebridge_lat';
	const META_LNG       = '_placebridge_lng';
	const META_GEO_UNTIL = '_placebridge_geo_expires';
	const META_FETCHED   = '_placebridge_last_fetched';
	const META_ERROR     = '_placebridge_last_error';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	/**
	 * Register taxonomies first so their rewrite rules win over the CPT's
	 * attachment rules (avoids the URL clashes of shared slugs).
	 */
	public static function register() {
		$slug     = Settings::get( 'slug', 'listings' );
		$singular = Settings::get( 'label_singular' );
		$plural   = Settings::get( 'label_plural' );

		register_taxonomy(
			self::LOCATION,
			array( self::POST_TYPE ),
			/**
			 * Filter location taxonomy args.
			 *
			 * @param array $args Args.
			 */
			apply_filters(
				'placebridge_location_taxonomy_args',
				array(
					'labels'            => array(
						'name'          => __( 'Locations', 'placebridge' ),
						'singular_name' => __( 'Location', 'placebridge' ),
						'all_items'     => __( 'All locations', 'placebridge' ),
						'add_new_item'  => __( 'Add new location', 'placebridge' ),
						'edit_item'     => __( 'Edit location', 'placebridge' ),
						'parent_item'   => __( 'Parent location', 'placebridge' ),
					),
					'hierarchical'      => true,
					'public'            => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array(
						'slug'         => $slug . '/location',
						'with_front'   => false,
						'hierarchical' => true,
					),
				)
			)
		);

		register_taxonomy(
			self::CATEGORY,
			array( self::POST_TYPE ),
			apply_filters(
				'placebridge_category_taxonomy_args',
				array(
					'labels'            => array(
						'name'          => __( 'Categories', 'placebridge' ),
						'singular_name' => __( 'Category', 'placebridge' ),
						'all_items'     => __( 'All categories', 'placebridge' ),
						'add_new_item'  => __( 'Add new category', 'placebridge' ),
						'edit_item'     => __( 'Edit category', 'placebridge' ),
					),
					'hierarchical'      => true,
					'public'            => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array(
						'slug'         => $slug . '/category',
						'with_front'   => false,
						'hierarchical' => true,
					),
				)
			)
		);

		register_post_type(
			self::POST_TYPE,
			apply_filters(
				'placebridge_post_type_args',
				array(
					'labels'        => array(
						'name'               => $plural,
						'singular_name'      => $singular,
						'menu_name'          => $plural,
						/* translators: %s: singular listing label. */
						'add_new'            => sprintf( __( 'Add new %s', 'placebridge' ), $singular ),
						/* translators: %s: singular listing label. */
						'add_new_item'       => sprintf( __( 'Add new %s', 'placebridge' ), $singular ),
						/* translators: %s: singular listing label. */
						'new_item'           => sprintf( __( 'New %s', 'placebridge' ), $singular ),
						/* translators: %s: singular listing label. */
						'item_published'     => sprintf( __( '%s published.', 'placebridge' ), $singular ),
						/* translators: %s: singular listing label. */
						'item_updated'       => sprintf( __( '%s updated.', 'placebridge' ), $singular ),
						/* translators: %s: singular listing label. */
						'edit_item'          => sprintf( __( 'Edit %s', 'placebridge' ), $singular ),
						/* translators: %s: singular listing label. */
						'view_item'          => sprintf( __( 'View %s', 'placebridge' ), $singular ),
						/* translators: %s: plural listing label. */
						'search_items'       => sprintf( __( 'Search %s', 'placebridge' ), $plural ),
						/* translators: %s: plural listing label. */
						'not_found'          => sprintf( __( 'No %s found.', 'placebridge' ), $plural ),
						/* translators: %s: plural listing label. */
						'all_items'          => sprintf( __( 'All %s', 'placebridge' ), $plural ),
					),
					'public'        => true,
					'has_archive'   => true,
					'menu_icon'     => 'dashicons-location-alt',
					'menu_position' => 25,
					'show_in_rest'  => true,
					'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
					'rewrite'       => array(
						'slug'       => $slug,
						'with_front' => false,
					),
				)
			)
		);

		register_post_meta(
			self::POST_TYPE,
			self::META_PLACE_ID,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => array( __CLASS__, 'sanitize_place_id' ),
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	/**
	 * Place IDs are URL-safe base64-like strings.
	 *
	 * @param mixed $value Raw.
	 * @return string
	 */
	public static function sanitize_place_id( $value ) {
		$value = trim( (string) $value );
		if ( 0 === strpos( $value, 'places/' ) ) {
			$value = substr( $value, 7 );
		}
		$value = preg_replace( '/[^A-Za-z0-9_\-]/', '', $value );
		return substr( $value, 0, 512 );
	}

	/**
	 * Place ID for a listing.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function place_id( $post_id ) {
		return (string) get_post_meta( $post_id, self::META_PLACE_ID, true );
	}

	/**
	 * Find a listing by Place ID.
	 *
	 * @param string $place_id Place ID.
	 * @return int Post ID or 0.
	 */
	public static function find_by_place_id( $place_id ) {
		$ids = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'any',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				'meta_key'         => self::META_PLACE_ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $place_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}
}
