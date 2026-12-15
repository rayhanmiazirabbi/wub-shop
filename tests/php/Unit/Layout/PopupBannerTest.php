<?php
/**
 * Popup banner rule tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\PopupBanner;

final class PopupBannerTest extends TestCase {

	/**
	 * @return array{image: int, heading: string, text: string, button: string, link: string}
	 */
	private static function content( int $image = 0, string $heading = '', string $text = '' ): array {
		return array(
			'image'   => $image,
			'heading' => $heading,
			'text'    => $text,
			'button'  => '',
			'link'    => '',
		);
	}

	public function test_never_on_commerce_pages(): void {
		$this->assertFalse( PopupBanner::allowed_on( 'all', false, false, true ) );
		$this->assertFalse( PopupBanner::allowed_on( 'shop', false, true, true ) );
	}

	public function test_page_targeting(): void {
		$this->assertTrue( PopupBanner::allowed_on( 'all', false, false, false ) );
		$this->assertTrue( PopupBanner::allowed_on( 'front', true, false, false ) );
		$this->assertFalse( PopupBanner::allowed_on( 'front', false, true, false ) );
		$this->assertTrue( PopupBanner::allowed_on( 'shop', false, true, false ) );
		$this->assertFalse( PopupBanner::allowed_on( 'shop', true, false, false ) );
	}

	public function test_empty_content_is_not_shown(): void {
		$this->assertFalse( PopupBanner::has_content( self::content() ) );
		$this->assertTrue( PopupBanner::has_content( self::content( 5 ) ) );
		$this->assertTrue( PopupBanner::has_content( self::content( 0, 'Sale' ) ) );
	}

	public function test_version_changes_with_content(): void {
		$a = PopupBanner::version( self::content( 0, 'Sale' ) );
		$this->assertSame( $a, PopupBanner::version( self::content( 0, 'Sale' ) ) );
		$this->assertNotSame( $a, PopupBanner::version( self::content( 0, 'New sale' ) ) );
		$this->assertSame( 10, strlen( $a ) );
	}
}
