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
	 * Amount saved (regular minus sale), or null when there is no genuine saving.
	 *
	 * @param mixed $regular Regular price.
	 * @param mixed $sale    Sale price in the same unit.
	 */
	public static function amount( mixed $regular, mixed $sale ): ?float {
		if ( ! is_numeric( $regular ) || ! is_numeric( $sale ) || (float) $sale < 0 ) {
			return null;
		}
		$diff = (float) $regular - (float) $sale;
		return $diff > 0 ? $diff : null;
	}

	/**
	 * Plain-text label such as "Save 210৳" or "Save 210৳ (12%)".
	 *
	 * Uses the store's price format, so whole amounts have no decimals and real
	 * decimals are kept. The amount is never rounded to a whole number.
	 *
	 * @param float    $amount  Amount saved.
	 * @param int|null $percent Whole percent saved, or null to leave it out.
	 */
	public static function label( float $amount, ?int $percent = null ): string {
		$text = trim( str_replace( "\u{00A0}", ' ', html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' ) ) );
		return null === $percent
			/* translators: %s: formatted currency amount saved. */
			? sprintf( __( 'Save %s', 'wub-shop' ), $text )
			/* translators: 1: formatted currency amount saved, 2: percentage saved. */
			: sprintf( __( 'Save %1$s (%2$d%%)', 'wub-shop' ), $text, $percent );
	}

	/**
	 * What a savings line shows for the store's sale format.
	 *
	 * @param int|null $percent Whole percent saved, or null when under 1%.
	 * @param string   $format  `both`, `percent`, `amount` or `off`.
	 * @return array{amount: bool, percent: int|null}|null Null when nothing is shown.
	 */
	public static function parts( ?int $percent, string $format ): ?array {
		return match ( $format ) {
			'off'     => null,
			'amount'  => array(
				'amount'  => true,
				'percent' => null,
			),
			'percent' => null === $percent ? null : array(
				'amount'  => false,
				'percent' => $percent,
			),
			default   => array(
				'amount'  => true,
				'percent' => $percent,
			),
		};
	}

	/**
	 * Savings line in the store's sale format, or '' when the format hides it.
	 *
	 * @param float    $amount  Amount saved.
	 * @param int|null $percent Whole percent saved.
	 * @param string   $format  `both`, `percent`, `amount` or `off`.
	 */
	public static function formatted( float $amount, ?int $percent, string $format ): string {
		$parts = self::parts( $percent, $format );
		if ( null === $parts ) {
			return '';
		}
		if ( ! $parts['amount'] ) {
			/* translators: %d: percentage saved. */
			return sprintf( __( 'Save %d%%', 'wub-shop' ), (int) $parts['percent'] );
		}
		return self::label( $amount, $parts['percent'] );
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
