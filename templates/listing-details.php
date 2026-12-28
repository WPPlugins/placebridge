<?php
/**
 * Listing details box.
 *
 * Override: copy to yourtheme/placebridge/listing-details.php
 *
 * @package PlaceBridge
 * @var array $args { @type array $listing View model from PlaceBridge\Listing::view(). }
 */

defined( 'ABSPATH' ) || exit;

use PlaceBridge\Templates;

$placebridge_l      = $args['listing'];
$placebridge_f      = $placebridge_l['fields'];
$placebridge_status = PlaceBridge\Listing::status_label( $placebridge_l['status'] );
$placebridge_photos = $placebridge_l['photos'];
$placebridge_tel    = $placebridge_f['phone'] ? preg_replace( '/[^0-9+]/', '', $placebridge_f['phone'] ) : '';
$placebridge_today  = (int) wp_date( 'N' ) - 1; // 0 = Monday, matches Google's weekday order.
?>
<section class="placebridge-details" aria-label="<?php esc_attr_e( 'Business details', 'placebridge' ); ?>">

	<?php if ( $placebridge_photos ) : ?>
		<div class="placebridge-gallery placebridge-gallery-<?php echo (int) min( 3, count( $placebridge_photos ) ); ?>">
			<?php foreach ( array_slice( $placebridge_photos, 0, 3 ) as $placebridge_i => $placebridge_photo ) : ?>
				<figure class="placebridge-photo">
					<a href="<?php echo esc_url( $placebridge_photo['url'] ); ?>" target="_blank" rel="noopener nofollow">
						<img src="<?php echo esc_url( $placebridge_photo['url'] ); ?>" alt="<?php echo esc_attr( $placebridge_l['title'] ); ?>" loading="<?php echo 0 === $placebridge_i ? 'eager' : 'lazy'; ?>" decoding="async" referrerpolicy="no-referrer" />
					</a>
					<?php if ( ! empty( $placebridge_photo['attributions'] ) ) : ?>
						<figcaption>
							<?php
							esc_html_e( 'Photo:', 'placebridge' );
							foreach ( $placebridge_photo['attributions'] as $placebridge_attr ) {
								echo ' ';
								if ( $placebridge_attr['uri'] ) {
									printf( '<a href="%s" target="_blank" rel="noopener nofollow">%s</a>', esc_url( $placebridge_attr['uri'] ), esc_html( $placebridge_attr['name'] ) );
								} else {
									echo esc_html( $placebridge_attr['name'] );
								}
							}
							?>
						</figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="placebridge-summary-bar">
		<div class="placebridge-summary-meta">
			<?php if ( $placebridge_f['category'] ) : ?>
				<span class="placebridge-chip"><?php echo esc_html( $placebridge_f['category'] ); ?></span>
			<?php endif; ?>
			<?php if ( $placebridge_status ) : ?>
				<span class="placebridge-chip is-closed"><?php echo esc_html( $placebridge_status ); ?></span>
			<?php endif; ?>
			<?php if ( null !== $placebridge_l['price_level'] && $placebridge_l['price_level'] > 0 ) : ?>
				<span class="placebridge-chip"><?php echo esc_html( str_repeat( (string) apply_filters( 'placebridge_price_symbol', '$' ), (int) $placebridge_l['price_level'] ) ); ?></span>
			<?php endif; ?>
			<?php if ( null !== $placebridge_l['rating'] ) : ?>
				<span class="placebridge-rating">
					<strong class="placebridge-rating-value"><?php echo esc_html( number_format_i18n( $placebridge_l['rating'], 1 ) ); ?></strong>
					<?php echo Templates::stars_html( $placebridge_l['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in stars_html(). ?>
					<span class="placebridge-rating-count">
						<?php
						/* translators: %s: number of Google reviews. */
						echo esc_html( sprintf( _n( '%s review', '%s reviews', $placebridge_l['rating_count'], 'placebridge' ), number_format_i18n( $placebridge_l['rating_count'] ) ) );
						?>
					</span>
				</span>
			<?php endif; ?>
		</div>

		<div class="placebridge-actions">
			<?php if ( $placebridge_tel ) : ?>
				<a class="placebridge-btn is-primary" href="<?php echo esc_url( 'tel:' . $placebridge_tel ); ?>"><?php Templates::icon( 'phone' ); ?><?php esc_html_e( 'Call', 'placebridge' ); ?></a>
			<?php endif; ?>
			<?php if ( $placebridge_l['maps_url'] ) : ?>
				<a class="placebridge-btn" href="<?php echo esc_url( $placebridge_l['maps_url'] ); ?>" target="_blank" rel="noopener"><?php Templates::icon( 'pin' ); ?><?php esc_html_e( 'Directions', 'placebridge' ); ?></a>
			<?php endif; ?>
			<?php if ( $placebridge_f['website'] ) : ?>
				<a class="placebridge-btn" href="<?php echo esc_url( $placebridge_f['website'] ); ?>" target="_blank" rel="noopener"><?php Templates::icon( 'globe' ); ?><?php esc_html_e( 'Website', 'placebridge' ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<div class="placebridge-columns">
		<ul class="placebridge-info">
			<?php if ( $placebridge_f['address'] ) : ?>
				<li>
					<?php Templates::icon( 'pin' ); ?>
					<span>
						<span class="placebridge-info-label"><?php esc_html_e( 'Address', 'placebridge' ); ?></span>
						<?php echo esc_html( $placebridge_f['address'] ); ?>
					</span>
				</li>
			<?php endif; ?>
			<?php if ( $placebridge_f['phone'] ) : ?>
				<li>
					<?php Templates::icon( 'phone' ); ?>
					<span>
						<span class="placebridge-info-label"><?php esc_html_e( 'Phone', 'placebridge' ); ?></span>
						<a href="<?php echo esc_url( 'tel:' . $placebridge_tel ); ?>"><?php echo esc_html( $placebridge_f['phone'] ); ?></a>
					</span>
				</li>
			<?php endif; ?>
			<?php if ( $placebridge_f['website'] ) : ?>
				<li>
					<?php Templates::icon( 'globe' ); ?>
					<span>
						<span class="placebridge-info-label"><?php esc_html_e( 'Website', 'placebridge' ); ?></span>
						<a href="<?php echo esc_url( $placebridge_f['website'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $placebridge_f['website'] ) ) ); ?></a>
					</span>
				</li>
			<?php endif; ?>
		</ul>

		<?php if ( ! empty( $placebridge_f['hours'] ) ) : ?>
			<div class="placebridge-hours">
				<h3><?php Templates::icon( 'clock' ); ?><?php esc_html_e( 'Opening hours', 'placebridge' ); ?></h3>
				<table>
					<?php
					$placebridge_lines = (array) $placebridge_f['hours'];
					foreach ( $placebridge_lines as $placebridge_n => $placebridge_line ) :
						$placebridge_parts   = explode( ':', $placebridge_line, 2 );
						$placebridge_is_today = 7 === count( $placebridge_lines ) && $placebridge_n === $placebridge_today;
						?>
						<tr class="<?php echo $placebridge_is_today ? 'is-today' : ''; ?>">
							<?php if ( 2 === count( $placebridge_parts ) ) : ?>
								<th scope="row"><?php echo esc_html( trim( $placebridge_parts[0] ) ); ?></th>
								<td><?php echo esc_html( trim( $placebridge_parts[1] ) ); ?></td>
							<?php else : ?>
								<td colspan="2"><?php echo esc_html( $placebridge_line ); ?></td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $placebridge_f['summary'] ) : ?>
		<p class="placebridge-summary"><?php echo esc_html( $placebridge_f['summary'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $placebridge_l['reviews'] ) ) : ?>
		<div class="placebridge-reviews">
			<h3><?php esc_html_e( 'Reviews', 'placebridge' ); ?></h3>
			<?php foreach ( $placebridge_l['reviews'] as $placebridge_review ) : ?>
				<blockquote class="placebridge-review">
					<p class="placebridge-review-head">
						<?php if ( $placebridge_review['author_photo'] ) : ?>
							<img src="<?php echo esc_url( $placebridge_review['author_photo'] ); ?>" alt="" width="36" height="36" loading="lazy" referrerpolicy="no-referrer" />
						<?php endif; ?>
						<span>
							<?php if ( $placebridge_review['author_uri'] ) : ?>
								<a class="placebridge-review-author" href="<?php echo esc_url( $placebridge_review['author_uri'] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $placebridge_review['author'] ); ?></a>
							<?php else : ?>
								<span class="placebridge-review-author"><?php echo esc_html( $placebridge_review['author'] ); ?></span>
							<?php endif; ?>
							<?php echo Templates::stars_html( $placebridge_review['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in stars_html(). ?>
							<span class="placebridge-review-time"><?php echo esc_html( $placebridge_review['time'] ); ?></span>
						</span>
					</p>
					<p><?php echo esc_html( $placebridge_review['text'] ); ?></p>
				</blockquote>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php
	/**
	 * Fires before the attribution line, for add-ons (maps, schema, contact buttons).
	 *
	 * @param array $placebridge_l Listing view.
	 */
	do_action( 'placebridge_listing_details_after', $placebridge_l );
	?>

	<?php if ( $placebridge_l['has_google'] ) : ?>
		<p class="placebridge-attribution"><?php esc_html_e( 'Business information from', 'placebridge' ); ?> <span translate="no">Google Maps</span></p>
	<?php endif; ?>
</section>
