<?php
/**
 * Inlines the small base stylesheet.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

use WubShop\Core\Options;

/**
 * Prints `assets/css/base.css` as an inline `<style>` early in `<head>`, so
 * first paint never waits for a stylesheet request. Everything else loads per
 * block (see BlockStyles). The CSS can be replaced or emptied with the
 * `wub_shop_base_css` filter.
 */
final class BaseCss {

	/**
	 * Theme-relative path of the base stylesheet.
	 */
	public const FILE = 'assets/css/base.css';

	/**
	 * Optional stylesheet inlined when the `performance.view_transitions` option is on.
	 */
	public const TRANSITIONS_FILE = 'assets/css/view-transitions.css';

	/**
	 * Device visibility classes used by the conditional visibility extension.
	 */
	public const VISIBILITY_FILE = 'assets/css/visibility.css';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_style' ), 2 );
		add_action( 'enqueue_block_assets', array( $this, 'editor_style' ) );
	}

	/**
	 * Give the editor canvas the same resets (box-sizing, media sizing, screen
	 * reader text) so blocks lay out as they do on the front end. Device
	 * visibility rules are left out so hidden blocks stay editable.
	 */
	public function editor_style(): void {
		if ( ! is_admin() ) {
			return;
		}
		$css = apply_filters( 'wub_shop_base_css', self::load( WUB_SHOP_DIR . '/' . self::FILE ) );
		$css = is_string( $css ) ? self::minify( $css ) : '';
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'wub-shop-base-editor', false, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Inline only.
		wp_add_inline_style( 'wub-shop-base-editor', $css );
		wp_enqueue_style( 'wub-shop-base-editor' );
	}

	/**
	 * Print the inline style tag.
	 */
	public function print_style(): void {
		$css = apply_filters( 'wub_shop_base_css', $this->source() );
		$css = is_string( $css ) ? self::minify( $css ) : '';

		if ( '' === $css ) {
			return;
		}

		// CSS cannot be HTML-escaped without corrupting selectors; only a closing style tag is neutralised.
		printf( "<style id=\"wub-shop-base\">%s</style>\n", str_ireplace( '</style', '<\/style', $css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Base CSS plus the parts enabled in theme options.
	 */
	private function source(): string {
		$css = self::load( WUB_SHOP_DIR . '/' . self::FILE );

		if ( Options::get( 'performance.view_transitions' ) ) {
			$css .= self::load( WUB_SHOP_DIR . '/' . self::TRANSITIONS_FILE );
		}

		$css .= self::load( WUB_SHOP_DIR . '/' . self::VISIBILITY_FILE );

		$width = (int) Options::get( 'general.content_width' );
		if ( $width > 0 ) {
			$css .= sprintf( ':root{--wp--style--global--content-size:%dpx}', $width );
		}

		return $css;
	}

	/**
	 * Read a CSS file; empty string when missing.
	 *
	 * @param string $path Absolute path.
	 */
	public static function load( string $path ): string {
		if ( ! is_readable( $path ) ) {
			return '';
		}
		$css = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		return false === $css ? '' : $css;
	}

	/**
	 * Conservative minifier: strips comments and collapses whitespace.
	 * Safe for hand-written CSS with no comment markers inside strings or URLs.
	 *
	 * @param string $css Source CSS.
	 */
	public static function minify( string $css ): string {
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = (string) preg_replace( '/\s+/', ' ', $css );
		$css = (string) preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
		$css = (string) preg_replace( '/:\s+/', ':', $css );
		return trim( str_replace( ';}', '}', $css ) );
	}
}
