<?php
/**
 * Blur placeholder tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use WubShop\Performance\BlurPlaceholder;

final class BlurPlaceholderTest extends TestCase {

	public function test_parse_stored_value(): void {
		$this->assertSame( array( 'data:image/jpeg;base64,QUJD', 16, 12 ), BlurPlaceholder::parse( '16x12:data:image/jpeg;base64,QUJD' ) );
		$this->assertNull( BlurPlaceholder::parse( 'none' ) );
		$this->assertNull( BlurPlaceholder::parse( '' ) );
		$this->assertNull( BlurPlaceholder::parse( '0x12:data:image/jpeg;base64,QUJD' ) );
		$this->assertNull( BlurPlaceholder::parse( '16x12:data:image/svg+xml;base64,QUJD' ) );
		$this->assertNull( BlurPlaceholder::parse( '16x12:data:image/jpeg;base64,QUJD")' ) );
	}

	public function test_style_is_a_safe_encoded_svg_background(): void {
		$style = BlurPlaceholder::style( 'data:image/jpeg;base64,QUJD', 16, 12 );

		$this->assertStringStartsWith( 'background-image:url("data:image/svg+xml;charset=utf-8,', $style );
		$this->assertStringEndsWith( '")', $style );
		$inner = substr( $style, strlen( 'background-image:url("' ), -2 );
		$this->assertStringNotContainsString( '"', $inner );
		$this->assertStringContainsString( rawurlencode( "viewBox='0 0 160 120'" ), $inner );
		$this->assertStringContainsString( 'feGaussianBlur', $inner );
	}
}
