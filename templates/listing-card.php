<?php
/**
 * One card in the directory grid.
 *
 * Override: copy to yourtheme/placebridge/listing-card.php
 *
 * @package PlaceBridge
 * @var array $args { @type array $listing View model. }
 */

defined( 'ABSPATH' ) || exit;

use PlaceBridge\Templates;

$placebridge_l     = $args['listing'];
$placebridge_thumb = get_the_post_thumbnail( $placebridge_l['id'], 'medium_large', array( 'loading' => 'lazy' ) );
$placebridge_photo = ( ! $placebridge_thumb && ! empty( $placebridge_l['photos'][0]['url'] ) ) ? $placebridge_l['photos'][0]['url'] : '';
$placebridge_terms = get_the_terms( $placebridge_l['id'], PlaceBridge\Post_Types::LOCATION );
$placebridge_place = ( $placebridge_terms && ! is_wp_error( $placebridge_terms ) ) ? $placebridge_terms[0]->name : '';
?>
<article class="placebridge-card">
	<a class="placebridge-card-media" href="<?php echo esc_url( $placebridge_l['permalink'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $placebridge_thumb ) : ?>
			<?php echo $placebridge_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-generated img tag. ?>
		<?php elseif ( $placebridge_photo ) : ?>
			<img src="<?php echo esc_url( $placebridge_photo ); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />
		<?php else : ?>
			<span class="placebridge-card-placeholder"><?php Templates::icon( 'pin' ); ?></span>
		<?php endif; ?>
		<?php if ( $placebridge_l['fields']['category'] ) : ?>
			<span class="placebridge-card-chip"><?php echo esc_html( $placebridge_l['fields']['category'] ); ?></span>
		<?php endif; ?>
	</a>
	<div class="placebridge-card-body">
		<h3 class="placebridge-card-title"><a href="<?php echo esc_url( $placebridge_l['permalink'] ); ?>"><?php echo esc_html( $placebridge_l['title'] ); ?></a></h3>
		<?php if ( null !== $placebridge_l['rating'] ) : ?>
			<p class="placebridge-rating">
				<strong class="placebridge-rating-value"><?php echo esc_html( number_format_i18n( $placebridge_l['rating'], 1 ) ); ?></strong>
				<?php echo Templates::stars_html( $placebridge_l['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in stars_html(). ?>
				<span class="placebridge-rating-count">(<?php echo esc_html( number_format_i18n( $placebridge_l['rating_count'] ) ); ?>)</span>
			</p>
		<?php endif; ?>
		<?php if ( $placebridge_l['fields']['address'] || $placebridge_place ) : ?>
			<p class="placebridge-card-address"><?php Templates::icon( 'pin' ); ?><span><?php echo esc_html( $placebridge_l['fields']['address'] ? $placebridge_l['fields']['address'] : $placebridge_place ); ?></span></p>
		<?php endif; ?>
		<a class="placebridge-card-link" href="<?php echo esc_url( $placebridge_l['permalink'] ); ?>"><?php esc_html_e( 'View details', 'placebridge' ); ?> &rarr;</a>
	</div>
</article>
