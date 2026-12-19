<?php
/**
 * Single product short description with an inline "See more" toggle.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Theme;

/**
 * The summary excerpt block cuts the short description to a fixed word count and
 * ends it with an ellipsis, so shoppers could never read the rest. On the single
 * product page this prints the whole short description instead, clamped to a few
 * lines. The `@wub-shop/product-excerpt` module shows a "See more" button only
 * when the text really is clamped. Without JavaScript the full text just shows.
 */
final class ProductExcerpt {

	/**
	 * Namespace WooCommerce stamps on the summary excerpt block.
	 */
	private const NAMESPACE = 'woocommerce/product-query/product-summary';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'render_block_core/post-excerpt', array( $this, 'full_excerpt' ), 10, 3 );
		Theme::instance()->assets()->add_module( '@wub-shop/product-excerpt', 'product-excerpt', static fn(): bool => is_product() );
	}

	/**
	 * Swap the trimmed excerpt for the full, collapsible short description.
	 *
	 * @param string               $content Block markup.
	 * @param array<string, mixed> $block   Parsed block.
	 * @param \WP_Block|null       $instance Block instance.
	 */
	public function full_excerpt( string $content, array $block, $instance = null ): string {
		if ( self::NAMESPACE !== ( $block['attrs']['__woocommerceNamespace'] ?? '' ) || ! is_product() ) {
			return $content;
		}
		$post_id = $instance instanceof \WP_Block ? (int) ( $instance->context['postId'] ?? 0 ) : 0;
		$product = wc_get_product( $post_id > 0 ? $post_id : get_queried_object_id() );
		if ( ! $product instanceof \WC_Product || '' === trim( wp_strip_all_tags( $product->get_short_description() ) ) ) {
			return $content;
		}

		$this->enqueue_style();

		return sprintf(
			'<div class="wp-block-post-excerpt wub-excerpt" data-wub-excerpt><div class="wub-excerpt__text" id="wub-excerpt-text">%1$s</div><button type="button" class="wub-excerpt__toggle" hidden aria-expanded="false" aria-controls="wub-excerpt-text" data-more="%2$s" data-less="%3$s">%2$s</button></div>',
			apply_filters( 'woocommerce_short_description', $product->get_short_description() ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own short description filter chain.
			esc_attr__( 'See more', 'wub-shop' ),
			esc_attr__( 'See less', 'wub-shop' )
		);
	}

	/**
	 * Excerpt styles.
	 */
	private function enqueue_style(): void {
		$file = 'assets/css/product-excerpt.css';
		wp_enqueue_style( 'wub-shop-product-excerpt', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
	}
}
