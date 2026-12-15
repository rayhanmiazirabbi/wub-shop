<?php
/**
 * Review summary tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\ReviewSummary;

final class ReviewSummaryTest extends TestCase {

	public function test_average_counts_every_star_level(): void {
		$summary = ReviewSummary::from_distribution(
			array(
				5 => 1,
				4 => 1,
				2 => 1,
			)
		);
		$this->assertSame( 3, $summary['count'] );
		$this->assertSame( 3.7, $summary['average'] );
		$this->assertSame(
			array(
				5 => 1,
				4 => 1,
				3 => 0,
				2 => 1,
				1 => 0,
			),
			$summary['distribution']
		);
	}

	public function test_no_reviews_means_zero_not_a_default_rating(): void {
		$summary = ReviewSummary::from_distribution( array() );
		$this->assertSame( 0, $summary['count'] );
		$this->assertSame( 0.0, $summary['average'] );
	}

	public function test_bad_values_are_ignored(): void {
		$summary = ReviewSummary::from_distribution(
			array(
				5 => '2',
				6 => 100,
				0 => 100,
				3 => -4,
				1 => 'x',
			)
		);
		$this->assertSame( 2, $summary['count'] );
		$this->assertSame( 5.0, $summary['average'] );
	}

	public function test_fill_percent_is_clamped(): void {
		$this->assertSame( 94.0, ReviewSummary::fill_percent( 4.7 ) );
		$this->assertSame( 100.0, ReviewSummary::fill_percent( 9 ) );
		$this->assertSame( 0.0, ReviewSummary::fill_percent( -1 ) );
	}
}
