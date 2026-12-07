<?php
/**
 * Product video parsing tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\ProductVideo;

final class ProductVideoTest extends TestCase {

	/**
	 * @return array<string, array{0: string, 1: array{provider: string, id: string}|null}>
	 */
	public static function urls(): array {
		$yt = array(
			'provider' => 'youtube',
			'id'       => 'dQw4w9WgXcQ',
		);
		$vm = array(
			'provider' => 'vimeo',
			'id'       => '76979871',
		);
		return array(
			'watch'           => array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5', $yt ),
			'short link'      => array( 'https://youtu.be/dQw4w9WgXcQ?si=x', $yt ),
			'embed'           => array( 'https://www.youtube.com/embed/dQw4w9WgXcQ', $yt ),
			'shorts'          => array( 'https://m.youtube.com/shorts/dQw4w9WgXcQ', $yt ),
			'vimeo'           => array( 'https://vimeo.com/76979871', $vm ),
			'vimeo player'    => array( 'https://player.vimeo.com/video/76979871', $vm ),
			'bad id'          => array( 'https://youtu.be/short', null ),
			'other host'      => array( 'https://evil.test/watch?v=dQw4w9WgXcQ', null ),
			'lookalike host'  => array( 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null ),
			'javascript'      => array( 'javascript:alert(1)', null ),
			'empty'           => array( '', null ),
		);
	}

	/**
	 * Parse cases.
	 * @param string                                          $url      Input.
	 * @param array{provider: string, id: string}|null $expected Result.
	 */
	#[DataProvider( 'urls' )]
	public function test_parse( string $url, ?array $expected ): void {
		$this->assertSame( $expected, ProductVideo::parse( $url ) );
	}

	public function test_embed_and_poster_urls(): void {
		$yt = array(
			'provider' => 'youtube',
			'id'       => 'dQw4w9WgXcQ',
		);
		$this->assertSame( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', ProductVideo::embed_url( $yt ) );
		$this->assertSame( 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', ProductVideo::poster_url( $yt ) );

		$vm = array(
			'provider' => 'vimeo',
			'id'       => '76979871',
		);
		$this->assertSame( 'https://player.vimeo.com/video/76979871?autoplay=1&dnt=1', ProductVideo::embed_url( $vm ) );
		$this->assertNull( ProductVideo::poster_url( $vm ) );
	}
}
