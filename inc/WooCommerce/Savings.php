<?php
/**
 * Sale savings maths.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Percent saved between a product's real regular and sale price.
 *
 * Pure PHP so it can be unit tested. Percentages round down, so a badge
 * never claims more than the shopper actually saves, and anything under
 * 1% gives no figure at all.
 */
final class Savings {

	/**
	 * Whole percent saved, or null when there is no genuine saving.
	 *
	 * @param mixed $regular Regular price (any numeric form, e.g. minor units).
	 * @param mixed $sale    Sale price in the same unit.
	 */
	public static function percent( mixed $regular, mixed $sale ): ?int {
		if ( ! is_numeric( $regular ) || ! is_numeric( $sale ) ) {
			return null;
		}
		$regular = (float) $regular;
		$sale    = (float) $sale;
		if ( $regular <= 0 || $sale < 0 || $sale >= $regular ) {
			return null;
		}
		// The epsilon stops 0.1 + 0.2 style float error from rounding 30% down to 29%.
		$percent = (int) floor( ( $regular - $sale ) / $regular * 100 + 1e-9 );
		return $percent >= 1 ? $percent : null;
	}

	/**
	 * Largest saving across variations ("up to N%").
	 *
	 * @param array<int|string, mixed> $regular Regular prices keyed by variation ID.
	 * @param array<int|string, mixed> $sale    Sale prices keyed by variation ID.
	 */
	public static function max_percent( array $regular, array $sale ): ?int {
		$best = null;
		foreach ( $sale as $id => $price ) {
			if ( ! array_key_exists( $id, $regular ) ) {
				continue;
			}
			$percent = self::percent( $regular[ $id ], $price );
			if ( null !== $percent && ( null === $best || $percent > $best ) ) {
				$best = $percent;
			}
		}
		return $best;
	}

	/**
	 * Saving for a Store API product row; null for price ranges or no saving.
	 *
	 * @param array<string, mixed> $product Store API product.
	 */
	public static function from_store_api( array $product ): ?int {
		$prices = is_array( $product['prices'] ?? null ) ? $product['prices'] : array();
		if ( true !== ( $product['on_sale'] ?? false ) || ! empty( $prices['price_range'] ) ) {
			return null;
		}
		return self::percent( $prices['regular_price'] ?? null, $prices['sale_price'] ?? null );
	}
}
