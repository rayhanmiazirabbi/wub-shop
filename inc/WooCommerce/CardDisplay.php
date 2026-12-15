<?php
/**
 * Product card and catalogue grid options.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Options;

/**
 * - `shop.per_page`: products per catalogue page (`loop_shop_per_page`, which
 *   the inherited Product Collection on shop and taxonomy pages uses).
 * - `shop.columns` / `shop.columns_mobile`: body classes the grid CSS reads.
 *   The catalogue pattern also writes `shop.columns` into the block.
 * - `shop.new_badge_days`: "New" badge on cards for products published within
 *   that many days, from the product's real creation date. 0 turns it off.
 * - `shop.show_rating`: star rating above the card price, only for products
 *   with at least one rating.
 */
final class CardDisplay {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'loop_shop_per_page', array( $this, 'per_page' ), 20 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		if ( (int) Options::get( 'shop.new_badge_days' ) > 0 ) {
			add_filter( 'render_block_woocommerce/product-image', array( $this, 'new_badge' ), 20, 3 );
		}
		if ( Options::get( 'shop.show_rating' ) ) {
			add_filter( 'render_block_woocommerce/product-price', array( $this, 'rating' ), 5, 3 );
		}
	}

	/**
	 * Whether a product counts as new.
	 *
	 * @param int $created Creation Unix timestamp (0 when unknown).
	 * @param int $now     Current Unix timestamp.
	 * @param int $days    Threshold in days; 0 disables the badge.
	 */
	public static function is_new( int $created, int $now, int $days ): bool {
		return $days > 0 && $created > 0 && $created <= $now && ( $now - $created ) < $days * 86400;
	}

	/**
	 * Products per catalogue page.
	 */
	public function per_page(): int {
		return (int) Options::get( 'shop.per_page' );
	}

	/**
	 * Grid column classes on catalogue pages.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( Storefront::is_catalogue() ) {
			$classes[] = 'wub-shop-cols--' . (int) Options::get( 'shop.columns' );
			$classes[] = 'wub-shop-mcols--' . (int) Options::get( 'shop.columns_mobile' );
		}
		return $classes;
	}

	/**
	 * Product behind a card block, or null outside a product loop.
	 *
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block instance.
	 */
	private static function card_product( array $block, \WP_Block $instance ): ?\WC_Product {
		if ( ! empty( $block['attrs']['isDescendentOfSingleProductTemplate'] ) || empty( $instance->context['postId'] ) ) {
			return null;
		}
		$product = wc_get_product( (int) $instance->context['postId'] );
		return $product instanceof \WC_Product ? $product : null;
	}

	/**
	 * Add a "New" badge inside the card image.
	 *
	 * @param string               $content  Block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block instance.
	 */
	public function new_badge( string $content, array $block, \WP_Block $instance ): string {
		$product = self::card_product( $block, $instance );
		$created = $product?->get_date_created();
		if ( null === $product || null === $created || '' === trim( $content ) ) {
			return $content;
		}
		if ( ! self::is_new( $created->getTimestamp(), time(), (int) Options::get( 'shop.new_badge_days' ) ) ) {
			return $content;
		}
		$open = strpos( $content, '>' );
		if ( false === $open ) {
			return $content;
		}
		return substr_replace( $content, '<span class="wub-new-badge">' . esc_html__( 'New', 'wub-shop' ) . '</span>', $open + 1, 0 );
	}

	/**
	 * Put the star rating above the card price.
	 *
	 * @param string               $content  Block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block instance.
	 */
	public function rating( string $content, array $block, \WP_Block $instance ): string {
		$product = self::card_product( $block, $instance );
		if ( null === $product || '' === trim( $content ) || ! wc_review_ratings_enabled() ) {
			return $content;
		}
		$count = $product->get_rating_count();
		if ( $count < 1 ) {
			return $content;
		}
		$average = round( (float) $product->get_average_rating(), 2 );
		// Self-styled stars: WooCommerce's legacy star font is not loaded on catalogue pages.
		return sprintf(
			'<div class="wub-card-rating"><span class="wub-stars" style="--wub-rating:%1$s" role="img" aria-label="%2$s"><span aria-hidden="true">★★★★★</span></span><span class="wub-card-rating__count" aria-hidden="true">(%3$s)</span></div>',
			esc_attr( (string) $average ),
			esc_attr(
				sprintf(
					/* translators: 1: average rating out of 5, 2: number of ratings. */
					_n( 'Rated %1$s out of 5 from %2$s rating', 'Rated %1$s out of 5 from %2$s ratings', $count, 'wub-shop' ),
					number_format_i18n( $average, 1 ),
					number_format_i18n( $count )
				)
			),
			esc_html( number_format_i18n( $count ) )
		) . $content;
	}
}
