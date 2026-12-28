<?php
/**
 * Settings screen.
 *
 * @package PlaceBridge
 *
 * @var array  $placebridge_s       Settings.
 * @var string $placebridge_name    Option name.
 * @var array  $placebridge_fields  Field registry.
 * @var array  $placebridge_tiers   Tier labels.
 * @var array  $placebridge_enabled Enabled field keys.
 * @var int    $placebridge_tier    Current billing tier.
 */

defined( 'ABSPATH' ) || exit;

use PlaceBridge\Log;
use PlaceBridge\Settings;

$placebridge_n = static function ( $key ) use ( $placebridge_name ) {
	return $placebridge_name . '[' . $key . ']';
};
?>
<div class="wrap placebridge-settings">
	<?php \PlaceBridge\Admin\Admin::header( __( 'Settings', 'placebridge' ) ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'placebridge' ); ?>

		<div class="placebridge-card">
		<h2><?php esc_html_e( 'Google connection', 'placebridge' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="placebridge-api-key"><?php esc_html_e( 'Places API key', 'placebridge' ); ?></label></th>
				<td>
					<?php if ( Settings::key_from_constant() ) : ?>
						<p><code>PLACEBRIDGE_API_KEY</code> <?php esc_html_e( 'is set in wp-config.php and is being used.', 'placebridge' ); ?></p>
						<input type="hidden" name="<?php echo esc_attr( $placebridge_n( 'api_key' ) ); ?>" value="" />
					<?php else : ?>
						<input type="password" class="regular-text" id="placebridge-api-key" autocomplete="off" name="<?php echo esc_attr( $placebridge_n( 'api_key' ) ); ?>" value="<?php echo $placebridge_s['api_key'] ? esc_attr( str_repeat( '*', 20 ) ) : ''; ?>" />
					<?php endif; ?>
					<button type="button" class="button" id="placebridge-test-key"><?php esc_html_e( 'Test connection', 'placebridge' ); ?></button>
					<span id="placebridge-test-result" aria-live="polite"></span>
					<p class="description">
						<?php esc_html_e( 'Enable "Places API (New)" in Google Cloud, create a key, and restrict it to that API. Requests are made from your server, so restrict the key by your server IP, not by website referrer. You can also define PLACEBRIDGE_API_KEY in wp-config.php.', 'placebridge' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="placebridge-language"><?php esc_html_e( 'Language / region', 'placebridge' ); ?></label></th>
				<td>
					<input type="text" class="small-text" id="placebridge-language" name="<?php echo esc_attr( $placebridge_n( 'language' ) ); ?>" value="<?php echo esc_attr( $placebridge_s['language'] ); ?>" placeholder="en" />
					<input type="text" class="small-text" name="<?php echo esc_attr( $placebridge_n( 'region' ) ); ?>" value="<?php echo esc_attr( $placebridge_s['region'] ); ?>" placeholder="IN" aria-label="<?php esc_attr_e( 'Region code', 'placebridge' ); ?>" />
					<p class="description"><?php esc_html_e( 'Optional. Language code (e.g. en, hi, fr) and two-letter region code for results.', 'placebridge' ); ?></p>
				</td>
			</tr>
		</table>
		</div>

		<div class="placebridge-card">
		<h2><?php esc_html_e( 'Data and cost', 'placebridge' ); ?></h2>
		<p class="description placebridge-narrow">
			<?php esc_html_e( 'Google bills each Place Details request at the highest tier of any field you request. Turn off what you do not show to keep costs down.', 'placebridge' ); ?>
		</p>
		<table class="widefat striped placebridge-fields">
			<thead>
				<tr>
					<th class="check-column"></th>
					<th><?php esc_html_e( 'Field', 'placebridge' ); ?></th>
					<th><?php esc_html_e( 'Billing tier', 'placebridge' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $placebridge_fields as $placebridge_key => $placebridge_field ) : ?>
					<tr>
						<th class="check-column" scope="row">
							<input type="checkbox" id="placebridge-field-<?php echo esc_attr( $placebridge_key ); ?>" name="<?php echo esc_attr( $placebridge_n( 'fields' ) ); ?>[]" value="<?php echo esc_attr( $placebridge_key ); ?>" data-tier="<?php echo (int) $placebridge_field['tier']; ?>" <?php checked( in_array( $placebridge_key, $placebridge_enabled, true ) ); ?> />
						</th>
						<td><label for="placebridge-field-<?php echo esc_attr( $placebridge_key ); ?>"><?php echo esc_html( $placebridge_field['label'] ); ?></label></td>
						<td><span class="placebridge-tier tier-<?php echo (int) $placebridge_field['tier']; ?>"><?php echo esc_html( $placebridge_tiers[ $placebridge_field['tier'] ] ); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="placebridge-billing">
			<?php esc_html_e( 'Each listing refresh is billed as:', 'placebridge' ); ?>
			<strong id="placebridge-billing-tier"><?php echo esc_html( $placebridge_tiers[ $placebridge_tier ] ); ?></strong>
			<?php esc_html_e( '+ one "Place Details Photos" request per photo shown.', 'placebridge' ); ?>
		</p>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="placebridge-ttl"><?php esc_html_e( 'Cache Google data for', 'placebridge' ); ?></label></th>
				<td>
					<select id="placebridge-ttl" name="<?php echo esc_attr( $placebridge_n( 'cache_ttl' ) ); ?>">
						<?php foreach ( Settings::ttl_choices() as $placebridge_secs => $placebridge_label ) : ?>
							<option value="<?php echo (int) $placebridge_secs; ?>" <?php selected( (int) $placebridge_s['cache_ttl'], $placebridge_secs ); ?>><?php echo esc_html( $placebridge_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description placebridge-narrow">
						<?php esc_html_e( 'PlaceBridge stores only the Place ID permanently. Other Google data is kept in a temporary cache, and coordinates for up to 30 days. Longer caching lowers your bill. Shorter caching keeps data fresher and closer to Google Maps Platform terms. Check the current terms for your use case.', 'placebridge' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Photos', 'placebridge' ); ?></th>
				<td>
					<label><?php esc_html_e( 'Show up to', 'placebridge' ); ?> <input type="number" min="0" max="10" class="small-text" name="<?php echo esc_attr( $placebridge_n( 'photo_count' ) ); ?>" value="<?php echo (int) $placebridge_s['photo_count']; ?>" /> <?php esc_html_e( 'photos', 'placebridge' ); ?></label>
					&nbsp;
					<label><?php esc_html_e( 'max width', 'placebridge' ); ?> <input type="number" min="200" max="4800" step="100" class="small-text" name="<?php echo esc_attr( $placebridge_n( 'photo_width' ) ); ?>" value="<?php echo (int) $placebridge_s['photo_width']; ?>" /> px</label>
					<p class="description"><?php esc_html_e( 'Photos are shown from Google with their author credits. They are never copied into your Media Library. Featured images you upload yourself always take priority on cards.', 'placebridge' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="placebridge-reviews"><?php esc_html_e( 'Reviews to show', 'placebridge' ); ?></label></th>
				<td><input type="number" min="0" max="5" class="small-text" id="placebridge-reviews" name="<?php echo esc_attr( $placebridge_n( 'review_count' ) ); ?>" value="<?php echo (int) $placebridge_s['review_count']; ?>" /> <span class="description"><?php esc_html_e( 'Requires the "Reviews" field.', 'placebridge' ); ?></span></td>
			</tr>
		</table>
		</div>

		<div class="placebridge-card">
		<h2><?php esc_html_e( 'Directory', 'placebridge' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Labels', 'placebridge' ); ?></th>
				<td>
					<input type="text" name="<?php echo esc_attr( $placebridge_n( 'label_singular' ) ); ?>" value="<?php echo esc_attr( $placebridge_s['label_singular'] ); ?>" aria-label="<?php esc_attr_e( 'Singular label', 'placebridge' ); ?>" />
					<input type="text" name="<?php echo esc_attr( $placebridge_n( 'label_plural' ) ); ?>" value="<?php echo esc_attr( $placebridge_s['label_plural'] ); ?>" aria-label="<?php esc_attr_e( 'Plural label', 'placebridge' ); ?>" />
					<p class="description"><?php esc_html_e( 'For example "Venue / Venues", "Clinic / Clinics" or "Restaurant / Restaurants".', 'placebridge' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="placebridge-slug"><?php esc_html_e( 'URL slug', 'placebridge' ); ?></label></th>
				<td>
					<code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" id="placebridge-slug" name="<?php echo esc_attr( $placebridge_n( 'slug' ) ); ?>" value="<?php echo esc_attr( $placebridge_s['slug'] ); ?>" /><code>/listing-name/</code>
					<p class="description">
						<?php
						/* translators: 1: example location URL, 2: example category URL. */
						printf( esc_html__( 'Locations live at %1$s and categories at %2$s.', 'placebridge' ), '<code>/' . esc_html( $placebridge_s['slug'] ) . '/location/…</code>', '<code>/' . esc_html( $placebridge_s['slug'] ) . '/category/…</code>' );
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Behaviour', 'placebridge' ); ?></th>
				<td>
					<fieldset>
						<label><input type="checkbox" name="<?php echo esc_attr( $placebridge_n( 'auto_display' ) ); ?>" value="1" <?php checked( $placebridge_s['auto_display'] ); ?> /> <?php esc_html_e( 'Show the details box automatically below the content of each listing', 'placebridge' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $placebridge_n( 'archive_layout' ) ); ?>" value="1" <?php checked( $placebridge_s['archive_layout'] ); ?> /> <?php esc_html_e( 'Use the PlaceBridge grid layout on the listings archive and location/category pages (classic themes)', 'placebridge' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $placebridge_n( 'assign_locations' ) ); ?>" value="1" <?php checked( $placebridge_s['assign_locations'] ); ?> /> <?php esc_html_e( 'Build Country › State › City locations from the address (only when a listing has no location yet)', 'placebridge' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Uninstall', 'placebridge' ); ?></th>
				<td>
					<label><input type="checkbox" name="<?php echo esc_attr( $placebridge_n( 'delete_data' ) ); ?>" value="1" <?php checked( $placebridge_s['delete_data'] ); ?> /> <?php esc_html_e( 'Delete all listings, locations and categories when the plugin is deleted', 'placebridge' ); ?></label>
				</td>
			</tr>
		</table>
		</div>

		<?php
		/**
		 * Add-ons can print extra settings rows here (inside the same form).
		 *
		 * @param array $placebridge_s Current settings.
		 */
		do_action( 'placebridge_settings_after', $placebridge_s );

		submit_button();
		?>
	</form>

	<div class="placebridge-card">
	<h2 id="placebridge-log"><?php esc_html_e( 'Recent activity', 'placebridge' ); ?></h2>
	<?php $placebridge_log = Log::entries(); ?>
	<?php if ( $placebridge_log ) : ?>
		<table class="widefat striped placebridge-log">
			<tbody>
				<?php foreach ( $placebridge_log as $placebridge_entry ) : ?>
					<tr class="<?php echo 'error' === $placebridge_entry['level'] ? 'is-error' : ''; ?>">
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $placebridge_entry['time'] ) ); ?></td>
						<td>
							<?php
							if ( $placebridge_entry['post_id'] && get_post( $placebridge_entry['post_id'] ) ) {
								printf( '<a href="%s">%s</a>', esc_url( (string) get_edit_post_link( $placebridge_entry['post_id'] ) ), esc_html( get_the_title( $placebridge_entry['post_id'] ) ) );
							}
							?>
						</td>
						<td><?php echo esc_html( $placebridge_entry['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="placebridge_clear_log" />
			<?php wp_nonce_field( 'placebridge_clear_log' ); ?>
			<?php submit_button( __( 'Clear log', 'placebridge' ), 'secondary small', 'submit', false ); ?>
		</form>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing logged yet.', 'placebridge' ); ?></p>
	<?php endif; ?>
	</div>

	<div class="placebridge-card placebridge-help-card">
	<p class="placebridge-help">
		<?php
		/* translators: 1: directory shortcode, 2: listing shortcode. */
		printf( esc_html__( 'Show listings with the "Listings Directory" and "Listing Details" blocks, or the %1$s and %2$s shortcodes.', 'placebridge' ), '<code>[placebridge_directory]</code>', '<code>[placebridge_listing]</code>' );
		?>
	</p>
	</div>
	<?php unset( $placebridge_n ); ?>
</div>
