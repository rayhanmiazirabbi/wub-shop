<?php
/**
 * Asset manager condition tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Assets;

use PHPUnit\Framework\TestCase;
use WubShop\Assets\AssetManager;
use WubShop\Assets\Manifest;

final class AssetManagerTest extends TestCase {

	public function test_only_passing_conditions_are_due(): void {
		$manager = ( new AssetManager( new Manifest( '/nonexistent', '1.0.0' ), 'https://example.test/build' ) )
			->add_module( '@wub-shop/always', 'always', static fn(): bool => true )
			->add_module( '@wub-shop/never', 'never', static fn(): bool => false )
			->add_module( '@wub-shop/on-demand', 'on-demand' )
			->add_style( 'wub-shop-base', 'base', array(), static fn(): bool => true )
			->add_style( 'wub-shop-cart', 'cart', array(), static fn(): bool => false );

		$this->assertSame(
			array(
				'modules' => array( '@wub-shop/always' ),
				'styles'  => array( 'wub-shop-base' ),
			),
			$manager->due()
		);
	}

	public function test_redeclaring_replaces_condition(): void {
		$manager = ( new AssetManager( new Manifest( '/nonexistent', '1.0.0' ), '' ) )
			->add_module( '@wub-shop/x', 'x', static fn(): bool => false )
			->add_module( '@wub-shop/x', 'x', static fn(): bool => true );

		$this->assertSame( array( '@wub-shop/x' ), $manager->due()['modules'] );
	}
}
