<?php
/**
 * Blog option tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Blog;

final class BlogTest extends TestCase {

	public function test_detail_key_finds_marker_classes(): void {
		$this->assertSame( 'show_author', Blog::detail_key( 'is-style-x wub-meta-author' ) );
		$this->assertSame( 'show_date', Blog::detail_key( 'wub-meta-date' ) );
		$this->assertNull( Blog::detail_key( 'wub-meta-unknown other' ) );
		$this->assertNull( Blog::detail_key( '' ) );
	}

	public function test_post_list_part_carries_every_marker(): void {
		$part = (string) file_get_contents( __DIR__ . '/../../../../parts/post-list.html' );

		foreach ( array_keys( Blog::DETAILS ) as $marker ) {
			$this->assertStringContainsString( $marker, $part );
		}
	}
}
