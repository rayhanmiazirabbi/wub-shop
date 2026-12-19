<?php
/**
 * Homepage commerce blocks.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Assets\Manifest;
use WubShop\Core\Theme;
use WubShop\Layout\Scroller;

/**
 * Registers the server-rendered commerce blocks and the Product Collection
 * extras. Everything reads real store data through WooCommerce APIs:
 *
 * - `wub-shop/category-cards`: chosen `product_cat` terms with image and the
 *   product count WooCommerce keeps for each category.
 * - `wub-shop/product-tabs`: one tab per term. The first panel is rendered
 *   from an internal Store API request; the others load from the same Store
 *   API URL when their tab is opened.
 * - `wub-shop/review-highlights`: approved product reviews plus a summary
 *   computed from every approved review.
 * - `wub-shop/product-showcase` (and `-banner`): chosen products, categories
 *   or tags from the Store API as a grid or slider, optionally beside a
 *   portrait banner slider.
 * - `wub-shop/promo-banners`, `deal-spotlight`, `coupon-banner`: promotions
 *   built from real sale dates, prices and coupon settings.
 * - Product Collection: a `carousel` block style, and sale badges that show
 *   the real saving ("Save 20%") whenever the product is on sale.
 */
final class CommerceBlocks {

	/**
	 * Editor script handle (shared by the homepage blocks).
	 */
	public const EDITOR_SCRIPT = 'wub-shop-commerce-editor';

	/**
	 * Product tabs module ID.
	 */
	public const TABS_MODULE = '@wub-shop/product-tabs';

	/**
	 * Deal countdown and coupon copy module ID.
	 */
	public const PROMO_MODULE = '@wub-shop/promo';

	/**
	 * Shared product-card cart module ID.
	 */
	private const CARD_CART_MODULE = '@wub-shop/card-cart';

	/**
	 * Review photo IDs, stored by the commerce engine's review photos module.
	 */
	public const PHOTOS_META = '_wub_review_photos';

	/**
	 * Transient caching the review summary.
	 */
	public const SUMMARY_CACHE = 'wub_shop_review_summary';

	/**
	 * LiteSpeed Cache's WooCommerce integration, which owns the Store API no-cache filter.
	 */
	private const LITESPEED_WOO = 'LiteSpeed\Thirdparty\WooCommerce';

