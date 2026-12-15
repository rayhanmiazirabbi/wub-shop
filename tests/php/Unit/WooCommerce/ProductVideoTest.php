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
			'yt live'         => array( 'https://www.youtube.com/live/dQw4w9WgXcQ', $yt ),
			'vimeo channel'   => array( 'https://vimeo.com/channels/staffpicks/76979871', $vm ),
			'tiktok'          => array( 'https://www.tiktok.com/@shop/video/7212345678901234567?lang=en', self::v( 'tiktok', '7212345678901234567' ) ),
			'tiktok embed'    => array( 'https://www.tiktok.com/embed/v2/7212345678901234567', self::v( 'tiktok', '7212345678901234567' ) ),
			'instagram reel'  => array( 'https://www.instagram.com/reel/C1a2B3c4D5e/', self::v( 'instagram', 'C1a2B3c4D5e' ) ),
			'instagram post'  => array( 'https://instagram.com/p/C1a2B3c4D5e', self::v( 'instagram', 'C1a2B3c4D5e' ) ),
			'facebook video'  => array( 'https://www.facebook.com/shop.page/videos/1234567890/', self::v( 'facebook', 'https://www.facebook.com/shop.page/videos/1234567890/' ) ),
			'facebook watch'  => array( 'https://m.facebook.com/watch/?v=1234567890', self::v( 'facebook', 'https://www.facebook.com/watch/?v=1234567890' ) ),
			'facebook reel'   => array( 'https://web.facebook.com/reel/1234567890', self::v( 'facebook', 'https://www.facebook.com/reel/1234567890/' ) ),
			'fb.watch'        => array( 'https://fb.watch/aBcD123xY/', self::v( 'facebook', 'https://fb.watch/aBcD123xY/' ) ),
			'facebook page'   => array( 'https://www.facebook.com/shop.page', null ),
			'dailymotion'     => array( 'https://www.dailymotion.com/video/x8abc12', self::v( 'dailymotion', 'x8abc12' ) ),
			'dai.ly'          => array( 'https://dai.ly/x8abc12', self::v( 'dailymotion', 'x8abc12' ) ),
			'loom'            => array( 'https://www.loom.com/share/0123456789abcdef0123456789abcdef', self::v( 'loom', '0123456789abcdef0123456789abcdef' ) ),
			'streamable'      => array( 'https://streamable.com/abc123', self::v( 'streamable', 'abc123' ) ),
			'mp4 file'        => array( 'https://shop.test/wp-content/uploads/demo.mp4', self::v( 'file', 'https://shop.test/wp-content/uploads/demo.mp4' ) ),
			'webm with query' => array( 'https://cdn.test/v/demo.webm?x=1', self::v( 'file', 'https://cdn.test/v/demo.webm?x=1' ) ),
			'ftp file'        => array( 'ftp://shop.test/demo.mp4', null ),
			'image file'      => array( 'https://shop.test/demo.jpg', null ),
			'bad id'          => array( 'https://youtu.be/short', null ),
			'other host'      => array( 'https://evil.test/watch?v=dQw4w9WgXcQ', null ),
			'lookalike host'  => array( 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null ),
			'javascript'      => array( 'javascript:alert(1)', null ),
			'empty'           => array( '', null ),
		);
	}

	/**
	 * Expected parse result.
	 *
	 * @return array{provider: string, id: string}
	 */
	private static function v( string $provider, string $id ): array {
		return array(
			'provider' => $provider,
			'id'       => $id,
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

	public function test_social_embed_urls(): void {
		$this->assertSame( 'https://www.tiktok.com/player/v1/7212345678901234567?autoplay=1&rel=0', ProductVideo::embed_url( self::v( 'tiktok', '7212345678901234567' ) ) );
		$this->assertSame( 'https://www.instagram.com/p/C1a2B3c4D5e/embed/', ProductVideo::embed_url( self::v( 'instagram', 'C1a2B3c4D5e' ) ) );
		$this->assertSame(
			'https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Freel%2F1%2F&show_text=false&autoplay=true',
			ProductVideo::embed_url( self::v( 'facebook', 'https://www.facebook.com/reel/1/' ) )
		);
		$this->assertSame( 'https://shop.test/a.mp4', ProductVideo::embed_url( self::v( 'file', 'https://shop.test/a.mp4' ) ) );
		$this->assertSame( 'https://www.dailymotion.com/thumbnail/video/x8abc12', ProductVideo::poster_url( self::v( 'dailymotion', 'x8abc12' ) ) );
		$this->assertTrue( ProductVideo::is_vertical( self::v( 'tiktok', '1' ) ) );
		$this->assertFalse( ProductVideo::is_vertical( self::v( 'youtube', 'dQw4w9WgXcQ' ) ) );
	}
}
