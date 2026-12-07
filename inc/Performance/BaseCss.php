<?php
/**
 * Inlines the small base stylesheet.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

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
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_style' ), 2 );
	}

	/**
	 * Print the inline style tag.
	 */
	public function print_style(): void {
		$css = apply_filters( 'wub_shop_base_css', self::load( WUB_SHOP_DIR . '/' . self::FILE ) );
		$css = is_string( $css ) ? self::minify( $css ) : '';

		if ( '' === $css ) {
			return;
		}

		// CSS cannot be HTML-escaped without corrupting selectors; only a closing style tag is neutralised.
		printf( "<style id=\"wub-shop-base\">%s</style>\n", str_ireplace( '</style', '<\/style', $css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
