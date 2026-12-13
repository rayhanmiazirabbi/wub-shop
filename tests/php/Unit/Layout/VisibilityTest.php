<?php
/**
 * Conditional visibility tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Visibility;

final class VisibilityTest extends TestCase {

	public function test_normalize_drops_unknown_values(): void {
		$rule = Visibility::normalize(
			array(
				'devices' => array( 'desktop', 'watch', 5 ),
				'login'   => 'admins',
				'pages'   => array( 'cart', 'moon' ),
				'extra'   => true,
			)
		);

		$this->assertSame(
			array(
				'devices' => array( 'desktop' ),
				'login'   => 'all',
				'pages'   => array( 'cart' ),
			),
			$rule
		);
		$this->assertSame( array( 'devices' => array(), 'login' => 'all', 'pages' => array() ), Visibility::normalize( 'junk' ) );
	}

	public function test_login_rules(): void {
		$in  = Visibility::normalize( array( 'login' => 'in' ) );
		$out = Visibility::normalize( array( 'login' => 'out' ) );

		$this->assertTrue( Visibility::is_visible( $in, true, 'shop' ) );
		$this->assertFalse( Visibility::is_visible( $in, false, 'shop' ) );
		$this->assertTrue( Visibility::is_visible( $out, false, 'shop' ) );
		$this->assertFalse( Visibility::is_visible( $out, true, 'shop' ) );
	}

	public function test_page_rules_default_to_everywhere(): void {
		$all  = Visibility::normalize( array() );
		$cart = Visibility::normalize( array( 'pages' => array( 'cart', 'checkout' ) ) );

		$this->assertTrue( Visibility::is_visible( $all, false, 'anything' ) );
		$this->assertTrue( Visibility::is_visible( $cart, false, 'checkout' ) );
		$this->assertFalse( Visibility::is_visible( $cart, false, 'shop' ) );
	}

	public function test_device_classes(): void {
		$rule = Visibility::normalize( array( 'devices' => array( 'tablet', 'mobile' ) ) );

		$this->assertSame( array( 'wub-hide-mobile', 'wub-hide-tablet' ), Visibility::device_classes( $rule ) );
	}

	public function test_classify_uses_first_matching_page_type(): void {
		$this->assertSame( 'front', Visibility::classify( array( 'front' => true, 'blog' => true ) ) );
		$this->assertSame( 'product', Visibility::classify( array( 'product' => true, 'shop' => false ) ) );
		$this->assertSame( 'other', Visibility::classify( array() ) );
	}

	public function test_attribute_is_added_once_without_touching_others(): void {
		$visibility = new Visibility();
		$args       = $visibility->add_attribute( array( 'attributes' => array( 'x' => array( 'type' => 'string' ) ) ) );

		$this->assertSame( array( 'type' => 'object' ), $args['attributes']['wubVisibility'] );
		$this->assertArrayHasKey( 'x', $args['attributes'] );
		$this->assertSame( 'junk', $visibility->add_attribute( 'junk' ) );
	}

	public function test_device_css_defines_every_device_class(): void {
		$css = (string) file_get_contents( __DIR__ . '/../../../../assets/css/visibility.css' );
		foreach ( Visibility::DEVICES as $device ) {
			$this->assertStringContainsString( '.wub-hide-' . $device, $css );
		}
	}
}
