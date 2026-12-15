<?php
/**
 * Promotional homepage block helpers.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Data for `wub-shop/deal-spotlight` and `wub-shop/coupon-banner`, read
 * through the WooCommerce product and coupon CRUD classes. Nothing here
 * invents urgency: a countdown only exists when the product has a real
 * scheduled sale end, and a coupon only shows while WooCommerce would
 * still accept it.
 */
final class Promotions {

	/**
	 * Promo banner layouts => number of tiles they show.
	 */
	public const LAYOUTS = array(
		'1'   => 1,
		'2'   => 2,
		'3'   => 3,
		'4'   => 4,
		'1-2' => 3,
		'2-1' => 3,
	);

	/**
	 * Tile background colour slugs offered for tiles without an image.
	 */
	public const TILE_COLORS = array( 'base-2', 'accent', 'contrast', 'sale' );

	/**
	 * Promo tiles with something to show, normalised and cut to the layout.
	 *
	 * @param mixed  $value  `items` attribute.
	 * @param string $layout Key of {@see self::LAYOUTS}.
	 * @return list<array{imageId: int, url: string, eyebrow: string, heading: string, text: string, button: string, color: string}>
	 */
	public static function tiles( mixed $value, string $layout ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$tiles = array();
		foreach ( $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$tile = array(
				'imageId' => is_numeric( $item['imageId'] ?? null ) ? max( 0, (int) $item['imageId'] ) : 0,
				'url'     => self::text( $item['url'] ?? '' ),
				'eyebrow' => self::text( $item['eyebrow'] ?? '' ),
				'heading' => self::text( $item['heading'] ?? '' ),
				'text'    => self::text( $item['text'] ?? '' ),
				'button'  => self::text( $item['button'] ?? '' ),
				'color'   => in_array( $item['color'] ?? '', self::TILE_COLORS, true ) ? (string) $item['color'] : 'base-2',
			);
			if ( 0 === $tile['imageId'] && '' === $tile['heading'] && '' === $tile['text'] ) {
				continue;
			}
			$tiles[] = $tile;
		}
		return array_slice( $tiles, 0, self::LAYOUTS[ $layout ] ?? 3 );
	}

	/**
	 * The product to spotlight: the chosen one while it is on sale, or else
	 * the on-sale product whose real sale ends soonest, falling back to the
	 * biggest saving.
	 *
	 * @param int  $product_id Chosen product, 0 for automatic.
	 * @param bool $in_stock   Skip products that are out of stock.
	 */
	public static function deal_product( int $product_id, bool $in_stock ): ?\WC_Product {
		if ( $product_id > 0 ) {
			$product = wc_get_product( $product_id );
			return $product instanceof \WC_Product && self::is_showable( $product, $in_stock ) ? $product : null;
		}

		$ids = array_map( 'intval', wc_get_product_ids_on_sale() );
		if ( array() === $ids ) {
			return null;
		}
		$products = wc_get_products(
			array(
				'include' => array_slice( $ids, 0, 100 ),
				'status'  => 'publish',
				'type'    => array( 'simple', 'variable', 'external' ),
				'limit'   => 100,
				'return'  => 'objects',
			)
		);

		$best       = null;
		$best_end   = PHP_INT_MAX;
		$best_saved = -1;
		foreach ( is_array( $products ) ? $products : array() as $product ) {
			if ( ! $product instanceof \WC_Product || ! self::is_showable( $product, $in_stock ) ) {
				continue;
			}
			$end   = self::sale_end( $product ) ?? PHP_INT_MAX;
			$saved = self::saving( $product )['percent'] ?? 0;
			if ( $end < $best_end || ( $end === $best_end && $saved > $best_saved ) ) {
				$best       = $product;
				$best_end   = $end;
				$best_saved = $saved;
			}
		}
		return $best;
	}

