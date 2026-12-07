<?php
/**
 * WooCommerce presentation hooks.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Options;

/** Registers the theme's WooCommerce templates, options, and assets. */
final class Storefront {

	/** Register the storefront only when WooCommerce is active. */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'page_template_hierarchy', array( $this, 'account_template' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'pre_render_block', array( $this, 'cart_link' ), 10, 2 );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'card_image' ), 10, 3 );
		add_filter( 'woocommerce_email_styles', array( $this, 'email_styles' ) );
	}

	/** Enable WooCommerce and its native product-gallery features. */
	public function setup(): void {
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		if ( Options::get( 'product.gallery_zoom' ) ) {
			add_theme_support( 'wc-product-gallery-zoom' );
		}
	}

	/** Load the account/legacy-checkout stylesheet only on those routes. */
	public function enqueue(): void {
		if ( is_account_page() || is_cart() || is_checkout() ) {
			$file = 'assets/css/commerce-pages.css';
			wp_enqueue_style( 'wub-shop-commerce-pages', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
		}

		if ( is_account_page() ) {
			$file = 'assets/css/account.css';
			wp_enqueue_style( 'wub-shop-account', get_theme_file_uri( $file ), array( 'wub-shop-commerce-pages' ), (string) filemtime( get_theme_file_path( $file ) ) );
		}
	}

	/**
	 * Use the account template for the designated page, including custom slugs.
	 *
	 * @param string[] $templates Candidate templates, highest priority first.
	 * @return string[]
	 */
	public function account_template( array $templates ): array {
		if ( is_account_page() && ! in_array( 'page-my-account.php', $templates, true ) ) {
			// Keep a page's explicitly assigned template or slug override first.
			array_splice( $templates, -1, 0, 'page-my-account.php' );
		}
		return $templates;
	}

	/**
	 * Expose the presentation options on their matching routes.
	 *
	 * @param string[] $classes Existing body classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) {
			$classes[] = 'wub-catalogue--' . self::catalogue_view();
		}
		if ( is_checkout() && ! is_order_received_page() ) {
			$classes[] = 'wub-checkout--' . Options::get( 'checkout.layout' );
		}
		return $classes;
	}

	/**
	 * Register the shopper's catalogue view as a public query variable.
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public function query_vars( array $vars ): array {
		$vars[] = 'wub_view';
		return $vars;
	}

	/** Return the requested view or the store's default. */
	public static function catalogue_view(): string {
		$view = get_query_var( 'wub_view' );
		if ( 'grid' === $view || 'list' === $view ) {
			return $view;
		}
		return 'list' === Options::get( 'shop.view' ) ? 'list' : 'grid';
	}

	/**
	 * Show the first alternate gallery image on pointer-capable devices.
	 *
	 * @param string               $content  Product image block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function card_image( string $content, array $block, \WP_Block $instance ): string {
		if ( 'wub-catalogue-image' !== ( $block['attrs']['className'] ?? '' ) ) {
			return $content;
		}
		$product = wc_get_product( $instance->context['postId'] ?? 0 );
		if ( ! $product ) {
			return $content;
		}
		$image_ids = array_values( array_diff( $product->get_gallery_image_ids(), array( $product->get_image_id() ) ) );
		$source    = wp_get_attachment_image_src( $image_ids[0] ?? 0, 'woocommerce_thumbnail' );
		$end       = strrpos( $content, '</div>' );
		if ( false === $source || false === $end ) {
			return $content;
		}
		$picture = sprintf(
			'<picture class="wub-catalogue-hover" aria-hidden="true"><source media="(hover: hover) and (pointer: fine)" srcset="%s"><img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" width="%d" height="%d" loading="lazy" decoding="async"></picture>',
			esc_url( $source[0] ),
			$source[1],
			$source[2]
		);
		return substr_replace( $content, $picture, $end, 0 );
	}

	/**
	 * Add email-safe type and spacing to WooCommerce's legacy email styles.
	 *
	 * @param string $css WooCommerce's email stylesheet.
	 */
	public function email_styles( string $css ): string {
		return $css . "\n#body_content_inner { font-family: Arial, Helvetica, sans-serif; line-height: 1.6; }\n#body_content_inner th, #body_content_inner td { line-height: 1.4; }";
	}

	/**
	 * Apply the cart preference only to the theme's own Mini-Cart block.
	 *
	 * @param string|null          $content Pre-rendered block, if already supplied.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function cart_link( ?string $content, array $block ): ?string {
		if ( null !== $content || 'woocommerce/mini-cart' !== $block['blockName'] || 'wub-header-cart' !== ( $block['attrs']['className'] ?? '' ) || Options::get( 'checkout.cart_drawer' ) ) {
			return $content;
		}
		return sprintf( '<a class="wub-cart-link" href="%s">%s</a>', esc_url( wc_get_cart_url() ), esc_html__( 'Cart', 'wub-shop' ) );
	}
}
