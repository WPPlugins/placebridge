<?php
/**
 * Registry of Google Places (New) fields PlaceBridge knows about.
 *
 * Every field carries the field-mask path(s) it needs and the billing tier
 * Google charges for it. A Place Details request is billed at the HIGHEST tier
 * of any field in its mask, so letting the site owner pick fields is the main
 * cost control.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Field registry.
 */
final class Fields {

	const TIER_IDS        = 0;
	const TIER_ESSENTIALS = 1;
	const TIER_PRO        = 2;
	const TIER_ENTERPRISE = 3;
	const TIER_ATMOSPHERE = 4;

	/**
	 * Human labels for tiers.
	 *
	 * @return array<int,string>
	 */
	public static function tier_labels() {
		return array(
			self::TIER_IDS        => __( 'Essentials (IDs only)', 'placebridge' ),
			self::TIER_ESSENTIALS => __( 'Essentials', 'placebridge' ),
			self::TIER_PRO        => __( 'Pro', 'placebridge' ),
			self::TIER_ENTERPRISE => __( 'Enterprise', 'placebridge' ),
			self::TIER_ATMOSPHERE => __( 'Enterprise + Atmosphere', 'placebridge' ),
		);
	}

	/**
	 * All known fields.
	 *
	 * Keys:
	 *  - label       Admin label.
	 *  - mask        Field-mask paths (Place Details (New)).
	 *  - tier        Billing tier constant.
	 *  - overridable Whether editors can replace/hide it per listing.
	 *  - input       Override input type: text|url|textarea.
	 *  - default     Enabled on a fresh install.
	 *  - required    Always requested (cannot be disabled).
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$fields = array(
			'name'          => array(
				'label'    => __( 'Business name', 'placebridge' ),
				'mask'     => array( 'displayName' ),
				'tier'     => self::TIER_PRO,
				'default'  => true,
				'required' => false,
			),
			'address'       => array(
				'label'       => __( 'Address', 'placebridge' ),
				'mask'        => array( 'formattedAddress', 'addressComponents' ),
				'tier'        => self::TIER_ESSENTIALS,
				'overridable' => true,
				'input'       => 'text',
				'default'     => true,
			),
			'location'      => array(
				'label'   => __( 'Coordinates (lat/lng)', 'placebridge' ),
				'mask'    => array( 'location' ),
				'tier'    => self::TIER_ESSENTIALS,
				'default' => true,
			),
			'category'      => array(
				'label'       => __( 'Primary category', 'placebridge' ),
				'mask'        => array( 'primaryTypeDisplayName', 'primaryType', 'types' ),
				'tier'        => self::TIER_PRO,
				'overridable' => true,
				'input'       => 'text',
				'default'     => true,
			),
			'status'        => array(
				'label'   => __( 'Business status (open / closed)', 'placebridge' ),
				'mask'    => array( 'businessStatus' ),
				'tier'    => self::TIER_PRO,
				'default' => true,
			),
			'maps_url'      => array(
				'label'   => __( 'Google Maps link', 'placebridge' ),
				'mask'    => array( 'googleMapsUri' ),
				'tier'    => self::TIER_PRO,
				'default' => true,
			),
			'photos'        => array(
				'label'   => __( 'Photos', 'placebridge' ),
				'mask'    => array( 'photos' ),
				'tier'    => self::TIER_IDS,
				'default' => true,
			),
			'phone'         => array(
				'label'       => __( 'Phone', 'placebridge' ),
				'mask'        => array( 'nationalPhoneNumber', 'internationalPhoneNumber' ),
				'tier'        => self::TIER_ENTERPRISE,
				'overridable' => true,
				'input'       => 'text',
				'default'     => true,
			),
			'website'       => array(
				'label'       => __( 'Website', 'placebridge' ),
				'mask'        => array( 'websiteUri' ),
				'tier'        => self::TIER_ENTERPRISE,
				'overridable' => true,
				'input'       => 'url',
				'default'     => true,
			),
			'hours'         => array(
				'label'       => __( 'Opening hours', 'placebridge' ),
				'mask'        => array( 'regularOpeningHours' ),
				'tier'        => self::TIER_ENTERPRISE,
				'overridable' => true,
				'input'       => 'textarea',
				'default'     => true,
			),
			'rating'        => array(
				'label'   => __( 'Rating and review count', 'placebridge' ),
				'mask'    => array( 'rating', 'userRatingCount' ),
				'tier'    => self::TIER_ENTERPRISE,
				'default' => true,
			),
			'price_level'   => array(
				'label'   => __( 'Price level', 'placebridge' ),
				'mask'    => array( 'priceLevel' ),
				'tier'    => self::TIER_ENTERPRISE,
				'default' => false,
			),
			'summary'       => array(
				'label'       => __( 'Editorial summary', 'placebridge' ),
				'mask'        => array( 'editorialSummary' ),
				'tier'        => self::TIER_ATMOSPHERE,
				'overridable' => true,
				'input'       => 'textarea',
				'default'     => false,
			),
			'reviews'       => array(
				'label'   => __( 'Reviews (up to 5 from Google)', 'placebridge' ),
				'mask'    => array( 'reviews' ),
				'tier'    => self::TIER_ATMOSPHERE,
				'default' => false,
			),
		);

		/**
		 * Filter the field registry. Add-ons can add fields here.
		 *
		 * @param array $fields Field definitions.
		 */
		$fields = apply_filters( 'placebridge_fields', $fields );

		foreach ( $fields as $key => $field ) {
			$fields[ $key ] = wp_parse_args(
				$field,
				array(
					'label'       => $key,
					'mask'        => array(),
					'tier'        => self::TIER_ESSENTIALS,
					'overridable' => false,
					'input'       => 'text',
					'default'     => false,
					'required'    => false,
				)
			);
		}
		return $fields;
	}

	/**
	 * Keys of fields that can be overridden per listing.
	 *
	 * @return array<string,array>
	 */
	public static function overridable() {
		return array_filter(
			self::all(),
			static function ( $f ) {
				return ! empty( $f['overridable'] );
			}
		);
	}

	/**
	 * Keys enabled by default.
	 *
	 * @return string[]
	 */
	public static function default_keys() {
		return array_keys(
			array_filter(
				self::all(),
				static function ( $f ) {
					return ! empty( $f['default'] );
				}
			)
		);
	}

	/**
	 * Field-mask string for a set of enabled keys.
	 *
	 * @param string[] $keys Enabled field keys.
	 * @return string
	 */
	public static function mask_for( array $keys ) {
		$all  = self::all();
		$mask = array( 'id' );
		foreach ( $keys as $key ) {
			if ( isset( $all[ $key ] ) ) {
				$mask = array_merge( $mask, (array) $all[ $key ]['mask'] );
			}
		}
		$mask = array_values( array_unique( $mask ) );
		sort( $mask );
		return implode( ',', $mask );
	}

	/**
	 * Tier a Place Details call with these keys is billed at.
	 *
	 * @param string[] $keys Enabled field keys.
	 * @return int
	 */
	public static function billing_tier( array $keys ) {
		$all  = self::all();
		$tier = self::TIER_IDS;
		foreach ( $keys as $key ) {
			if ( isset( $all[ $key ] ) ) {
				$tier = max( $tier, (int) $all[ $key ]['tier'] );
			}
		}
		return $tier;
	}
}
