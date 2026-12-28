<?php
/**
 * Builds the Country > State > City location hierarchy from address parts.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Location terms.
 */
final class Locations {

	/**
	 * Assign location terms if enabled and the editor has not set any yet
	 * (a manual choice is never overwritten).
	 *
	 * @param int   $post_id Listing ID.
	 * @param array $data    Normalized place data.
	 * @return int[] Assigned term IDs.
	 */
	public static function maybe_assign( $post_id, array $data ) {
		if ( ! Settings::get( 'assign_locations' ) || empty( $data['address_components'] ) ) {
			return array();
		}
		$existing = wp_get_object_terms( $post_id, Post_Types::LOCATION, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $existing ) && ! empty( $existing ) ) {
			return array();
		}

		$parts = self::parts( $data['address_components'] );
		$term  = 0;
		foreach ( array( 'country', 'region', 'city' ) as $level ) {
			if ( '' === $parts[ $level ] ) {
				continue;
			}
			$found = self::get_or_create( $parts[ $level ], $term );
			if ( ! $found ) {
				break;
			}
			$term = $found;
		}

		if ( $term ) {
			wp_set_object_terms( $post_id, array( $term ), Post_Types::LOCATION, false );
			return array( $term );
		}
		return array();
	}

	/**
	 * Pick country / first-level region / city from address components.
	 *
	 * @param array $components Normalized components.
	 * @return array{country:string,region:string,city:string}
	 */
	public static function parts( array $components ) {
		$find = static function ( array $types ) use ( $components ) {
			foreach ( $types as $type ) {
				foreach ( $components as $c ) {
					if ( in_array( $type, $c['types'], true ) && '' !== $c['long'] ) {
						return $c['long'];
					}
				}
			}
			return '';
		};

		$parts = array(
			'country' => $find( array( 'country' ) ),
			'region'  => $find( array( 'administrative_area_level_1' ) ),
			'city'    => $find( array( 'locality', 'postal_town', 'administrative_area_level_2' ) ),
		);

		/**
		 * Filter the location parts used to build terms.
		 *
		 * @param array $parts      country/region/city.
		 * @param array $components Address components.
		 */
		return apply_filters( 'placebridge_location_parts', $parts, $components );
	}

	/**
	 * Find a term by name under a parent, or create it.
	 *
	 * @param string $name   Term name.
	 * @param int    $parent Parent term ID.
	 * @return int Term ID or 0.
	 */
	private static function get_or_create( $name, $parent ) {
		$exists = term_exists( $name, Post_Types::LOCATION, $parent );
		if ( is_array( $exists ) ) {
			return (int) $exists['term_id'];
		}
		$created = wp_insert_term( $name, Post_Types::LOCATION, array( 'parent' => $parent ) );
		if ( is_wp_error( $created ) ) {
			$id = $created->get_error_data( 'term_exists' );
			return $id ? (int) $id : 0;
		}
		return (int) $created['term_id'];
	}
}
