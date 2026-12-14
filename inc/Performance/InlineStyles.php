<?php
/**
 * Lets core inline the theme's small stylesheets.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * Core's `wp_maybe_inline_styles()` prints small stylesheets as `<style>`
 * instead of render-blocking `<link>` requests, smallest first, up to the
 * `styles_inline_size_limit` byte budget. It only considers handles with
 * `path` data, which theme files enqueued by URL lack.
 *
 * This adds `path` to every queued stylesheet served from the theme folder,
 * and raises the budget so the theme's files fit beside core block styles.
 * Larger files that do not fit stay as cacheable `<link>` requests.
 */
final class InlineStyles {

	/**
	 * Total inline budget in bytes (core default: 40000).
	 */
	public const LIMIT = 80000;

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		// Late, after every `wp_enqueue_scripts` callback; core inlines on `wp_head` priority 1, after this.
		add_action( 'wp_enqueue_scripts', array( $this, 'add_paths' ), PHP_INT_MAX );
		add_filter( 'styles_inline_size_limit', array( self::class, 'limit' ) );
	}

	/**
	 * Raise the inline budget, never lower it.
	 *
	 * @param mixed $limit Budget from earlier filters.
	 */
	public static function limit( mixed $limit ): int {
		return max( is_numeric( $limit ) ? (int) $limit : 0, self::LIMIT );
	}

	/**
	 * Add `path` data to queued theme stylesheets that lack it.
	 */
	public function add_paths(): void {
		$styles = wp_styles();
		$roots  = array(
			trailingslashit( get_stylesheet_directory_uri() ) => trailingslashit( get_stylesheet_directory() ),
			trailingslashit( get_template_directory_uri() )   => trailingslashit( get_template_directory() ),
		);

		foreach ( $styles->queue as $handle ) {
			$style = $styles->registered[ $handle ] ?? null;
			if ( null === $style || ! is_string( $style->src ) || '' === $style->src || $styles->get_data( $handle, 'path' ) ) {
				continue;
			}
			foreach ( $roots as $uri => $dir ) {
				$path = self::path_for( $style->src, $uri, $dir );
				if ( null !== $path && is_readable( $path ) ) {
					wp_style_add_data( $handle, 'path', $path );
					break;
				}
			}
		}
	}

	/**
	 * File path of a stylesheet URL inside a theme folder.
	 *
	 * @param string $src      Stylesheet URL, possibly with a query string.
	 * @param string $base_uri Theme folder URL with trailing slash.
	 * @param string $base_dir Theme folder path with trailing slash.
	 * @return string|null Null when the URL is outside the folder or not a `.css` file.
	 */
	public static function path_for( string $src, string $base_uri, string $base_dir ): ?string {
		$url = (string) strtok( $src, '?#' );
		if ( ! str_starts_with( $url, $base_uri ) ) {
			return null;
		}

		$relative = rawurldecode( substr( $url, strlen( $base_uri ) ) );
		if ( '' === $relative || ! str_ends_with( $relative, '.css' ) || str_contains( $relative, '..' ) || str_contains( $relative, '\\' ) ) {
			return null;
		}

		return $base_dir . $relative;
	}
}
