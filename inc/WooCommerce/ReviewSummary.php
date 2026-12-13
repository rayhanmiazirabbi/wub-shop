<?php
/**
 * Review rating summary maths.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Builds the store-wide rating summary from per-star counts.
 *
 * Pure PHP so it can be unit tested. The counts must cover every approved
 * review, not only the ones a block shows, so the average is never inflated
 * by a "4 stars and up" filter.
 */
final class ReviewSummary {

	/**
	 * Summary from per-star counts.
	 *
	 * @param array<int|string, mixed> $counts Approved review counts keyed 1–5; other keys ignored.
	 * @return array{count: int, average: float, distribution: array<int, int>}
	 */
	public static function from_distribution( array $counts ): array {
		$distribution = array();
		$total        = 0;
		$sum          = 0;
		for ( $stars = 5; $stars >= 1; $stars-- ) {
			$value                  = $counts[ $stars ] ?? 0;
			$count                  = is_numeric( $value ) ? max( 0, (int) $value ) : 0;
			$distribution[ $stars ] = $count;
			$total                 += $count;
			$sum                   += $stars * $count;
		}

		return array(
			'count'        => $total,
			'average'      => $total > 0 ? round( $sum / $total, 1 ) : 0.0,
			'distribution' => $distribution,
		);
	}

	/**
	 * Width of the filled star bar, as a percentage.
	 *
	 * @param float|int $rating Rating 0–5.
	 */
	public static function fill_percent( float|int $rating ): float {
		return round( max( 0, min( 5, (float) $rating ) ) / 5 * 100, 1 );
	}
}
