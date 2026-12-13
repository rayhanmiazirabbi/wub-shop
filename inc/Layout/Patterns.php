<?php
/**
 * Block pattern categories.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

/**
 * Pattern files in `patterns/` register themselves; this adds the categories
 * the library patterns belong to.
 */
final class Patterns {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_categories' ) );
	}

	/**
	 * Category slugs, used by pattern file headers.
	 */
	public const SLUGS = array( 'wub-shop-ecommerce', 'wub-shop-pages' );

	/**
	 * Category slug => label.
	 *
	 * @return array<string, string>
	 */
	public static function categories(): array {
		return array(
			'wub-shop-ecommerce' => _x( 'Ecommerce', 'pattern category', 'wub-shop' ),
			'wub-shop-pages'     => _x( 'Store pages', 'pattern category', 'wub-shop' ),
		);
	}

	/**
	 * Register the categories.
	 */
	public function register_categories(): void {
		foreach ( self::categories() as $slug => $label ) {
			register_block_pattern_category( $slug, array( 'label' => $label ) );
		}
	}
}
