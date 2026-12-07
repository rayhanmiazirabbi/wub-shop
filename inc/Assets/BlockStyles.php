<?php
/**
 * Per-block stylesheets.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Assets;

/**
 * Registers every `assets/css/blocks/<namespace>-<block>.css` file with
 * `wp_enqueue_block_style()`, so it loads only on pages that render that
 * block (small files are inlined by core). `core-post-title.css` styles
 * `core/post-title`; `woocommerce-product-button.css` styles
 * `woocommerce/product-button`.
 */
final class BlockStyles {

	/**
	 * Theme-relative directory holding block stylesheets.
	 */
	public const DIR = 'assets/css/blocks';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'enqueue_all' ) );
	}

	/**
	 * Register each block stylesheet found on disk.
	 */
	public function enqueue_all(): void {
		$files = glob( WUB_SHOP_DIR . '/' . self::DIR . '/*.css' );

		foreach ( false === $files ? array() : $files as $file ) {
			$name = self::block_name( basename( $file ) );
			if ( null === $name ) {
				continue;
			}

			wp_enqueue_block_style(
				$name,
				array(
					'handle' => 'wub-shop-block-' . str_replace( '/', '-', $name ),
					'src'    => get_theme_file_uri( self::DIR . '/' . basename( $file ) ),
					'path'   => $file,
					'ver'    => (string) filemtime( $file ),
				)
			);
		}
	}

	/**
	 * Map a stylesheet file name to a block name.
	 *
	 * @param string $filename E.g. `core-post-title.css`.
	 * @return string|null `core/post-title`, or null when the name does not fit the pattern.
	 */
	public static function block_name( string $filename ): ?string {
		if ( 1 !== preg_match( '/^([a-z][a-z0-9]*)-([a-z][a-z0-9-]*)\.css$/', $filename, $m ) ) {
			return null;
		}
		return $m[1] . '/' . $m[2];
	}
}
