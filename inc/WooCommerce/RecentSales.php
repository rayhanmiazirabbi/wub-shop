<?php
/**
 * "Someone just bought" notices from real orders.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/**
 * Reads recent paid orders through `wc_get_orders()` and hands the
 * `@wub-shop/recent-sales` module a short list of purchases: product name,
 * link, thumbnail and the real order time, plus the billing city only when
 * the store opts in. No customer names, no order numbers, nothing invented:
 * with no qualifying orders the module renders nothing, and each purchase is
 * shown at most once per browser session.
 */
final class RecentSales {

	/**
	 * Transient holding the computed list.
	 */
	private const CACHE_KEY = 'wub_shop_recent_sales';

	/**
	 * Order statuses that count as a purchase.
	 */
	private const STATUSES = array( 'wc-processing', 'wc-completed' );

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! Options::get( 'social_proof.recent_sales' ) ) {
			return;
		}
		add_action( 'woocommerce_order_status_changed', array( self::class, 'flush' ) );
		add_action( 'wub_shop_options_updated', array( self::class, 'flush' ) );
		Theme::instance()->assets()->add_module( '@wub-shop/recent-sales', 'recent-sales', array( $this, 'is_due' ) );
		add_filter( 'script_module_data_@wub-shop/recent-sales', array( $this, 'module_data' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
	}

	/**
	 * Forget the cached list.
	 */
	public static function flush(): void {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Shown on storefront pages, never on cart, checkout or account.
	 */
	public function is_due(): bool {
		return ! is_admin() && ! is_cart() && ! is_checkout() && ! is_account_page() && array() !== $this->sales();
	}

	/**
	 * Styles, only when the module loads.
	 */
	public function enqueue_style(): void {
		if ( ! $this->is_due() ) {
			return;
		}
		$file = 'assets/css/recent-sales.css';
		wp_enqueue_style( 'wub-shop-recent-sales', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
	}

	/**
	 * Data for the module.
	 *
	 * @return array<string, mixed>
	 */
	public function module_data(): array {
		return array(
			'sales'    => $this->sales(),
			'maxAge'   => (int) Options::get( 'social_proof.days' ) * DAY_IN_SECONDS,
			'delay'    => (int) Options::get( 'social_proof.delay' ),
			'interval' => (int) Options::get( 'social_proof.interval' ),
			'i18n'     => array(
				'region' => __( 'Recent purchases', 'wub-shop' ),
				/* translators: %s: customer city. */
				'city'   => __( 'Someone in %s purchased', 'wub-shop' ),
				'anon'   => __( 'Someone purchased', 'wub-shop' ),
				'close'  => __( 'Dismiss recent purchases', 'wub-shop' ),
			),
		);
	}

	/**
	 * Recent purchases, cached for ten minutes and flushed on order changes.
	 *
	 * @return list<array{key: string, name: string, url: string, image: string, time: int, city: string}>
	 */
	public function sales(): array {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			/**
			 * List built by this class.
			 *
			 * @var list<array{key: string, name: string, url: string, image: string, time: int, city: string}> $cached
			 */
			return $cached;
		}

		$limit  = (int) Options::get( 'social_proof.limit' );
		$orders = wc_get_orders(
			array(
				'status'       => self::STATUSES,
				'type'         => 'shop_order',
				'limit'        => $limit * 3,
				'orderby'      => 'date',
				'order'        => 'DESC',
				'date_created' => '>' . ( time() - (int) Options::get( 'social_proof.days' ) * DAY_IN_SECONDS ),
			)
		);

		$sales = array();
		foreach ( is_array( $orders ) ? $orders : array() as $order ) {
			$sale = $this->from_order( $order, (bool) Options::get( 'social_proof.location' ) );
			if ( null !== $sale ) {
				$sales[] = $sale;
			}
			if ( count( $sales ) >= $limit ) {
				break;
			}
		}

		set_transient( self::CACHE_KEY, $sales, 10 * MINUTE_IN_SECONDS );
		return $sales;
	}

	/**
	 * One public purchase from an order: its first visible product.
	 *
	 * @param \WC_Order $order         Paid order.
	 * @param bool      $with_location Include the billing city.
	 * @return array{key: string, name: string, url: string, image: string, time: int, city: string}|null
	 */
	private function from_order( \WC_Order $order, bool $with_location ): ?array {
		$created = $order->get_date_created();
		if ( null === $created ) {
			return null;
		}
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			if ( $product instanceof \WC_Product && $product->is_type( 'variation' ) ) {
				$product = wc_get_product( $product->get_parent_id() );
			}
			if ( ! $product instanceof \WC_Product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
				continue;
			}
			$image = wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail' );
			return self::sale(
				wp_hash( 'wub-sale-' . $order->get_id() ),
				$product->get_name(),
				(string) $product->get_permalink(),
				is_string( $image ) ? $image : '',
				$created->getTimestamp(),
				$with_location ? $order->get_billing_city() : ''
			);
		}
		return null;
	}

	/**
	 * Normalised public record. The key is an opaque hash, never the order ID.
	 *
	 * @param string $hash  Opaque order hash.
	 * @param string $name  Product name.
	 * @param string $url   Product URL.
	 * @param string $image Thumbnail URL.
	 * @param int    $time  Order time (Unix).
	 * @param string $city  Billing city, or empty.
	 * @return array{key: string, name: string, url: string, image: string, time: int, city: string}
	 */
	public static function sale( string $hash, string $name, string $url, string $image, int $time, string $city ): array {
		return array(
			'key'   => substr( $hash, 0, 12 ),
			'name'  => wp_strip_all_tags( $name ),
			'url'   => $url,
			'image' => $image,
			'time'  => $time,
			'city'  => trim( wp_strip_all_tags( $city ) ),
		);
	}
}
