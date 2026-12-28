<?php
/**
 * Bootstrap.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Wires every component together.
 */
final class Plugin {

	/**
	 * Hook everything up. Runs on plugins_loaded.
	 */
	public static function init() {
		Post_Types::init();
		Frontend::init();
		Blocks::init();

		if ( is_admin() ) {
			Admin\Admin::init();
			Admin\Metabox::init();
			Admin\Ajax::init();
		}

		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrites' ), 99 );

		/**
		 * Fires once PlaceBridge is loaded. Add-ons (e.g. PlaceBridge Pro) hook in here.
		 */
		do_action( 'placebridge_loaded' );
	}

	/**
	 * Activation: register types, then flush rewrites once.
	 */
	public static function activate() {
		Post_Types::register();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: drop our rewrite rules.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Flush rewrite rules after the listing slug changed in settings.
	 */
	public static function maybe_flush_rewrites() {
		if ( get_option( 'placebridge_flush_rewrite' ) ) {
			delete_option( 'placebridge_flush_rewrite' );
			flush_rewrite_rules();
		}
	}
}
