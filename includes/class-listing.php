<?php
/**
 * View model for a listing: Google data merged with editor overrides.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Listing view model.
 */
final class Listing {

	const MODE_AUTO   = 'auto';
	const MODE_CUSTOM = 'custom';
	const MODE_HIDE   = 'hide';

	/**
	 * Saved overrides: [ field => [ 'mode' => auto|custom|hide, 'value' => string ] ].
	 *
	 * @param int $post_id Listing ID.
	 * @return array
	 */
	public static function overrides( $post_id ) {
		$saved = get_post_meta( $post_id, Post_Types::META_OVERRIDES, true );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Mode for one field.
	 *
	 * @param array  $overrides Overrides.
	 * @param string $key       Field key.
	 * @return string
	 */
	public static function mode( array $overrides, $key ) {
		$mode = isset( $overrides[ $key ]['mode'] ) ? $overrides[ $key ]['mode'] : self::MODE_AUTO;
		return in_array( $mode, array( self::MODE_AUTO, self::MODE_CUSTOM, self::MODE_HIDE ), true ) ? $mode : self::MODE_AUTO;
	}

	/**
	 * Build the view.
	 *
	 * @param int $post_id Listing ID.
	 * @return array
	 */
	public static function view( $post_id ) {
		$post_id   = (int) $post_id;
		$google    = Place_Data::get( $post_id );
		$overrides = self::overrides( $post_id );
		$view      = array(
			'id'         => $post_id,
			'title'      => get_the_title( $post_id ),
			'permalink'  => get_permalink( $post_id ),
			'fields'     => array(),
			'sources'    => array(),
			'has_google' => false,
		);

		foreach ( Fields::overridable() as $key => $field ) {
			$mode          = self::mode( $overrides, $key );
			$google_value  = isset( $google[ $key ] ) ? $google[ $key ] : '';
			$value         = '';
			$source        = '';

			if ( self::MODE_CUSTOM === $mode ) {
				$value  = isset( $overrides[ $key ]['value'] ) ? (string) $overrides[ $key ]['value'] : '';
				$source = 'custom';
				if ( 'hours' === $key ) {
					$value = array_values( array_filter( array_map( 'trim', explode( "\n", $value ) ) ) );
				}
			} elseif ( self::MODE_AUTO === $mode && ! empty( $google_value ) ) {
				$value  = $google_value;
				$source = 'google';
			}

			// No Google category: use the listing's own Category term, if any.
			if ( 'category' === $key && '' === $value && self::MODE_AUTO === $mode ) {
				$terms = get_the_terms( $post_id, Post_Types::CATEGORY );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$value  = $terms[0]->name;
					$source = 'custom';
				}
			}

			$view['fields'][ $key ]  = $value;
			$view['sources'][ $key ] = $source;
			if ( 'google' === $source ) {
				$view['has_google'] = true;
			}
		}

		$review_count = (int) Settings::get( 'review_count', 3 );

		$view['rating']       = isset( $google['rating'] ) ? $google['rating'] : null;
		$view['rating_count'] = isset( $google['rating_count'] ) ? (int) $google['rating_count'] : 0;
		$view['reviews']      = isset( $google['reviews'] ) ? array_slice( $google['reviews'], 0, $review_count ) : array();
		$view['photos']       = isset( $google['photos'] ) ? $google['photos'] : array();
		$view['maps_url']     = isset( $google['maps_url'] ) ? $google['maps_url'] : '';
		$view['status']       = isset( $google['status'] ) ? $google['status'] : '';
		$view['price_level']  = isset( $google['price_level'] ) ? $google['price_level'] : null;
		$view['coordinates']  = Place_Data::coordinates( $post_id );

		if ( null !== $view['rating'] || $view['reviews'] || $view['photos'] || $view['maps_url'] ) {
			$view['has_google'] = true;
		}

		/**
		 * Filter the listing view model used by templates.
		 *
		 * @param array $view    View.
		 * @param int   $post_id Listing ID.
		 * @param array $google  Normalized Google data.
		 */
		return apply_filters( 'placebridge_listing_view', $view, $post_id, $google );
	}

	/**
	 * Human label for a business status.
	 *
	 * @param string $status API status.
	 * @return string
	 */
	public static function status_label( $status ) {
		switch ( $status ) {
			case 'CLOSED_TEMPORARILY':
				return __( 'Temporarily closed', 'placebridge' );
			case 'CLOSED_PERMANENTLY':
				return __( 'Permanently closed', 'placebridge' );
			default:
				return '';
		}
	}
}