	/**
	 * Tab sort options: attribute value => Store API `orderby`, `order`.
	 */
	public const ORDERS = array(
		'date'       => array( 'date', 'desc' ),
		'popularity' => array( 'popularity', 'desc' ),
		'rating'     => array( 'rating', 'desc' ),
		'price'      => array( 'price', 'asc' ),
		'price-desc' => array( 'price', 'desc' ),
		'menu_order' => array( 'menu_order', 'asc' ),
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_filter( 'render_block_woocommerce/product-sale-badge', array( $this, 'sale_badge' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-collection', array( $this, 'carousel' ), 10, 2 );
		add_filter( 'render_block_core/group', array( self::class, 'hide_empty_section' ), 10, 2 );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'card_wishlist' ), 20, 3 );
		add_filter( 'render_block_woocommerce/product-button', array( $this, 'card_button_label' ), 10, 3 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'classic_card_button' ), 20, 2 );
		add_filter( 'woocommerce_blocks_product_grid_add_to_cart_attributes', array( $this, 'card_action_attributes' ), 20, 2 );
		add_filter( 'script_module_data_' . self::CARD_CART_MODULE, array( $this, 'card_cart_settings' ) );
		add_filter( 'render_block_woocommerce/product-rating', array( $this, 'rating_or_none' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-filter-taxonomy', array( $this, 'skip_category_filter' ), 10, 2 );
		add_action( 'wp_update_comment_count', array( self::class, 'flush_summary' ) );
		add_action( 'edit_comment', array( self::class, 'flush_summary' ) );

		Theme::instance()->assets()->add_module( self::TABS_MODULE, 'product-tabs' );
		Theme::instance()->assets()->add_module( self::PROMO_MODULE, 'promo' );
		Theme::instance()->assets()->add_module( '@wub-shop/catalogue-busy', 'catalogue-busy', static fn(): bool => Storefront::is_catalogue() );
		Theme::instance()->assets()->add_module( self::CARD_CART_MODULE, 'card-cart', '__return_true' );
		Theme::instance()->assets()->enqueue_theme_file( 'wub-shop-product-cards', 'assets/css/product-cards.css' );
	}

	/**
	 * Store API routes and translated labels for the card controls.
	 *
	 * @return array<string, mixed>
	 */
	public function card_cart_settings(): array {
		return array(
			'cart'     => rest_url( 'wc/store/v1/cart' ),
			'add'      => rest_url( 'wc/store/v1/cart/add-item' ),
			'product'  => rest_url( 'wc/store/v1/products/0' ),
			'products' => rest_url( 'wc/store/v1/products' ),
			'i18n'     => array(
				'added'       => __( 'Added to cart.', 'wub-shop' ),
				'add'         => __( 'Add to cart', 'wub-shop' ),
				'close'       => __( 'Close', 'wub-shop' ),
				'details'     => __( 'View product details', 'wub-shop' ),
				'choose'      => __( 'Choose an option', 'wub-shop' ),
				'loading'     => __( 'Loading product options…', 'wub-shop' ),
				'loadError'   => __( 'Product options could not be loaded.', 'wub-shop' ),
				'cartError'   => __( 'Could not add this item to your cart.', 'wub-shop' ),
				'chooseItems' => __( 'Choose a quantity for at least one item.', 'wub-shop' ),
			),
		);
	}

	/**
	 * Register the editor script, the blocks and the carousel style.
	 */
	public function register_blocks(): void {
		$asset = ( new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ) )->get( 'commerce-editor' );
		wp_register_script(
			self::EDITOR_SCRIPT,
			get_theme_file_uri( 'assets/build/commerce-editor.js' ),
			array_values( array_filter( $asset['dependencies'], 'is_string' ) ),
			$asset['version'],
			true
		);
		wp_set_script_translations( self::EDITOR_SCRIPT, 'wub-shop' );

		register_block_type( WUB_SHOP_DIR . '/blocks/category-cards' );
		register_block_type( WUB_SHOP_DIR . '/blocks/category-slider' );
		register_block_type( WUB_SHOP_DIR . '/blocks/product-tabs' );
		register_block_type( WUB_SHOP_DIR . '/blocks/review-highlights' );
		register_block_type( WUB_SHOP_DIR . '/blocks/video-reel' );
		register_block_type( WUB_SHOP_DIR . '/blocks/brand-logos' );
		register_block_type( WUB_SHOP_DIR . '/blocks/chat-button' );
		register_block_type( WUB_SHOP_DIR . '/blocks/product-showcase' );
		register_block_type( WUB_SHOP_DIR . '/blocks/product-showcase-banner' );
		register_block_type( WUB_SHOP_DIR . '/blocks/promo-banners' );
		register_block_type( WUB_SHOP_DIR . '/blocks/deal-spotlight' );
		register_block_type( WUB_SHOP_DIR . '/blocks/coupon-banner' );

		register_block_style(
			'woocommerce/product-collection',
			array(
				'name'  => 'carousel',
				'label' => __( 'Carousel', 'wub-shop' ),
			)
		);
	}

	/**
	 * Drop a Group with the `wub-hide-if-empty` class when a theme block
	 * inside it rendered nothing (e.g. review highlights with no reviews), so
	 * its section heading is not left on its own.
	 *
	 * @param string               $content Rendered group.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public static function hide_empty_section( string $content, array $block ): string {
		$class = $block['attrs']['className'] ?? '';
		if ( ! is_string( $class ) || ! in_array( 'wub-hide-if-empty', explode( ' ', $class ), true ) ) {
			return $content;
		}
		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			$name = is_array( $inner ) ? ( $inner['blockName'] ?? '' ) : '';
			if ( is_string( $name ) && str_starts_with( $name, 'wub-shop/' ) && ! str_contains( $content, 'wp-block-' . str_replace( '/', '-', $name ) ) ) {
				return '';
			}
		}
		return $content;
	}

	/**
	 * Integer clamped to a range; the fallback when not numeric.
	 *
	 * @param mixed $value    Attribute value.
	 * @param int   $min      Minimum.
	 * @param int   $max      Maximum.
	 * @param int   $fallback Value used for non-numeric input.
	 */
	public static function clamp( mixed $value, int $min, int $max, int $fallback ): int {
		$value = is_numeric( $value ) ? (int) $value : $fallback;
		return max( $min, min( $max, $value ) );
	}

