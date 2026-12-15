<?php
/**
 * WooCommerce presentation hooks.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/** Registers the theme's WooCommerce templates, options, and assets. */
final class Storefront {

	/** Keep the engine's address tweaks and styles, but show all checkout sections together. */
	public function single_page_checkout(): void {
		if ( is_checkout() && ! is_order_received_page() && ! apply_filters( 'wub_shop_multistep_checkout', false ) ) {
			wp_dequeue_script( 'wub-engine-multistep-checkout' );
		}
	}

	/** Register the storefront only when WooCommerce is active. */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'single_page_checkout' ), 100 );
		add_action( 'woocommerce_account_dashboard', array( $this, 'account_links' ) );
		add_filter( 'page_template_hierarchy', array( $this, 'account_template' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'pre_render_block', array( $this, 'cart_link' ), 10, 2 );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'card_image' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-price', array( $this, 'card_savings_line' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'gallery_sale_badge' ), 10, 1 );
		add_filter( 'script_module_data_@wub-shop/load-more', array( $this, 'load_more_strings' ) );
		add_filter( 'woocommerce_email_styles', array( $this, 'email_styles' ) );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'gallery_video' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'video_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_video' ) );

		Theme::instance()->assets()->add_module( '@wub-shop/video-facade', 'video-facade' );
		Theme::instance()->assets()->add_module( '@wub-shop/account-tabs', 'account-tabs', static fn(): bool => is_account_page() && ( is_user_logged_in() || 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) );
		Theme::instance()->assets()->add_module( '@wub-shop/product-qty', 'product-qty', static fn(): bool => is_product() );
		Theme::instance()->assets()->add_module( '@wub-shop/product-qa', 'product-qa', static fn(): bool => is_product() );
		add_filter(
			'script_module_data_@wub-shop/product-qa',
			static fn(): array => array(
				'ask'    => __( 'Ask a question', 'wub-shop' ),
				'close'  => __( 'Close', 'wub-shop' ),
				'submit' => __( 'Submit question', 'wub-shop' ),
			)
		);
		Theme::instance()->assets()->add_module( '@wub-shop/variation-guard', 'variation-guard', static fn(): bool => is_product() );
		add_filter( 'script_module_data_@wub-shop/variation-guard', array( $this, 'variation_guard_strings' ) );
		add_filter( 'script_module_data_@wub-shop/product-qty', array( $this, 'product_qty_strings' ) );

		// The module loads only on catalogue pages when the store opts in.
		Theme::instance()->assets()->add_module( '@wub-shop/load-more', 'load-more', static fn(): bool => self::is_catalogue() && 'numbered' !== Options::get( 'shop.pagination' ) );
	}

	/**
	 * Translated labels for the load-more module.
	 *
	 * @return array{scroll: bool, i18n: array<string, string>}
	 */
	public function load_more_strings(): array {
		return array(
			'scroll' => 'infinite' === Options::get( 'shop.pagination' ),
			'i18n'   => array(
				'more'    => __( 'Load more products', 'wub-shop' ),
				'loading' => __( 'Loading…', 'wub-shop' ),
				'loaded'  => __( 'More products loaded.', 'wub-shop' ),
			),
		);
	}

	/**
	 * Translated messages for the variation guard module.
	 *
	 * @return array<string, array<string, string>>
	 */
	public function variation_guard_strings(): array {
		return array(
			'i18n' => array(
				/* translators: %s: list of attribute names, e.g. "Size and Color". */
				'choose' => __( 'Please choose %s before adding to cart', 'wub-shop' ),
			),
		);
	}

	/**
	 * Translated labels for the quantity stepper module.
	 *
	 * @return array<string, array<string, string>>
	 */
	public function product_qty_strings(): array {
		return array(
			'i18n' => array(
				'group'    => __( 'Quantity', 'wub-shop' ),
				'input'    => __( 'Product quantity', 'wub-shop' ),
				'decrease' => __( 'Decrease quantity', 'wub-shop' ),
				'increase' => __( 'Increase quantity', 'wub-shop' ),
			),
		);
	}

	/** Whether the request shows the product catalogue (shop, taxonomies, product search). */
	public static function is_catalogue(): bool {
		return is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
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

	/** Dashboard shortcuts follow the enabled WooCommerce menu items. */
	public function account_links(): void {
		$icons = array(
			'orders'       => 'bag',
			'edit-address' => 'map-pin',
			'edit-account' => 'user',
		);
		echo '<div class="wub-account-links">';
		foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
			if ( isset( $icons[ $endpoint ] ) ) {
				echo '<a href="' . esc_url( wc_get_account_endpoint_url( $endpoint ) ) . '">';
				wub_shop_the_icon( $icons[ $endpoint ] );
				echo esc_html( $label );
				wub_shop_the_icon( 'arrow-right', array( 'size' => 18 ) );
				echo '</a>';
			}
		}
		echo '</div>';
	}

	/** Load storefront styles by route. */
	public function enqueue(): void {
		$rows = 'assets/css/product-rows.css';
		wp_enqueue_style( 'wub-shop-product-rows', get_theme_file_uri( $rows ), array(), (string) filemtime( get_theme_file_path( $rows ) ) );

		if ( is_product() ) {
			$file = 'assets/css/product-qa.css';
			wp_enqueue_style( 'wub-shop-product-qa', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
		}

		if ( is_account_page() || is_cart() || is_checkout() ) {
			$file = 'assets/css/commerce-pages.css';
			wp_enqueue_style( 'wub-shop-commerce-pages', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
		}

		if ( is_account_page() ) {
			if ( is_user_logged_in() ) {
				// The details form can also arrive through in-page navigation.
				wp_enqueue_script( 'wc-password-strength-meter' );
			}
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
		$glass = Options::get( 'shop.card_glass' );
		if ( 'off' !== $glass ) {
			$classes[] = 'wub-card-glass--' . $glass;
		}
		if ( self::is_catalogue() ) {
			$classes[] = 'wub-catalogue--' . self::catalogue_view();
		}
		if ( is_product() ) {
			$classes[] = 'wub-gallery--' . Options::get( 'product.gallery_layout' );
		}
		if ( is_checkout() && ! is_order_received_page() ) {
			$classes[] = 'wub-checkout--' . sanitize_html_class( (string) apply_filters( 'wub_shop_checkout_layout', Options::get( 'checkout.layout' ) ) );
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
	 * Keep the first catalogue card images off lazy loading on shop and category
	 * pages, where they are above the fold and usually the LCP element. The very
	 * first one also gets high fetch priority. Later cards stay lazy.
	 *
	 * @param string    $content  Product image block markup.
	 * @param \WP_Block $instance Block with product context.
	 */
	private function prioritise_first_cards( string $content, \WP_Block $instance ): string {
		static $seen = 0;
		$inherits    = ! empty( $instance->context['query']['inherit'] );
		if ( $seen >= 2 || ! $inherits || ! ( is_shop() || is_product_taxonomy() ) ) {
			return $content;
		}
		++$seen;

		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( $tags->next_tag( array( 'tag_name' => 'IMG' ) ) ) {
			$tags->set_attribute( 'loading', 'eager' );
			if ( 1 === $seen ) {
				$tags->set_attribute( 'fetchpriority', 'high' );
			}
		}
		return $tags->get_updated_html();
	}

	/**
	 * Show the first alternate gallery image on pointer-capable devices.
	 *
	 * @param string               $content  Product image block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function card_image( string $content, array $block, \WP_Block $instance ): string {
		$is_loop = 'wub-catalogue-image' === ( $block['attrs']['className'] ?? '' ) || ! empty( $block['attrs']['isDescendentOfQueryLoop'] );
		$content = $this->prioritise_first_cards( $content, $instance );
		if ( ! $is_loop || ! Options::get( 'shop.hover_image' ) ) {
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
	 * Append an Auroveil-style "Save X (Y%)" line under sale prices on cards and single product.
	 *
	 * @param string               $content  Price block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function card_savings_line( string $content, array $block, \WP_Block $instance ): string {
		if ( '' === trim( $content ) ) {
			return $content;
		}
		$product_id = (int) ( $instance->context['postId'] ?? ( ! empty( $block['attrs']['isDescendentOfSingleProductTemplate'] ) ? get_queried_object_id() : 0 ) );
		$product    = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_on_sale() || $product->is_type( 'variable' ) ) {
			return $content;
		}
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		$percent = Savings::percent( $regular, $sale );
		if ( null === $percent || $regular <= $sale ) {
			return $content;
		}
		$format = (string) Options::get( 'shop.sale_format' );
		$badge  = ! empty( $block['attrs']['isDescendentOfSingleProductTemplate'] ) && in_array( $format, array( 'both', 'percent' ), true )
			? sprintf( '<span class="wub-price-badge">-%d%%</span>', $percent )
			: '';
		$text   = Savings::formatted( $regular - $sale, $percent, $format );
		if ( '' !== $badge ) {
			$content = (string) preg_replace( '#(</div>\s*</div>\s*)$#', $badge . '$1', $content, 1 );
		}
		return '' === $text ? $content : $content . sprintf( '<div class="wub-price-save">%s</div>', esc_html( $text ) );
	}

	/**
	 * Replace the generic "Sale!" badge on the single-product gallery with the real percent saved.
	 *
	 * @param string $content Gallery block markup.
	 */
	public function gallery_sale_badge( string $content ): string {
		$product = wc_get_product( get_queried_object_id() );
		// Amount-only or hidden savings keep WooCommerce's own "Sale" badge.
		if ( ! $product || ! $product->is_on_sale() || ! in_array( Options::get( 'shop.sale_format' ), array( 'both', 'percent' ), true ) ) {
			return $content;
		}
		if ( $product->is_type( 'variable' ) && $product instanceof \WC_Product_Variable ) {
			$prices  = $product->get_variation_prices( true );
			$percent = Savings::max_percent( $prices['regular_price'], $prices['sale_price'] );
		} else {
			$percent = Savings::percent( $product->get_regular_price(), $product->get_sale_price() );
		}
		if ( null === $percent ) {
			return $content;
		}
		return (string) preg_replace(
			'#(<span class="onsale"[^>]*>).*?(</span>)#s',
			'${1}-' . $percent . '%${2}',
			$content,
			1
		);
	}

	/**
	 * Parsed video for a product, or null when none is set or the URL is unsupported.
	 *
	 * @param int $product_id Product ID.
	 * @return array{provider: string, id: string}|null
	 */
	public static function product_video( int $product_id ): ?array {
		$product = wc_get_product( $product_id );
		return $product ? ProductVideo::parse( (string) $product->get_meta( ProductVideo::META_KEY ) ) : null;
	}

	/**
	 * Append the video facade after the product gallery.
	 *
	 * @param string $content Gallery block markup.
	 */
	public function gallery_video( string $content ): string {
		$video = self::product_video( get_queried_object_id() );
		if ( null === $video ) {
			return $content;
		}
		self::enqueue_video();
		// Providers without a public thumbnail use the product's main image as the poster.
		$poster = '';
		if ( null === ProductVideo::poster_url( $video ) ) {
			$product = wc_get_product( get_queried_object_id() );
			$image   = $product ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_single' ) : false;
			$poster  = is_string( $image ) ? $image : '';
		}
		return $content . ProductVideo::facade( $video, __( 'Play product video', 'wub-shop' ), $poster );
	}

	/** Shared styles and player for galleries and reels. */
	public static function enqueue_video(): void {
		$file = 'assets/css/video.css';
		wp_enqueue_style( 'wub-shop-video', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
		wp_enqueue_script_module( '@wub-shop/video-facade' );
	}

	/** Product video field in the General tab of the product editor. */
	public function video_field(): void {
		woocommerce_wp_text_input(
			array(
				'id'          => ProductVideo::META_KEY,
				'label'       => __( 'Product video URL', 'wub-shop' ),
				'description' => __( 'YouTube, Vimeo, TikTok, Instagram, Facebook, Dailymotion, Loom or Streamable link, or a direct .mp4/.webm file URL. Shown under the gallery; the player loads only when clicked.', 'wub-shop' ),
				'desc_tip'    => true,
				'type'        => 'url',
			)
		);
	}

	/**
	 * Save the video URL through the product CRUD object.
	 *
	 * @param \WC_Product $product Product being saved.
	 */
	public function save_video( \WC_Product $product ): void {
		// Nonce and capability checks run in WooCommerce before this hook.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$url = isset( $_POST[ ProductVideo::META_KEY ] ) ? esc_url_raw( wp_unslash( $_POST[ ProductVideo::META_KEY ] ) ) : '';
		if ( '' !== $url && null === ProductVideo::parse( $url ) ) {
			$url = '';
		}
		$product->update_meta_data( ProductVideo::META_KEY, $url );
	}

	/**
	 * Add email-safe type and spacing to WooCommerce's legacy email styles.
	 *
	 * @param string $css WooCommerce's email stylesheet.
	 */
	public function email_styles( string $css ): string {
		$accent = self::palette_color( 'accent', '#1a56db' );
		$border = self::palette_color( 'border', '#e4e2dd' );

		$extra  = "\n#body_content_inner { font-family: Arial, Helvetica, sans-serif; line-height: 1.6; }";
		$extra .= "\n#body_content_inner th, #body_content_inner td { line-height: 1.4; }";
		$extra .= "\n#template_container, #template_body, #template_footer { max-width: 600px; }";
		$extra .= "\n#body_content table.td { border-color: {$border}; }";
		$extra .= "\n#body_content_inner a.button, #body_content_inner .button { display: inline-block; padding: 12px 24px; background-color: {$accent}; color: #ffffff; font-weight: bold; text-decoration: none; border-radius: 4px; }";
		$extra .= "\nbody.rtl #body_content_inner, [dir=rtl] #body_content_inner { text-align: right; }";
		// Clients that support it follow the reader's dark scheme; others ignore the block.
		$extra .= "\n@media (prefers-color-scheme: dark) { #body_content_inner, #body_content_inner td, #body_content_inner th { color: #e8e8e8 !important; } #body_content_inner a:not(.button) { color: #8ab4ff; } }";

		return $css . $extra;
	}

	/**
	 * Look up a theme.json palette colour by slug.
	 *
	 * @param string $slug     Palette slug.
	 * @param string $fallback Hex colour when the slug is missing.
	 */
	private static function palette_color( string $slug, string $fallback ): string {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
			if ( ( $entry['slug'] ?? '' ) === $slug && is_string( $entry['color'] ?? null ) && sanitize_hex_color( $entry['color'] ) ) {
				return $entry['color'];
			}
		}
		return $fallback;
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
