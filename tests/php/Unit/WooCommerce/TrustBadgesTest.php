<?php
/**
 * Trust row tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\TrustBadges;

final class TrustBadgesTest extends TestCase {

	public function test_empty_text_shows_nothing(): void {
		$this->assertSame( array(), TrustBadges::items( array() ) );
		$this->assertSame(
			array(),
			TrustBadges::items(
				array(
					'trust_shipping'  => '  ',
					'trust_returns'   => '',
					'trust_guarantee' => '',
				)
			)
		);
	}

	public function test_only_filled_lines_in_fixed_order(): void {
		$items = TrustBadges::items(
			array(
				'trust_guarantee' => 'Genuine products',
				'trust_shipping'  => ' Delivery in 2-3 days ',
				'unknown'         => 'Ignored',
			)
		);
		$this->assertSame(
			array(
				array(
					'icon' => 'truck',
					'text' => 'Delivery in 2-3 days',
				),
				array(
					'icon' => 'shield',
					'text' => 'Genuine products',
				),
			),
			$items
		);
	}
}
