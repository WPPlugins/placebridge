<?php
/**
 * Admin screens: settings, importer, list columns.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge\Admin;

use PlaceBridge\Fields;
use PlaceBridge\Log;
use PlaceBridge\Post_Types;
use PlaceBridge\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
final class Admin {

	const PAGE_SETTINGS = 'placebridge-settings';
	const PAGE_IMPORT   = 'placebridge-import';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'missing_key_notice' ) );
		add_action( 'admin_post_placebridge_clear_log', array( __CLASS__, 'clear_log' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLACEBRIDGE_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'manage_' . Post_Types::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Post_Types::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	/**
	 * Branded page header for PlaceBridge screens.
	 *
	 * @param string $title Page title.
	 */
	public static function header( $title ) {
		$tabs = array(
			self::PAGE_SETTINGS => __( 'Settings', 'placebridge' ),
			self::PAGE_IMPORT   => __( 'Import', 'placebridge' ),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used to highlight the current tab.
		$current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		?>
		<div class="placebridge-header">
			<span class="placebridge-header-icon dashicons dashicons-location-alt" aria-hidden="true"></span>
			<div class="placebridge-header-text">
				<h1>PlaceBridge <span class="placebridge-header-sub">&middot; <?php echo esc_html( $title ); ?></span></h1>
				<p>
					<?php esc_html_e( 'Business listings from Google Places', 'placebridge' ); ?>
					&middot; v<?php echo esc_html( PLACEBRIDGE_VERSION ); ?>
					&middot; <?php esc_html_e( 'by', 'placebridge' ); ?> <a href="https://www.weetechsolution.com/" target="_blank" rel="noopener">WeeTech Solution</a>
				</p>
			</div>
			<nav class="placebridge-header-nav" aria-label="<?php esc_attr_e( 'PlaceBridge pages', 'placebridge' ); ?>">
				<?php foreach ( $tabs as $page => $label ) : ?>
					<a href="<?php echo esc_url( self::page_url( $page ) ); ?>" class="<?php echo $current === $page ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
				<a href="https://wordpress.org/support/plugin/placebridge/" target="_blank" rel="noopener"><?php esc_html_e( 'Support', 'placebridge' ); ?></a>
			</nav>
		</div>
		<hr class="wp-header-end" />
		<?php
	}

	/**
	 * Credit line in the admin footer, only on PlaceBridge screens.
	 *
	 * @param string $text Footer text.
	 * @return string
	 */
	public static function footer_text( $text ) {
		if ( ! self::is_our_screen() ) {
			return $text;
		}
		return sprintf(
			/* translators: 1: company link, 2: support forum link. */
			esc_html__( 'PlaceBridge is made by %1$s. Need help? Visit the %2$s.', 'placebridge' ),
			'<a href="https://www.weetechsolution.com/" target="_blank" rel="noopener">WeeTech Solution</a>',
			'<a href="https://wordpress.org/support/plugin/placebridge/" target="_blank" rel="noopener">' . esc_html__( 'support forum', 'placebridge' ) . '</a>'
		);
	}

	/**
	 * Submenus under the listing menu.
	 */
	public static function menu() {
		$parent = 'edit.php?post_type=' . Post_Types::POST_TYPE;
		add_submenu_page( $parent, __( 'Import from Google', 'placebridge' ), __( 'Import', 'placebridge' ), 'edit_posts', self::PAGE_IMPORT, array( __CLASS__, 'render_import' ) );
		add_submenu_page( $parent, __( 'PlaceBridge Settings', 'placebridge' ), __( 'Settings', 'placebridge' ), 'manage_options', self::PAGE_SETTINGS, array( __CLASS__, 'render_settings' ) );
	}

	/**
	 * Settings API registration.
	 */
	public static function register_setting() {
		register_setting(
			'placebridge',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * URL of a plugin admin page.
	 *
	 * @param string $page Page slug.
	 * @return string
	 */
	public static function page_url( $page ) {
		return add_query_arg(
			array(
				'post_type' => Post_Types::POST_TYPE,
				'page'      => $page,
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Is the current screen one of ours?
	 *
	 * @return bool
	 */
	private static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && Post_Types::POST_TYPE === $screen->post_type;
	}

	/**
	 * Admin CSS/JS only on our screens.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( ! self::is_our_screen() ) {
			return;
		}
		wp_enqueue_style( 'placebridge-admin', PLACEBRIDGE_URL . 'assets/css/admin.css', array(), PLACEBRIDGE_VERSION );
		wp_enqueue_script( 'placebridge-admin', PLACEBRIDGE_URL . 'assets/js/admin.js', array(), PLACEBRIDGE_VERSION, true );
		wp_localize_script(
			'placebridge-admin',
			'placebridgeAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'placebridge_admin' ),
				'tiers'   => Fields::tier_labels(),
				'i18n'    => array(
					'searching'   => __( 'Searching…', 'placebridge' ),
					'noResults'   => __( 'No places found.', 'placebridge' ),
					'imported'    => __( 'Already imported', 'placebridge' ),
					'importing'   => __( 'Importing…', 'placebridge' ),
					'refreshing'  => __( 'Refreshing…', 'placebridge' ),
					'testing'     => __( 'Testing…', 'placebridge' ),
					'use'         => __( 'Use this place', 'placebridge' ),
					'loadMore'    => __( 'Load more', 'placebridge' ),
					'error'       => __( 'Something went wrong.', 'placebridge' ),
					'selectFirst' => __( 'Select at least one place.', 'placebridge' ),
					'selectAll'   => __( 'Select all', 'placebridge' ),
					'colName'     => __( 'Name', 'placebridge' ),
					'colAddress'  => __( 'Address', 'placebridge' ),
				),
			)
		);
	}

	/**
	 * Nudge when no API key is set.
	 */
	public static function missing_key_notice() {
		if ( ! self::is_our_screen() || '' !== Settings::api_key() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'PlaceBridge needs a Google Places API key before it can fetch any data.', 'placebridge' ),
			esc_url( self::page_url( self::PAGE_SETTINGS ) ),
			esc_html__( 'Add your key', 'placebridge' )
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::page_url( self::PAGE_SETTINGS ) ), esc_html__( 'Settings', 'placebridge' ) ) );
		return $links;
	}

	/**
	 * Add the Google column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['placebridge_place'] = __( 'Google place', 'placebridge' );
			}
		}
		return $new;
	}

	/**
	 * Render the Google column.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post.
	 */
	public static function column( $column, $post_id ) {
		if ( 'placebridge_place' !== $column ) {
			return;
		}
		if ( '' === Post_Types::place_id( $post_id ) ) {
			echo '<span class="placebridge-pill">' . esc_html__( 'Not linked', 'placebridge' ) . '</span>';
			return;
		}
		$error = (string) get_post_meta( $post_id, Post_Types::META_ERROR, true );
		if ( '' !== $error ) {
			echo '<span class="placebridge-pill is-error" title="' . esc_attr( $error ) . '">' . esc_html__( 'Error', 'placebridge' ) . '</span>';
			return;
		}
		$fetched = (int) get_post_meta( $post_id, Post_Types::META_FETCHED, true );
		echo '<span class="placebridge-pill is-ok">' . esc_html__( 'Linked', 'placebridge' ) . '</span>';
		if ( $fetched ) {
			/* translators: %s: human time difference. */
			echo '<br><small>' . esc_html( sprintf( __( 'fetched %s ago', 'placebridge' ), human_time_diff( $fetched ) ) ) . '</small>';
		}
	}

	/**
	 * Clear the activity log.
	 */
	public static function clear_log() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'placebridge' ) );
		}
		check_admin_referer( 'placebridge_clear_log' );
		Log::clear();
		wp_safe_redirect( self::page_url( self::PAGE_SETTINGS ) . '#placebridge-log' );
		exit;
	}

	/**
	 * Settings screen.
	 */
	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$placebridge_s       = Settings::all();
		$placebridge_name    = Settings::OPTION;
		$placebridge_fields  = Fields::all();
		$placebridge_tiers   = Fields::tier_labels();
		$placebridge_enabled = Settings::enabled_fields();
		$placebridge_tier    = Fields::billing_tier( $placebridge_enabled );
		require PLACEBRIDGE_DIR . 'includes/admin/views/settings.php';
	}

	/**
	 * Import screen.
	 */
	public static function render_import() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		require PLACEBRIDGE_DIR . 'includes/admin/views/import.php';
	}
}
