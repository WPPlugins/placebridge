<?php
/**
 * Full-page template for the listings archive and location/category pages
 * (classic themes only; block themes keep their own archive template).
 *
 * Override: copy to yourtheme/placebridge/archive-listings.php
 *
 * @package PlaceBridge
 */

defined( 'ABSPATH' ) || exit;

use PlaceBridge\Frontend;
use PlaceBridge\Post_Types;

$placebridge_atts = array( 'per_page' => (int) get_option( 'posts_per_page', 12 ) );
$placebridge_term = is_tax() ? get_queried_object() : null;
if ( $placebridge_term instanceof WP_Term ) {
	$placebridge_atts[ Post_Types::LOCATION === $placebridge_term->taxonomy ? 'location' : 'category' ] = $placebridge_term->slug;
	$placebridge_title = single_term_title( '', false );
	$placebridge_desc  = term_description( $placebridge_term );
} else {
	$placebridge_title = post_type_archive_title( '', false );
	$placebridge_desc  = get_the_post_type_description();
}

get_header();
?>
<main id="primary" class="placebridge-archive">
	<header class="placebridge-archive-header">
		<?php
		if ( $placebridge_term instanceof WP_Term && $placebridge_term->parent ) {
			$placebridge_crumbs = array();
			foreach ( array_reverse( get_ancestors( $placebridge_term->term_id, $placebridge_term->taxonomy, 'taxonomy' ) ) as $placebridge_parent_id ) {
				$placebridge_parent   = get_term( $placebridge_parent_id, $placebridge_term->taxonomy );
				$placebridge_crumbs[] = sprintf( '<a href="%s">%s</a>', esc_url( (string) get_term_link( $placebridge_parent ) ), esc_html( $placebridge_parent->name ) );
			}
			echo '<p class="placebridge-crumbs">' . implode( ' &rsaquo; ', $placebridge_crumbs ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		?>
		<h1><?php echo esc_html( $placebridge_title ); ?></h1>
		<?php if ( $placebridge_desc ) : ?>
			<div class="placebridge-archive-desc"><?php echo wp_kses_post( wpautop( $placebridge_desc ) ); ?></div>
		<?php endif; ?>
	</header>
	<?php echo Frontend::render_directory( $placebridge_atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes its output. ?>
</main>
<?php
get_footer();
