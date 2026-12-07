<?php
/**
 * Preloads the primary font file.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * Only the primary (Latin, upright) subset is preloaded; other subsets are
 * fetched by the browser on demand through their `unicode-range`. Preloading
 * more would compete with the LCP image for bandwidth.
 *
 * The list is adjustable with the `wub_shop_preload_fonts` filter (return an
 * empty array to disable) until the theme options page takes over.
 */
final class FontPreload {

	/**
	 * Theme-relative paths preloaded by default.
	 *
	 * @var list<string>
	 */
	public const DEFAULTS = array(
		'assets/fonts/inter/inter-latin-wght-normal.woff2',
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_links' ), 1 );
	}

	/**
	 * Print `<link rel="preload">` tags.
	 */
	public function print_links(): void {
		$filtered = apply_filters( 'wub_shop_preload_fonts', self::DEFAULTS );

		foreach ( self::sanitize( is_array( $filtered ) ? $filtered : array() ) as $path ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( $path ) )
			);
		}
	}

	/**
	 * Keep unique, relative `.woff2` paths only.
	 *
	 * @param array<mixed> $paths Candidate paths.
	 * @return list<string>
	 */
	public static function sanitize( array $paths ): array {
		$clean = array();
		foreach ( $paths as $path ) {
			if ( ! is_string( $path ) ) {
				continue;
			}
			$path = ltrim( $path, '/' );
			if ( str_ends_with( $path, '.woff2' ) && ! str_contains( $path, '..' ) && ! str_contains( $path, '://' ) ) {
				$clean[ $path ] = true;
			}
		}
		return array_keys( $clean );
	}
}
