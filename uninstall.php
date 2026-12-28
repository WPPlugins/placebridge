<?php
/**
 * Uninstall: remove settings and cached Google data. Listings, locations and
 * categories are removed only if the site owner opted in.
 *
 * @package PlaceBridge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$placebridge_settings = get_option( 'placebridge_settings', array() );
$placebridge_delete   = is_array( $placebridge_settings ) && ! empty( $placebridge_settings['delete_data'] );

delete_option( 'placebridge_settings' );
delete_option( 'placebridge_log' );
delete_option( 'placebridge_flush_rewrite' );
delete_option( 'placebridge_cache_version' );

// Cached place data (transients).
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_placebridge_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_placebridge_' ) . '%'
	)
);

if ( $placebridge_delete ) {
	$placebridge_ids = get_posts(
		array(
			'post_type'      => 'placebridge_listing',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $placebridge_ids as $placebridge_id ) {
		wp_delete_post( $placebridge_id, true );
	}

	foreach ( array( 'placebridge_location', 'placebridge_category' ) as $placebridge_tax ) {
		// The taxonomy is not registered during uninstall; register it minimally so core term APIs work.
		register_taxonomy( $placebridge_tax, array(), array( 'hierarchical' => true ) );
		$placebridge_terms = get_terms(
			array(
				'taxonomy'   => $placebridge_tax,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( ! is_wp_error( $placebridge_terms ) ) {
			foreach ( $placebridge_terms as $placebridge_term ) {
				wp_delete_term( $placebridge_term, $placebridge_tax );
			}
		}
		delete_option( $placebridge_tax . '_children' );
	}
}
