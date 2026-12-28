<?php
/**
 * "Google Place" meta box: link a Place ID, refresh, and per-field overrides.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge\Admin;

use PlaceBridge\Fields;
use PlaceBridge\Listing;
use PlaceBridge\Place_Data;
use PlaceBridge\Post_Types;
use PlaceBridge\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Meta box.
 */
final class Metabox {

	const NONCE = 'placebridge_metabox';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Post_Types::POST_TYPE, array( __CLASS__, 'add' ) );
		add_action( 'save_post_' . Post_Types::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Register the box.
	 */
	public static function add() {
		add_meta_box( 'placebridge-place', __( 'Google Place', 'placebridge' ), array( __CLASS__, 'render' ), Post_Types::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Render.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		$place_id  = Post_Types::place_id( $post->ID );
		$google    = $place_id ? Place_Data::get( $post->ID ) : array();
		$overrides = Listing::overrides( $post->ID );
		$fetched   = (int) get_post_meta( $post->ID, Post_Types::META_FETCHED, true );
		$error     = (string) get_post_meta( $post->ID, Post_Types::META_ERROR, true );
		?>
		<div class="placebridge-box" data-post="<?php echo (int) $post->ID; ?>">
			<p>
				<label for="placebridge-place-id"><strong><?php esc_html_e( 'Place ID', 'placebridge' ); ?></strong></label><br />
				<input type="text" class="large-text code" id="placebridge-place-id" name="placebridge_place_id" value="<?php echo esc_attr( $place_id ); ?>" placeholder="ChIJ…" />
			</p>
			<p class="placebridge-finder">
				<input type="search" id="placebridge-find-q" class="regular-text" placeholder="<?php esc_attr_e( 'Or search: business name and city', 'placebridge' ); ?>" />
				<button type="button" class="button" id="placebridge-find"><?php esc_html_e( 'Find', 'placebridge' ); ?></button>
				<?php if ( $place_id ) : ?>
					<button type="button" class="button" id="placebridge-refresh"><?php esc_html_e( 'Refresh from Google now', 'placebridge' ); ?></button>
				<?php endif; ?>
				<span id="placebridge-box-status" aria-live="polite"></span>
			</p>
			<div id="placebridge-find-results"></div>

			<?php if ( $place_id ) : ?>
				<p class="description">
					<?php
					if ( $error ) {
						echo '<span class="placebridge-pill is-error">' . esc_html__( 'Error', 'placebridge' ) . '</span> ' . esc_html( $error );
					} elseif ( $fetched ) {
						/* translators: %s: human time difference. */
						echo esc_html( sprintf( __( 'Last fetched from Google %s ago.', 'placebridge' ), human_time_diff( $fetched ) ) );
					}
					if ( ! empty( $google['name'] ) && $google['name'] !== $post->post_title ) {
						/* translators: %s: business name on Google. */
						echo ' ' . esc_html( sprintf( __( 'Name on Google: %s', 'placebridge' ), $google['name'] ) );
					}
					?>
				</p>
			<?php endif; ?>

			<h4><?php esc_html_e( 'What to show', 'placebridge' ); ?></h4>
			<p class="description"><?php esc_html_e( 'Auto uses Google’s current value. Custom always uses your text and is never overwritten. Hidden shows nothing.', 'placebridge' ); ?></p>
			<table class="widefat striped placebridge-overrides">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Field', 'placebridge' ); ?></th>
						<th><?php esc_html_e( 'From Google', 'placebridge' ); ?></th>
						<th><?php esc_html_e( 'Show', 'placebridge' ); ?></th>
						<th><?php esc_html_e( 'Your value', 'placebridge' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php
				foreach ( Fields::overridable() as $key => $field ) :
					$mode    = Listing::mode( $overrides, $key );
					$value   = isset( $overrides[ $key ]['value'] ) ? (string) $overrides[ $key ]['value'] : '';
					$g_value = isset( $google[ $key ] ) ? $google[ $key ] : '';
					$g_text  = is_array( $g_value ) ? implode( "\n", $g_value ) : (string) $g_value;
					$off     = ! Settings::field_enabled( $key );
					$fname   = 'placebridge_override[' . $key . ']';
					?>
					<tr>
						<td><strong><?php echo esc_html( $field['label'] ); ?></strong></td>
						<td class="placebridge-gvalue">
							<?php
							if ( $off ) {
								echo '<em>' . esc_html__( 'Not fetched (turned off in settings)', 'placebridge' ) . '</em>';
							} elseif ( '' === $g_text ) {
								echo '<em>—</em>';
							} else {
								echo nl2br( esc_html( $g_text ) );
							}
							?>
						</td>
						<td>
							<select name="<?php echo esc_attr( $fname ); ?>[mode]" class="placebridge-mode">
								<option value="auto" <?php selected( $mode, 'auto' ); ?>><?php esc_html_e( 'Auto', 'placebridge' ); ?></option>
								<option value="custom" <?php selected( $mode, 'custom' ); ?>><?php esc_html_e( 'Custom', 'placebridge' ); ?></option>
								<option value="hide" <?php selected( $mode, 'hide' ); ?>><?php esc_html_e( 'Hidden', 'placebridge' ); ?></option>
							</select>
						</td>
						<td>
							<?php if ( 'textarea' === $field['input'] ) : ?>
								<textarea name="<?php echo esc_attr( $fname ); ?>[value]" rows="3" class="large-text" aria-label="<?php echo esc_attr( $field['label'] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
							<?php else : ?>
								<input type="<?php echo 'url' === $field['input'] ? 'url' : 'text'; ?>" name="<?php echo esc_attr( $fname ); ?>[value]" value="<?php echo esc_attr( $value ); ?>" class="large-text" aria-label="<?php echo esc_attr( $field['label'] ); ?>" />
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'The description is your own post content above. Featured image, title and excerpt are always yours too.', 'placebridge' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Save.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$old_place = Post_Types::place_id( $post_id );
		$new_place = isset( $_POST['placebridge_place_id'] ) ? Post_Types::sanitize_place_id( wp_unslash( $_POST['placebridge_place_id'] ) ) : $old_place; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by sanitize_place_id().

		if ( '' === $new_place ) {
			delete_post_meta( $post_id, Post_Types::META_PLACE_ID );
		} else {
			update_post_meta( $post_id, Post_Types::META_PLACE_ID, $new_place );
		}

		if ( $new_place !== $old_place ) {
			if ( $old_place ) {
				Place_Data::forget( $old_place );
			}
			foreach ( array( Post_Types::META_LAT, Post_Types::META_LNG, Post_Types::META_GEO_UNTIL, Post_Types::META_FETCHED, Post_Types::META_ERROR ) as $meta ) {
				delete_post_meta( $post_id, $meta );
			}
			if ( $new_place && 'auto-draft' !== $post->post_status ) {
				Place_Data::refresh( $post_id );
			}
		}

		$raw       = isset( $_POST['placebridge_override'] ) && is_array( $_POST['placebridge_override'] ) ? wp_unslash( $_POST['placebridge_override'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
		$overrides = array();
		foreach ( Fields::overridable() as $key => $field ) {
			if ( ! isset( $raw[ $key ] ) || ! is_array( $raw[ $key ] ) ) {
				continue;
			}
			$mode = isset( $raw[ $key ]['mode'] ) ? sanitize_key( $raw[ $key ]['mode'] ) : Listing::MODE_AUTO;
			if ( ! in_array( $mode, array( Listing::MODE_AUTO, Listing::MODE_CUSTOM, Listing::MODE_HIDE ), true ) ) {
				$mode = Listing::MODE_AUTO;
			}
			$value = isset( $raw[ $key ]['value'] ) ? (string) $raw[ $key ]['value'] : '';
			switch ( $field['input'] ) {
				case 'url':
					$value = esc_url_raw( trim( $value ) );
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $value );
					break;
				default:
					$value = sanitize_text_field( $value );
			}
			if ( Listing::MODE_AUTO === $mode && '' === $value ) {
				continue;
			}
			$overrides[ $key ] = array(
				'mode'  => $mode,
				'value' => $value,
			);
		}

		if ( $overrides ) {
			update_post_meta( $post_id, Post_Types::META_OVERRIDES, $overrides );
		} else {
			delete_post_meta( $post_id, Post_Types::META_OVERRIDES );
		}
	}
}
