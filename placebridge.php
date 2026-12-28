<?php
/**
 * Plugin Name:       PlaceBridge – Business Listings Sync for Google Places
 * Description:       Build a business directory from Google Places data. Link listings to a Place ID, choose exactly which fields to fetch, and keep your own edits safe with per-field overrides.
 * Version:           0.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            WeeTech Solution Pvt Ltd
 * Author URI:        https://profiles.wordpress.org/weetech/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       placebridge
 *
 * @package PlaceBridge
 */

defined( 'ABSPATH' ) || exit;

define( 'PLACEBRIDGE_VERSION', '0.1.0' );
define( 'PLACEBRIDGE_FILE', __FILE__ );
define( 'PLACEBRIDGE_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLACEBRIDGE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader: PlaceBridge\Foo_Bar        -> includes/class-foo-bar.php
 *             PlaceBridge\Admin\Foo_Bar  -> includes/admin/class-foo-bar.php
 */
spl_autoload_register(
	static function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'PlaceBridge\\' ) ) {
			return;
		}
		$parts = explode( '\\', substr( $class_name, strlen( 'PlaceBridge\\' ) ) );
		$class = array_pop( $parts );
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = PLACEBRIDGE_DIR . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'PlaceBridge\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PlaceBridge\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'PlaceBridge\\Plugin', 'init' ) );
