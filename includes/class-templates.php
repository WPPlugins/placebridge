<?php
/**
 * Template loader. Themes can override any template by copying it to
 * yourtheme/placebridge/{name}.php.
 *
 * @package PlaceBridge
 */

namespace PlaceBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Templates.
 */
final class Templates {

	/**
	 * Locate a template.
	 *
	 * @param string $name Template name without .php.
	 * @return string Path.
	 */
	public static function locate( $name ) {
		$name  = sanitize_file_name( $name );
		$theme = locate_template( array( 'placebridge/' . $name . '.php' ) );
		$path  = $theme ? $theme : PLACEBRIDGE_DIR . 'templates/' . $name . '.php';

		/**
		 * Filter the template path.
		 *
		 * @param string $path Path.
		 * @param string $name Template name.
		 */
		return apply_filters( 'placebridge_template_path', $path, $name );
	}

	/**
	 * Render a template to a string.
	 *
	 * @param string $name Template name.
	 * @param array  $vars Variables available as $args inside the template.
	 * @return string
	 */
	public static function render( $name, array $vars = array() ) {
		$path = self::locate( $name );
		if ( ! is_readable( $path ) ) {
			return '';
		}
		$args = $vars; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- used by the template.
		ob_start();
		include $path;
		return (string) ob_get_clean();
	}

	/**
	 * Print a small inline SVG icon (decorative).
	 *
	 * @param string $name pin|phone|globe|clock.
	 */
	public static function icon( $name ) {
		$paths = array(
			'pin'   => '<path d="M12 22s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="10" r="2.5"/>',
			'phone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
			'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
			'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted SVG markup.
		echo '<svg class="placebridge-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Star rating: grey stars with a gold layer clipped to the exact rating.
	 *
	 * @param float $rating Rating 0-5.
	 * @return string HTML.
	 */
	public static function stars_html( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		/* translators: %s: rating, e.g. 4.5. */
		$label = sprintf( __( 'Rated %s out of 5', 'placebridge' ), number_format_i18n( $rating, 1 ) );
		return sprintf(
			'<span class="placebridge-stars" role="img" aria-label="%1$s"><span class="placebridge-stars-fill" style="width:%2$s%%"></span></span>',
			esc_attr( $label ),
			esc_attr( (string) round( $rating / 5 * 100, 1 ) )
		);
	}

	/**
	 * Star string like "4.6 ★★★★½".
	 *
	 * @param float $rating Rating 0-5.
	 * @return string
	 */
	public static function stars( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		$full   = (int) floor( $rating );
		$half   = ( $rating - $full ) >= 0.5 ? 1 : 0;
		return str_repeat( '★', $full ) . ( $half ? '½' : '' ) . str_repeat( '☆', 5 - $full - $half );
	}
}
