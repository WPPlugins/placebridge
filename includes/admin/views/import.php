<?php
/**
 * Import screen: search Google, pick places, create draft listings.
 *
 * @package PlaceBridge
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="wrap placebridge-import">
	<?php \PlaceBridge\Admin\Admin::header( __( 'Import from Google', 'placebridge' ) ); ?>
	<div class="placebridge-card">
	<p class="description placebridge-narrow">
		<?php esc_html_e( 'Search Google for businesses, tick the ones you want and import them as draft listings. Each import stores the Place ID, uses the Google name as the title (you can edit it), and fetches the details once to build locations.', 'placebridge' ); ?>
	</p>

	<form id="placebridge-search-form" class="placebridge-search">
		<label for="placebridge-search-q" class="screen-reader-text"><?php esc_html_e( 'Search text', 'placebridge' ); ?></label>
		<input type="search" id="placebridge-search-q" class="regular-text" required placeholder="<?php esc_attr_e( 'e.g. dentists in Pune', 'placebridge' ); ?>" />
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Search Google', 'placebridge' ); ?></button>
		<span class="description"><?php esc_html_e( 'Each search page (up to 20 results) is one "Text Search Pro" request.', 'placebridge' ); ?></span>
	</form>

	<div id="placebridge-results" aria-live="polite"></div>

	<p class="placebridge-import-actions" hidden>
		<button type="button" class="button button-primary" id="placebridge-import-selected"><?php esc_html_e( 'Import selected as drafts', 'placebridge' ); ?></button>
		<button type="button" class="button" id="placebridge-load-more" hidden><?php esc_html_e( 'Load more', 'placebridge' ); ?></button>
		<span id="placebridge-import-status" aria-live="polite"></span>
	</p>
	</div>
</div>