	/**
	 * Positive, unique term IDs in the order given.
	 *
	 * @param mixed $value Attribute value.
	 * @return list<int>
	 */
	public static function ids( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$ids = array();
		foreach ( $value as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 && ! in_array( (int) $id, $ids, true ) ) {
				$ids[] = (int) $id;
			}
		}
		return $ids;
	}

	/**
	 * Whether a taxonomy name can drive product tabs: categories, tags, or a
	 * global product attribute (`pa_*`).
	 *
	 * @param mixed $taxonomy Attribute value.
	 */
	public static function is_tab_taxonomy( mixed $taxonomy ): bool {
		return is_string( $taxonomy ) && ( in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) || 1 === preg_match( '/^pa_[a-z0-9_-]+$/', $taxonomy ) );
	}

	/**
	 * Store API `/wc/store/v1/products` query for one tab.
	 *
	 * @param string $taxonomy      `product_cat`, `product_tag` or `pa_*`.
	 * @param int    $term_id       Term ID.
	 * @param int    $limit         Products per tab.
	 * @param string $order         Key of {@see self::ORDERS}.
	 * @param bool   $in_stock_only Leave out products that are out of stock.
	 * @return array<string, mixed>
	 */
	public static function tab_query( string $taxonomy, int $term_id, int $limit, string $order, bool $in_stock_only ): array {
		[ $orderby, $direction ] = self::ORDERS[ $order ] ?? self::ORDERS['date'];

		$query = array(
			'per_page' => $limit,
			'orderby'  => $orderby,
			'order'    => $direction,
		);
		if ( 'product_cat' === $taxonomy ) {
			$query['category'] = (string) $term_id;
		} elseif ( 'product_tag' === $taxonomy ) {
			$query['tag'] = (string) $term_id;
		} else {
			$query['attributes'] = array(
				array(
					'attribute' => $taxonomy,
					'term_id'   => $term_id,
				),
			);
		}
		if ( $in_stock_only ) {
			$query['stock_status'] = array( 'instock', 'onbackorder' );
		}
		return $query;
	}

	/**
	 * Products from the Store API, run in-process (no HTTP request).
	 *
	 * @param array<string, mixed> $query Store API query parameters.
	 * @return list<array<string, mixed>>
	 */
	public static function store_products( array $query ): array {
		$request = new \WP_REST_Request( 'GET', '/wc/store/v1/products' );
		$request->set_query_params( $query );

		// LiteSpeed Cache hard-marks the whole page uncacheable whenever any
		// /wc/store/ route is dispatched, including this in-process read of
		// public catalogue data. That kept every page with product tabs or a
		// product showcase (the homepage) out of the page cache. Detach its
		// filter for this request only; browser Store API calls (cart,
		// add-to-cart) still hit it and stay uncached.
		$detached = self::detach_store_api_nocache();
		try {
			$response = rest_do_request( $request );
		} finally {
			foreach ( $detached as $callback ) {
				add_filter( 'rest_pre_dispatch', $callback['function'], $callback['priority'], $callback['accepted_args'] );
			}
		}

		if ( $response->is_error() ) {
			return array();
		}
		// The schema returns nested stdClass objects; normalise to arrays.
		$data = json_decode( (string) wp_json_encode( $response->get_data() ), true );
		return is_array( $data ) ? array_values( array_filter( $data, 'is_array' ) ) : array();
	}

	/**
	 * Remove LiteSpeed Cache's Store API no-cache filter and return what was removed.
	 *
	 * Matches only `LiteSpeed\Thirdparty\WooCommerce::nocache_store_api`, so
	 * nothing happens when LiteSpeed Cache is not active.
	 *
	 * @return list<array{function: callable, priority: int, accepted_args: int}>
	 */
	private static function detach_store_api_nocache(): array {
		global $wp_filter;
		$hook = $wp_filter['rest_pre_dispatch'] ?? null;
		if ( ! $hook instanceof \WP_Hook ) {
			return array();
		}

		$removed = array();
		foreach ( $hook->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				if (
					is_array( $function )
					&& 'nocache_store_api' === $function[1]
					&& is_a( $function[0], self::LITESPEED_WOO )
				) {
					$removed[] = array(
						'function'      => $function,
						'priority'      => (int) $priority,
						'accepted_args' => (int) $callback['accepted_args'],
					);
				}
			}
		}
		foreach ( $removed as $callback ) {
			remove_filter( 'rest_pre_dispatch', $callback['function'], $callback['priority'] );
		}
		return $removed;
	}

	/**
	 * Fallback link for a Store API product.
	 *
	 * Store API's own `add_to_cart.url` is built from the request URL, which
	 * is the API endpoint, so it is not used. Simple products that can be
	 * bought straight away add to the cart from their product page; anything
	 * else (options, out of stock) links to the product page.
	 * Mirrored in src/js/product-tabs.mjs.
	 *
	 * @param array<string, mixed> $product Store API product.
	 */
	public static function cart_url( array $product ): string {
		$url = (string) ( $product['permalink'] ?? '' );
		$id  = (int) ( $product['id'] ?? 0 );
		if ( '' === $url || $id <= 0 ) {
			return $url;
		}
		return 'simple' === self::store_card_action( $product ) ? add_query_arg( 'add-to-cart', $id, $url ) : $url;
	}

	/**
	 * Supported cart action for a Store API product.
	 *
	 * @param array<string, mixed> $product Store API product.
	 */
	private static function store_card_action( array $product ): string {
		if ( true !== ( $product['is_in_stock'] ?? false ) ) {
			return '';
		}
		return match ( $product['type'] ?? '' ) {
			'simple'   => true === ( $product['is_purchasable'] ?? false ) && true !== ( $product['has_options'] ?? false ) ? 'simple' : '',
			'variable' => true === ( $product['is_purchasable'] ?? false ) && ! empty( $product['variations'] ) ? 'variable' : '',
			'grouped'  => ! empty( $product['grouped_products'] ) ? 'grouped' : '',
			default    => '',
		};
	}

	/**
	 * Visible label for a sale badge.
	 *
	 * @param int|null $percent Real saving, or null when unknown.
	 * @param bool     $range   Whether the saving is the best of several variations.
	 */
	public static function badge_label( ?int $percent, bool $range = false ): string {
		if ( null === $percent ) {
			return __( 'Sale', 'wub-shop' );
		}
		return $range
			/* translators: %d: largest percent saved across variations. */
			? sprintf( __( 'Up to -%d%%', 'wub-shop' ), $percent )
			/* translators: %d: percent saved. */
			: sprintf( __( '-%d%%', 'wub-shop' ), $percent );
	}

	/**
	 * Product card from a Store API product. With an empty product it
	 * returns the blank card the tabs module clones, so the markup lives in
	 * one place.
	 *
	 * @param array<string, mixed> $product Store API product, or array() for the template.
	 */
	public static function card( array $product ): string {
		$blank   = array() === $product;
		$image   = is_array( $product['images'][0] ?? null ) ? $product['images'][0] : array();
		$cart    = is_array( $product['add_to_cart'] ?? null ) ? $product['add_to_cart'] : array();
		$url     = (string) ( $product['permalink'] ?? '' );
		$percent = Savings::from_store_api( $product );
		$on_sale = true === ( $product['on_sale'] ?? false );
		$action  = self::store_card_action( $product );

		$src = (string) ( $image['thumbnail'] ?? $image['src'] ?? '' );
		if ( '' === $src && ! $blank ) {
			$src = wc_placeholder_img_src( 'woocommerce_thumbnail' );
		}

		$img = sprintf(
			'<img class="wub-product-card__image" src="%1$s"%2$s alt="%3$s" width="300" height="300" loading="lazy" decoding="async">',
			esc_url( $src ),
			empty( $image['thumbnail_srcset'] ) ? '' : sprintf( ' srcset="%s" sizes="(min-width: 782px) 18rem, 45vw"', esc_attr( (string) $image['thumbnail_srcset'] ) ),
			esc_attr( (string) ( $image['alt'] ?? '' ) )
		);

		$save_html = '';
		if ( $on_sale && null !== $percent && empty( $product['prices']['price_range'] ) ) {
			$minor_unit = (int) ( $product['prices']['currency_minor_unit'] ?? 2 );
			$divisor    = 10 ** $minor_unit;
			$diff       = ( (float) ( $product['prices']['regular_price'] ?? 0 ) - (float) ( $product['prices']['sale_price'] ?? 0 ) ) / $divisor;
			$text       = $diff > 0 ? Savings::formatted( $diff, $percent, (string) \WubShop\Core\Options::get( 'shop.sale_format' ) ) : '';
			if ( '' !== $text ) {
				$save_html = sprintf( '<span class="wub-price-save">%s</span>', esc_html( $text ) );
			}
		}

		return sprintf(
			'<li class="wub-product-card"><a class="wub-product-card__media" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a><span class="wub-product-card__badge"%3$s>%4$s</span><h3 class="wub-product-card__title"><a href="%1$s">%5$s</a></h3><div class="wub-product-card__price">%6$s%10$s</div><a class="wp-element-button wub-product-card__button" href="%7$s" rel="nofollow" aria-label="%8$s" title="%9$s"%11$s><span class="screen-reader-text">%9$s</span></a></li>',
			esc_url( $url ),
			$img,
			$on_sale ? '' : ' hidden',
			esc_html( $on_sale ? self::badge_label( $percent ) : '' ),
			esc_html( wp_specialchars_decode( (string) ( $product['name'] ?? '' ), ENT_QUOTES ) ),
			wp_kses_post( (string) ( $product['price_html'] ?? '' ) ),
			esc_url( self::cart_url( $product ) ),
			esc_attr( wp_specialchars_decode( (string) ( $cart['description'] ?? '' ), ENT_QUOTES ) ),
			esc_attr( (string) ( $cart['text'] ?? '' ) ),
			$save_html,
			'' === $action ? '' : sprintf(
				' data-wub-card-cart="%1$s" data-product_id="%2$d"%3$s',
				esc_attr( $action ),
				(int) ( $product['id'] ?? 0 ),
				'simple' === $action ? '' : ' aria-haspopup="dialog"'
			)
		);
	}

	/**
	 * Store-wide rating summary from every approved product review.
	 *
	 * @return array{count: int, average: float, distribution: array<int, int>}
	 */
	public static function review_summary(): array {
		$cached = get_transient( self::SUMMARY_CACHE );
		if ( is_array( $cached ) && isset( $cached['count'], $cached['average'], $cached['distribution'] ) ) {
			return $cached;
		}

		$counts = array();
		for ( $stars = 1; $stars <= 5; $stars++ ) {
			$counts[ $stars ] = (int) get_comments(
				array(
					'count'       => true,
					'post_type'   => 'product',
					'post_status' => 'publish',
					'status'      => 'approve',
					'type'        => 'review',
					'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Five counts, cached.
						array(
							'key'   => 'rating',
							'value' => $stars,
							'type'  => 'NUMERIC',
						),
					),
				)
			);
		}

		$summary = ReviewSummary::from_distribution( $counts );
		set_transient( self::SUMMARY_CACHE, $summary, DAY_IN_SECONDS );
		return $summary;
	}

	/**
	 * Drop the cached summary when reviews are added, moderated or edited.
	 */
	public static function flush_summary(): void {
		delete_transient( self::SUMMARY_CACHE );
	}

	/**
	 * Approved reviews for the highlights block, newest first.
	 *
	 * @param int  $limit         Number of reviews.
	 * @param int  $min_rating    Lowest star rating shown.
	 * @param bool $verified_only Only reviews from verified owners.
	 * @param bool $photos_only   Only reviews with customer photos.
	 * @return list<\WP_Comment>
	 */
	public static function reviews( int $limit, int $min_rating, bool $verified_only, bool $photos_only ): array {
		$meta = array(
			array(
				'key'     => 'rating',
				'value'   => $min_rating,
				'compare' => '>=',
				'type'    => 'NUMERIC',
			),
		);
		if ( $verified_only ) {
			$meta[] = array(
				'key'   => 'verified',
				'value' => '1',
			);
		}
		if ( $photos_only ) {
			$meta[] = array(
				'key'     => self::PHOTOS_META,
				'compare' => 'EXISTS',
			);
		}

		$comments = get_comments(
			array(
				'number'      => $limit,
				'post_type'   => 'product',
				'post_status' => 'publish',
				'status'      => 'approve',
				'type'        => 'review',
				'orderby'     => 'comment_date_gmt',
				'order'       => 'DESC',
				'meta_query'  => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small, limited query.
			)
		);
		return array_values( $comments );
	}

	/**
	 * Star rating markup; the accessible name carries the number.
	 *
	 * @param float  $rating Rating 0–5.
	 * @param string $label  Accessible name, e.g. "Rated 4 out of 5".
	 */
	public static function stars( float $rating, string $label ): string {
		$star = wub_shop_icon( 'star', array( 'size' => 16 ) );
		$row  = str_repeat( $star, 5 );
		return sprintf(
			'<span class="wub-stars" role="img" aria-label="%1$s"><span class="wub-stars__empty" aria-hidden="true">%2$s</span><span class="wub-stars__fill" aria-hidden="true" style="inline-size:%3$s%%">%2$s</span></span>',
			esc_attr( $label ),
			$row,
			esc_attr( (string) ReviewSummary::fill_percent( $rating ) )
		);
	}

	/**
	 * Show the real saving on Product Collection sale badges.
	 *
	 * @param string               $content  Badge markup ('' when not on sale).
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function sale_badge( string $content, array $block, \WP_Block $instance ): string {
		unset( $block );
		if ( '' === trim( $content ) ) {
			return $content;
		}
		$product = wc_get_product( $instance->context['postId'] ?? 0 );
		if ( ! $product || ! $product->is_on_sale() ) {
			return $content;
		}

		$range = false;
		if ( $product->is_type( 'variable' ) && $product instanceof \WC_Product_Variable ) {
			$prices  = $product->get_variation_prices( true );
			$percent = Savings::max_percent( $prices['regular_price'], $prices['sale_price'] );
			$range   = count( array_unique( array_map( 'strval', $prices['sale_price'] ) ) ) > 1;
		} else {
			$percent = Savings::percent( $product->get_regular_price(), $product->get_sale_price() );
		}
		if ( null === $percent ) {
			return $content;
		}

		$label   = self::badge_label( $percent, $range );
		$content = (string) preg_replace(
			'#(<span class="wc-block-components-product-sale-badge__text"[^>]*>).*?(</span>)#s',
			'${1}' . esc_html( $label ) . '${2}',
			$content,
			1
		);
		return (string) preg_replace(
			'#(wc-block-components-product-sale-badge__text.*?<span class="screen-reader-text">).*?(</span>)#s',
			/* translators: %s: savings label, e.g. "Save 20%". */
			'${1}' . esc_html( sprintf( __( 'Product on sale: %s', 'wub-shop' ), $label ) ) . '${2}',
			$content,
			1
		);
	}

	/**
	 * Wishlist heart on every product card image (shop, category and carousel cards).
	 *
	 * @param string               $content  Image block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function card_wishlist( string $content, array $block, \WP_Block $instance ): string {
		$is_loop = 'wub-catalogue-image' === ( $block['attrs']['className'] ?? '' ) || ! empty( $block['attrs']['isDescendentOfQueryLoop'] );
		$id      = (int) ( $instance->context['postId'] ?? 0 );
		$end     = strrpos( $content, '</div>' );
		if ( ! $is_loop || $id < 1 || false === $end || ! \WP_Block_Type_Registry::get_instance()->is_registered( 'wub-engine/wishlist-button' ) ) {
			return $content;
		}
		$heart = ( new \WP_Block(
			array(
				'blockName'    => 'wub-engine/wishlist-button',
				'attrs'        => array(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			),
			array( 'postId' => $id )
		) )->render();
		if ( '' === trim( $heart ) ) {
			return $content;
		}
		return substr_replace( $content, '<span class="wub-card-heart">' . $heart . '</span>', $end, 0 );
	}

	/**
	 * Enhance Product Collection buttons, using the original WooCommerce action as a fallback.
	 *
	 * @param string               $content  Button block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function card_button_label( string $content, array $block, \WP_Block $instance ): string {
		unset( $block );
		if ( ! empty( $instance->context['woocommerce/isDescendantOfAddToCartWithOptions'] ) ) {
			return $content;
		}
		$product = wc_get_product( $instance->context['postId'] ?? 0 );
		if ( ! $product ) {
			return $content;
		}
		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag( array( 'class_name' => 'wc-block-components-product-button' ) ) ) {
			return $content;
		}
		$context = json_decode( (string) $tags->get_attribute( 'data-wp-context' ), true );
		if ( ! $tags->next_tag( array( 'class_name' => 'wc-block-components-product-button__button' ) ) ) {
			return $content;
		}
		if ( is_numeric( $context['quantityToAdd'] ?? null ) ) {
			$tags->set_attribute( 'data-quantity', (string) $context['quantityToAdd'] );
		}
		return $this->set_card_action( $tags, $product );
	}

	/**
	 * Enhance classic WooCommerce loop links (the block filter handles wrapped buttons).
	 *
	 * @param string      $content Loop button markup.
	 * @param \WC_Product $product Product for the current card.
	 */
	public function classic_card_button( string $content, \WC_Product $product ): string {
		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag() || 'A' !== $tags->get_tag() || ! $tags->has_class( 'product_type_' . $product->get_type() ) ) {
			return $content;
		}
		return $this->set_card_action( $tags, $product );
	}

	/**
	 * Add purchase action attributes to native and legacy grid buttons.
	 *
	 * @param array<string, mixed> $attributes Existing WooCommerce attributes.
	 * @param \WC_Product          $product    Product for the current card.
	 * @return array<string, mixed>
	 */
	public function card_action_attributes( array $attributes, \WC_Product $product ): array {
		$action = '';
		if ( $product->is_in_stock() ) {
			if ( $product->is_type( 'simple' ) && $product->is_purchasable() && ! $product->has_options() ) {
				$action = 'simple';
			} elseif ( $product->is_type( 'variable' ) && $product->is_purchasable() ) {
				$action = 'variable';
			} elseif ( $product->is_type( 'grouped' ) && $product->get_children() ) {
				$action = 'grouped';
			}
		}
		if ( '' !== $action ) {
			$attributes['data-wub-card-cart'] = $action;
			$attributes['data-product_id']    = (string) $product->get_id();
			if ( 'simple' !== $action ) {
				$attributes['aria-haspopup'] = 'dialog';
			}
		}
		return $attributes;
	}

	/**
	 * Tag a card's purchase action while keeping its underlying WooCommerce link or button.
	 *
	 * @param \WP_HTML_Tag_Processor $tags    Processor positioned on the control.
	 * @param \WC_Product            $product Product for the current card.
	 */
	private function set_card_action( \WP_HTML_Tag_Processor $tags, \WC_Product $product ): string {
		$attributes = $this->card_action_attributes( array( 'title' => wp_strip_all_tags( $product->add_to_cart_text() ) ), $product );
		foreach ( $attributes as $name => $value ) {
			if ( is_string( $value ) ) {
				$tags->set_attribute( $name, $value );
			}
		}
		return $tags->get_updated_html();
	}

	/**
	 * Never render an empty star row. On the product page with no reviews, say so.
	 *
	 * @param string               $content  Rating block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function rating_or_none( string $content, array $block, \WP_Block $instance ): string {
		$single  = ! empty( $block['attrs']['isDescendentOfSingleProductTemplate'] );
		$id      = (int) ( $instance->context['postId'] ?? ( $single ? get_queried_object_id() : 0 ) );
		$product = wc_get_product( $id );
		if ( ! $product || $product->get_review_count() > 0 ) {
			return $content;
		}
		if ( ! $single ) {
			return '';
		}
		return '<p class="wub-no-reviews">' . esc_html__( 'No reviews yet', 'wub-shop' ) . '</p>';
	}

	/**
	 * Drop the category filter on a category archive: the page already is the category.
	 *
	 * @param string               $content Filter block markup.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function skip_category_filter( string $content, array $block ): string {
		if ( 'product_cat' === ( $block['attrs']['taxonomy'] ?? '' ) && function_exists( 'is_product_category' ) && is_product_category() ) {
			return '';
		}
		return $content;
	}

	/**
	 * Turn a Product Collection with the `carousel` style into a scroll row.
	 *
	 * @param string               $content Block markup.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function carousel( string $content, array $block ): string {
		$class = $block['attrs']['className'] ?? '';
		if ( ! is_string( $class ) || ! str_contains( $class, 'is-style-carousel' ) || '' === trim( $content ) ) {
			return $content;
		}

		$columns = self::clamp( $block['attrs']['displayLayout']['columns'] ?? 4, 1, 6, 4 );
		$tags    = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag() ) {
			return $content;
		}
		$tags->add_class( 'wub-scroller' );
		$style = (string) $tags->get_attribute( 'style' );
		$tags->set_attribute( 'style', '--wub-columns:' . $columns . ';' . $style );

		if ( ! $tags->next_tag( array( 'class_name' => 'wc-block-product-template' ) ) ) {
			return $content;
		}
		$tags->add_class( 'wub-scroller__track' );
		$tags->set_attribute( 'tabindex', '0' );
		$tags->set_attribute( 'aria-label', __( 'Products', 'wub-shop' ) );

		$html = $tags->get_updated_html();
		$end  = strrpos( $html, '</div>' );
		if ( false === $end ) {
			return $html;
		}
		return substr_replace( $html, Scroller::controls( __( 'products', 'wub-shop' ) ), $end, 0 );
	}
}