	/**
	 * Unix time the product's sale ends, or null when it has no scheduled end.
	 *
	 * For variable products the sale ends when the last on-sale variation's
	 * sale ends; if any on-sale variation has no end date there is none.
	 *
	 * @param \WC_Product $product Product on sale.
	 */
	public static function sale_end( \WC_Product $product ): ?int {
		if ( ! $product->is_type( 'variable' ) ) {
			$end = $product->get_date_on_sale_to();
			return $end instanceof \WC_DateTime && $end->getTimestamp() > time() ? $end->getTimestamp() : null;
		}

		$latest = null;
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child instanceof \WC_Product || ! $child->is_on_sale() ) {
				continue;
			}
			$end = $child->get_date_on_sale_to();
			if ( ! $end instanceof \WC_DateTime ) {
				return null;
			}
			$latest = max( $latest ?? 0, $end->getTimestamp() );
		}
		return null !== $latest && $latest > time() ? $latest : null;
	}

	/**
	 * Real saving: percent and whether it is the best of several variations.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{percent: int|null, range: bool}
	 */
	public static function saving( \WC_Product $product ): array {
		if ( $product instanceof \WC_Product_Variable ) {
			$prices = $product->get_variation_prices( true );
			return array(
				'percent' => Savings::max_percent( $prices['regular_price'], $prices['sale_price'] ),
				'range'   => count( array_unique( array_map( 'strval', $prices['sale_price'] ) ) ) > 1,
			);
		}
		return array(
			'percent' => Savings::percent( $product->get_regular_price(), $product->get_sale_price() ),
			'range'   => false,
		);
	}

	/**
	 * Days, hours, minutes and seconds left until a time.
	 *
	 * @param int $end Unix time.
	 * @param int $now Unix time.
	 * @return array{d: int, h: int, m: int, s: int}
	 */
	public static function time_left( int $end, int $now ): array {
		$left = max( 0, $end - $now );
		return array(
			'd' => intdiv( $left, 86400 ),
			'h' => intdiv( $left % 86400, 3600 ),
			'm' => intdiv( $left % 3600, 60 ),
			's' => $left % 60,
		);
	}

	/**
	 * A published coupon anyone can still use, or null.
	 *
	 * Hidden when it is missing, a draft, expired, used up, or limited to
	 * named customers' email addresses.
	 *
	 * @param string $code Coupon code.
	 */
	public static function public_coupon( string $code ): ?\WC_Coupon {
		$code = wc_format_coupon_code( $code );
		if ( '' === $code ) {
			return null;
		}
		$coupon = new \WC_Coupon( $code );
		if ( $coupon->get_id() <= 0 || 'publish' !== get_post_status( $coupon->get_id() ) ) {
			return null;
		}
		$expires = $coupon->get_date_expires();
		if ( $expires instanceof \WC_DateTime && $expires->getTimestamp() <= time() ) {
			return null;
		}
		if ( $coupon->get_usage_limit() > 0 && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) {
			return null;
		}
		if ( array() !== $coupon->get_email_restrictions() ) {
			return null;
		}
		return $coupon;
	}

	/**
	 * What the coupon gives, from its own settings, e.g. "15% off".
	 *
	 * @param \WC_Coupon $coupon Coupon.
	 */
	public static function coupon_offer( \WC_Coupon $coupon ): string {
		$amount = (float) $coupon->get_amount();
		$parts  = array();
		if ( $amount > 0 ) {
			$parts[] = match ( $coupon->get_discount_type() ) {
				/* translators: %s: percentage number, e.g. 15. */
				'percent'       => sprintf( __( '%s%% off', 'wub-shop' ), wc_format_localized_decimal( wc_format_decimal( $amount, '', true ) ) ),
				/* translators: %s: formatted amount. */
				'fixed_product' => sprintf( __( '%s off selected items', 'wub-shop' ), wp_strip_all_tags( wc_price( $amount ) ) ),
				/* translators: %s: formatted amount. */
				default         => sprintf( __( '%s off your order', 'wub-shop' ), wp_strip_all_tags( wc_price( $amount ) ) ),
			};
		}
		if ( $coupon->get_free_shipping() ) {
			$parts[] = __( 'Free shipping', 'wub-shop' );
		}
		return implode( ' + ', $parts );
	}

	/**
	 * Coupon conditions: minimum spend and end date.
	 *
	 * @param \WC_Coupon $coupon Coupon.
	 * @return list<string>
	 */
	public static function coupon_terms( \WC_Coupon $coupon ): array {
		$terms = array();
		if ( (float) $coupon->get_minimum_amount() > 0 ) {
			/* translators: %s: formatted minimum order amount. */
			$terms[] = sprintf( __( 'On orders over %s', 'wub-shop' ), wp_strip_all_tags( wc_price( (float) $coupon->get_minimum_amount() ) ) );
		}
		$expires = $coupon->get_date_expires();
		if ( $expires instanceof \WC_DateTime ) {
			/* translators: %s: date the coupon expires. */
			$terms[] = sprintf( __( 'Ends %s', 'wub-shop' ), wc_format_datetime( $expires ) );
		}
		return $terms;
	}

	/**
	 * Whether a product can be spotlighted.
	 *
	 * @param \WC_Product $product  Product.
	 * @param bool        $in_stock Require stock.
	 */
	private static function is_showable( \WC_Product $product, bool $in_stock ): bool {
		return 'publish' === $product->get_status()
			&& $product->is_visible()
			&& $product->is_on_sale()
			&& ( ! $in_stock || $product->is_in_stock() );
	}

	/**
	 * Trimmed string attribute.
	 *
	 * @param mixed $value Value.
	 */
	private static function text( mixed $value ): string {
		return is_string( $value ) ? trim( wp_strip_all_tags( $value ) ) : '';
	}
}
