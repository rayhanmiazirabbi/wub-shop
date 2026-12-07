<?php
/**
 * Header helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Header;

final class HeaderTest extends TestCase {

	public function test_markup_without_text_is_blank(): void {
		$this->assertTrue( Header::is_blank( '' ) );
		$this->assertTrue( Header::is_blank( "<div class=\"a\">\n\t<p class=\"b\"></p>\n</div>" ) );
		$this->assertTrue( Header::is_blank( '<p>&nbsp;</p>' ) );
	}

	public function test_markup_with_text_is_not_blank(): void {
		$this->assertFalse( Header::is_blank( '<div><p>Hello</p></div>' ) );
	}

	public function test_non_announcement_part_is_left_alone(): void {
		$header = new Header();

		$this->assertSame( '<div></div>', $header->maybe_hide_announcement( '<div></div>', array( 'attrs' => array( 'slug' => 'footer' ) ) ) );
		$this->assertSame( '', $header->maybe_hide_announcement( '<div><p></p></div>', array( 'attrs' => array( 'slug' => 'announcement-bar' ) ) ) );
		$this->assertSame( '<p>Hi</p>', $header->maybe_hide_announcement( '<p>Hi</p>', array( 'attrs' => array( 'slug' => 'announcement-bar' ) ) ) );
	}
}
