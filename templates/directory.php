<?php
/**
 * Directory grid with optional filters.
 *
 * Override: copy to yourtheme/placebridge/directory.php
 *
 * @package PlaceBridge
 * @var array $args {
 *     @type WP_Query $query    Listings.
 *     @type int      $columns  1-4.
 *     @type bool     $filters  Show filter form.
 *     @type string   $location Selected location slug.
 *     @type string   $category Selected category slug.
 *     @type string   $search   Search text.
 *     @type int      $paged    Current page.
 *     @type array    $fixed    Which filters are fixed by the shortcode/block.
 * }
 */

defined( 'ABSPATH' ) || exit;

use PlaceBridge\Post_Types;
use PlaceBridge\Templates;
use PlaceBridge\Listing;

$placebridge_q          = $args['query'];
$placebridge_has_google = false;
?>
<div class="placebridge-directory">
	<?php if ( $args['filters'] ) : ?>
		<form class="placebridge-filters" method="get" action="">
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Search', 'placebridge' ); ?></span>
				<input type="search" name="pb_q" value="<?php echo esc_attr( $args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'placebridge' ); ?>" />
			</label>
			<?php if ( empty( $args['fixed']['location'] ) ) : ?>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Location', 'placebridge' ); ?></span>
					<?php
					wp_dropdown_categories(
						array(
							'taxonomy'        => Post_Types::LOCATION,
							'name'            => 'pb_loc',
							'value_field'     => 'slug',
							'selected'        => $args['location'],
							'hierarchical'    => true,
							'show_option_all' => __( 'All locations', 'placebridge' ),
							'hide_empty'      => true,
							'orderby'         => 'name',
						)
					);
					?>
				</label>
			<?php endif; ?>
			<?php if ( empty( $args['fixed']['category'] ) && wp_count_terms( array( 'taxonomy' => Post_Types::CATEGORY ) ) ) : ?>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Category', 'placebridge' ); ?></span>
					<?php
					wp_dropdown_categories(
						array(
							'taxonomy'        => Post_Types::CATEGORY,
							'name'            => 'pb_cat',
							'value_field'     => 'slug',
							'selected'        => $args['category'],
							'hierarchical'    => true,
							'show_option_all' => __( 'All categories', 'placebridge' ),
							'hide_empty'      => true,
							'orderby'         => 'name',
						)
					);
					?>
				</label>
			<?php endif; ?>
			<button type="submit"><?php esc_html_e( 'Filter', 'placebridge' ); ?></button>
			<?php if ( ! empty( $args['active'] ) ) : ?>
				<a class="placebridge-clear" href="<?php echo esc_url( $args['clear'] ); ?>"><?php esc_html_e( 'Clear', 'placebridge' ); ?></a>
			<?php endif; ?>
		</form>
	<?php endif; ?>

	<?php if ( $placebridge_q->have_posts() ) : ?>
		<div class="placebridge-grid placebridge-cols-<?php echo (int) $args['columns']; ?>">
			<?php
			while ( $placebridge_q->have_posts() ) {
				$placebridge_q->the_post();
				$placebridge_view = Listing::view( get_the_ID() );
				if ( $placebridge_view['has_google'] ) {
					$placebridge_has_google = true;
				}
				echo Templates::render( 'listing-card', array( 'listing' => $placebridge_view ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes its output.
			}
			?>
		</div>

		<?php
		$placebridge_links = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( 'pb_page', '%#%' ) ),
				'format'    => '',
				'current'   => $args['paged'],
				'total'     => $placebridge_q->max_num_pages,
				'prev_text' => __( '« Previous', 'placebridge' ),
				'next_text' => __( 'Next »', 'placebridge' ),
			)
		);
		if ( $placebridge_links ) {
			echo '<nav class="placebridge-pagination">' . wp_kses_post( $placebridge_links ) . '</nav>';
		}
		?>

		<?php if ( $placebridge_has_google ) : ?>
			<p class="placebridge-attribution"><?php esc_html_e( 'Business information from', 'placebridge' ); ?> <span translate="no">Google Maps</span></p>
		<?php endif; ?>
	<?php else : ?>
		<p class="placebridge-empty">
			<?php esc_html_e( 'No listings found.', 'placebridge' ); ?>
			<?php if ( ! empty( $args['active'] ) ) : ?>
				<br /><a href="<?php echo esc_url( $args['clear'] ); ?>"><?php esc_html_e( 'Clear filters and show all', 'placebridge' ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>
</div>
