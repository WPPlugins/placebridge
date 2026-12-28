<?php
/**
 * Dynamic blocks (server-rendered, no build step).
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks.
 */
final class Blocks {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Register script + blocks.
	 */
	public static function register() {
		wp_register_script(
			'placebridge-blocks',
			PLACEBRIDGE_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			PLACEBRIDGE_VERSION,
			true
		);
		wp_set_script_translations( 'placebridge-blocks', 'placebridge' );

		register_block_type( PLACEBRIDGE_DIR . 'blocks/listing', array( 'render_callback' => array( __CLASS__, 'render_listing' ) ) );
		register_block_type( PLACEBRIDGE_DIR . 'blocks/directory', array( 'render_callback' => array( __CLASS__, 'render_directory' ) ) );
	}

	/**
	 * Listing block.
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public static function render_listing( $attributes ) {
		$id = ! empty( $attributes['listingId'] ) ? absint( $attributes['listingId'] ) : get_the_ID();
		if ( ! $id ) {
			return '';
		}
		$html = Frontend::render_listing( (int) $id );
		if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p>' . esc_html__( 'Pick a listing in the block settings, or place this block inside a listing.', 'placebridge' ) . '</p>';
		}
		return $html;
	}

	/**
	 * Directory block.
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public static function render_directory( $attributes ) {
		return Frontend::render_directory(
			array(
				'per_page' => isset( $attributes['perPage'] ) ? $attributes['perPage'] : 12,
				'columns'  => isset( $attributes['columns'] ) ? $attributes['columns'] : 3,
				'location' => isset( $attributes['location'] ) ? $attributes['location'] : '',
				'category' => isset( $attributes['category'] ) ? $attributes['category'] : '',
				'filters'  => ! empty( $attributes['filters'] ) ? 'yes' : 'no',
				'orderby'  => isset( $attributes['orderby'] ) ? $attributes['orderby'] : 'title',
			)
		);
	}
}
