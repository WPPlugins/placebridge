<?php
/**
 * Small activity log kept in an option (never in a public uploads file).
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Ring-buffer log.
 */
final class Log {

	const OPTION = 'placebridge_log';
	const MAX    = 50;

	/**
	 * Add an entry.
	 *
	 * @param string $level   info|error.
	 * @param string $message Message (plain text).
	 * @param int    $post_id Related listing.
	 */
	public static function add( $level, $message, $post_id = 0 ) {
		$log = get_option( self::OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'level'   => 'error' === $level ? 'error' : 'info',
				'message' => wp_strip_all_tags( (string) $message ),
				'post_id' => (int) $post_id,
			)
		);
		update_option( self::OPTION, array_slice( $log, 0, self::MAX ), false );
	}

	/**
	 * All entries, newest first.
	 *
	 * @return array
	 */
	public static function entries() {
		$log = get_option( self::OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Clear the log.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}
}
