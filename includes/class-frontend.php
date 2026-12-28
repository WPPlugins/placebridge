<?php
/**
 * Front-end output: auto display on single listings, shortcodes, assets.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

use WP_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
final class Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_on_listing' ) );
		add_filter( 'the_content', array( __CLASS__, 'append_details' ), 20 );
		add_filter( 'template_include', array( __CLASS__, 'archive_template' ), 50 );
		add_shortcode( 'placebridge_listing', array( __CLASS__, 'shortcode_listing' ) );
		add_shortcode( 'placebridge_directory', array( __CLASS__, 'shortcode_directory' ) );
	}

	/**
	 * Register (not enqueue) the stylesheet; it is enqueued only where used.
	 */
	public static function register_assets() {
		wp_register_style( 'placebridge', PLACEBRIDGE_URL . 'assets/css/placebridge.css', array(), PLACEBRIDGE_VERSION );
	}

	/**
	 * Enqueue on single listings and listing archives.
	 */
	public static function enqueue_on_listing() {
		if ( is_singular( Post_Types::POST_TYPE ) || is_post_type_archive( Post_Types::POST_TYPE ) || is_tax( array( Post_Types::LOCATION, Post_Types::CATEGORY ) ) ) {
			wp_enqueue_style( 'placebridge' );
		}
	}

	/**
	 * Use the PlaceBridge directory layout for listing archives and
	 * location/category pages in classic themes.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public static function archive_template( $template ) {
		if ( ! Settings::get( 'archive_layout' ) || wp_is_block_theme() ) {
			return $template;
		}
		if ( is_post_type_archive( Post_Types::POST_TYPE ) || is_tax( array( Post_Types::LOCATION, Post_Types::CATEGORY ) ) ) {
			$path = Templates::locate( 'archive-listings' );
			if ( is_readable( $path ) ) {
				return $path;
			}
		}
		return $template;
	}

	/**
	 * Append the details box to single listings (unless the editor placed it
	 * manually with the block or shortcode).
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function append_details( $content ) {
		if ( ! Settings::get( 'auto_display' ) || ! is_singular( Post_Types::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		if ( false !== strpos( $content, 'placebridge-details' ) || has_shortcode( get_post_field( 'post_content', get_the_ID() ), 'placebridge_listing' ) || has_block( 'placebridge/listing', get_the_ID() ) ) {
			return $content;
		}
		return $content . self::render_listing( get_the_ID() );
	}

	/**
	 * [placebridge_listing id="123"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode_listing( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'placebridge_listing' );
		$id   = absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID();
		return self::render_listing( (int) $id );
	}

	/**
	 * [placebridge_directory per_page="12" location="" category="" columns="3" filters="yes"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode_directory( $atts ) {
		return self::render_directory( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Render the details box for one listing.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	public static function render_listing( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || Post_Types::POST_TYPE !== $post->post_type || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'edit_post', $post_id ) ) ) {
			return '';
		}
		wp_enqueue_style( 'placebridge' );
		return Templates::render( 'listing-details', array( 'listing' => Listing::view( $post_id ) ) );
	}

	/**
	 * Render a directory grid.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function render_directory( array $atts ) {
		$atts = shortcode_atts(
			array(
				'per_page' => 12,
				'location' => '',
				'category' => '',
				'columns'  => 3,
				'filters'  => 'yes',
				'orderby'  => 'title',
			),
			$atts,
			'placebridge_directory'
		);

		$per_page = max( 1, min( 48, absint( $atts['per_page'] ) ) );
		$columns  = max( 1, min( 4, absint( $atts['columns'] ) ) );
		$filters  = ! in_array( strtolower( (string) $atts['filters'] ), array( 'no', '0', 'false' ), true );
		$orderby  = in_array( $atts['orderby'], array( 'title', 'date', 'menu_order', 'rand' ), true ) ? $atts['orderby'] : 'title';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only filter form.
		$location = sanitize_title( (string) $atts['location'] );
		$category = sanitize_title( (string) $atts['category'] );
		$search   = '';
		if ( $filters ) {
			// "All locations" / "All categories" submit "0": treat that as no filter.
			if ( '' === $location && isset( $_GET['pb_loc'] ) ) {
				$location = sanitize_title( wp_unslash( $_GET['pb_loc'] ) );
				$location = '0' === $location ? '' : $location;
			}
			if ( '' === $category && isset( $_GET['pb_cat'] ) ) {
				$category = sanitize_title( wp_unslash( $_GET['pb_cat'] ) );
				$category = '0' === $category ? '' : $category;
			}
			if ( isset( $_GET['pb_q'] ) ) {
				$search = sanitize_text_field( wp_unslash( $_GET['pb_q'] ) );
			}
		}
		$paged = isset( $_GET['pb_page'] ) ? max( 1, absint( $_GET['pb_page'] ) ) : 1;
		// phpcs:enable

		$tax_query = array();
		if ( '' !== $location ) {
			$tax_query[] = array(
				'taxonomy'         => Post_Types::LOCATION,
				'field'            => 'slug',
				'terms'            => $location,
				'include_children' => true,
			);
		}
		if ( '' !== $category ) {
			$tax_query[] = array(
				'taxonomy'         => Post_Types::CATEGORY,
				'field'            => 'slug',
				'terms'            => $category,
				'include_children' => true,
			);
		}

		$query_args = array(
			'post_type'      => Post_Types::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => $orderby,
			'order'          => 'date' === $orderby ? 'DESC' : 'ASC',
		);
		if ( $tax_query ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}

		/**
		 * Filter the directory query.
		 *
		 * @param array $query_args WP_Query args.
		 * @param array $atts       Shortcode/block attributes.
		 */
		$query = new WP_Query( apply_filters( 'placebridge_directory_query_args', $query_args, $atts ) );

		wp_enqueue_style( 'placebridge' );
		$html = Templates::render(
			'directory',
			array(
				'query'    => $query,
				'columns'  => $columns,
				'filters'  => $filters,
				'location' => $location,
				'category' => $category,
				'search'   => $search,
				'paged'    => $paged,
				'active'   => $filters && ( '' !== $search || ( '' !== $location && '' === (string) $atts['location'] ) || ( '' !== $category && '' === (string) $atts['category'] ) ),
				'clear'    => remove_query_arg( array( 'pb_q', 'pb_loc', 'pb_cat', 'pb_page' ) ),
				'fixed'    => array(
					'location' => '' !== (string) $atts['location'],
					'category' => '' !== (string) $atts['category'],
				),
			)
		);
		wp_reset_postdata();
		return $html;
	}
}
