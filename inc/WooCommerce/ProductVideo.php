<?php
/**
 * Product video: URL parsing and click-to-load facade markup.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Stores one video URL per product (`_wub_product_video` meta) and renders a
 * poster button. The player loads only after the click, so the page pays no
 * third-party cost until the shopper asks for the video.
 *
 * Supported: YouTube (incl. Shorts), Vimeo, TikTok, Instagram (posts, reels),
 * Facebook (videos, reels, watch, fb.watch), Dailymotion, Loom, Streamable,
 * and direct video files (.mp4, .webm, .ogv, .mov, .m4v) such as Media
 * Library uploads. Only URLs this class recognises are ever embedded.
 */
final class ProductVideo {

	/**
	 * Product meta key holding the video URL.
	 */
	public const META_KEY = '_wub_product_video';

	/**
	 * Providers whose player is portrait (9:16).
	 */
	private const VERTICAL = array( 'tiktok', 'instagram' );

	/**
	 * Parse a video URL.
	 *
	 * @param string $url Shopper-facing video URL.
	 * @return array{provider: string, id: string}|null Null when unsupported.
	 */
	public static function parse( string $url ): ?array {
		$parts = parse_url( trim( $url ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure PHP keeps this unit-testable.
		if ( ! is_array( $parts ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) || ! isset( $parts['host'] ) ) {
			return null;
		}
		$host = strtolower( preg_replace( '/^(www|m|web|mobile)\./i', '', $parts['host'] ) ?? '' );
		$path = trim( $parts['path'] ?? '', '/' );
		parse_str( $parts['query'] ?? '', $query );

		switch ( $host ) {
			case 'youtu.be':
				$first = strtok( $path, '/' );
				return self::match( 'youtube', false === $first ? '' : $first, '/^[A-Za-z0-9_-]{11}$/' );

			case 'youtube.com':
			case 'youtube-nocookie.com':
				if ( 'watch' === $path ) {
					return self::match( 'youtube', is_string( $query['v'] ?? null ) ? $query['v'] : '', '/^[A-Za-z0-9_-]{11}$/' );
				}
				if ( preg_match( '#^(?:embed|shorts|live|v)/([^/]+)#', $path, $found ) ) {
					return self::match( 'youtube', $found[1], '/^[A-Za-z0-9_-]{11}$/' );
				}
				return null;

			case 'vimeo.com':
				return preg_match( '#^(?:channels/[^/]+/)?(\d+)(?:/[a-z0-9]+)?$#i', $path, $found ) ? self::match( 'vimeo', $found[1], '/^\d+$/' ) : null;

			case 'player.vimeo.com':
				return preg_match( '#^video/(\d+)$#', $path, $found ) ? self::match( 'vimeo', $found[1], '/^\d+$/' ) : null;

			case 'tiktok.com':
				return preg_match( '#^(?:@[^/]+/video|embed/v2|embed|player/v1)/(\d{6,25})$#', $path, $found ) ? self::match( 'tiktok', $found[1], '/^\d+$/' ) : null;

			case 'instagram.com':
				return preg_match( '#^(?:[^/]+/)?(?:p|reels?|tv)/([A-Za-z0-9_-]{5,40})$#', $path, $found ) ? self::match( 'instagram', $found[1], '/^[A-Za-z0-9_-]+$/' ) : null;

			case 'facebook.com':
				if ( 'watch' === $path && is_string( $query['v'] ?? null ) && ctype_digit( $query['v'] ) ) {
					return self::match( 'facebook', 'https://www.facebook.com/watch/?v=' . $query['v'], null );
				}
				if ( preg_match( '#^(?:[A-Za-z0-9.\-]+/videos/(?:[A-Za-z0-9.\-]+/)?\d+|reel/\d+|share/[rv]/[A-Za-z0-9]+)$#', $path ) ) {
					return self::match( 'facebook', 'https://www.facebook.com/' . $path . '/', null );
				}
				return null;

			case 'fb.watch':
				return preg_match( '#^[A-Za-z0-9_-]{5,20}$#', $path ) ? self::match( 'facebook', 'https://fb.watch/' . $path . '/', null ) : null;

			case 'dailymotion.com':
				return preg_match( '#^(?:embed/)?video/(x[a-z0-9]{4,12})#i', $path, $found ) ? self::match( 'dailymotion', $found[1], null ) : null;

			case 'dai.ly':
				return self::match( 'dailymotion', $path, '/^x[a-z0-9]{4,12}$/i' );

			case 'loom.com':
				return preg_match( '#^(?:share|embed)/([a-f0-9]{32})$#', $path, $found ) ? self::match( 'loom', $found[1], null ) : null;

			case 'streamable.com':
				return preg_match( '#^(?:[eo]/)?([a-z0-9]{4,12})$#i', $path, $found ) ? self::match( 'streamable', $found[1], null ) : null;
		}

		if ( preg_match( '#\.(mp4|m4v|webm|ogv|mov)$#i', $path ) && ! preg_match( '/[\s"\'<>]/', $url ) ) {
			return self::match( 'file', trim( $url ), null );
		}
		return null;
	}

	/**
	 * Build a parsed video, validating the ID when a pattern is given.
	 *
	 * @param string      $provider Provider name.
	 * @param string      $id       Candidate ID.
	 * @param string|null $pattern  Regex the ID must match, or null if already checked.
	 * @return array{provider: string, id: string}|null
	 */
	private static function match( string $provider, string $id, ?string $pattern ): ?array {
		if ( '' === $id || ( null !== $pattern && 1 !== preg_match( $pattern, $id ) ) ) {
			return null;
		}
		return array(
			'provider' => $provider,
			'id'       => $id,
		);
	}

	/**
	 * Player URL, with autoplay where supported because a click triggered it.
	 * For `file` this is the video file itself.
	 *
	 * @param array{provider: string, id: string} $video Parsed video.
	 */
	public static function embed_url( array $video ): string {
		$id = $video['id'];
		return match ( $video['provider'] ) {
			'vimeo'       => 'https://player.vimeo.com/video/' . $id . '?autoplay=1&dnt=1',
			'tiktok'      => 'https://www.tiktok.com/player/v1/' . $id . '?autoplay=1&rel=0',
			'instagram'   => 'https://www.instagram.com/p/' . $id . '/embed/',
			'facebook'    => 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode( $id ) . '&show_text=false&autoplay=true',
			'dailymotion' => 'https://www.dailymotion.com/embed/video/' . $id . '?autoplay=1',
			'loom'        => 'https://www.loom.com/embed/' . $id . '?autoplay=1',
			'streamable'  => 'https://streamable.com/e/' . $id . '?autoplay=1',
			'file'        => $id,
			default       => 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0',
		};
	}

	/**
	 * Poster image URL, where the provider exposes one without an API call.
	 *
	 * @param array{provider: string, id: string} $video Parsed video.
	 */
	public static function poster_url( array $video ): ?string {
		return match ( $video['provider'] ) {
			'youtube'     => 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg',
			'dailymotion' => 'https://www.dailymotion.com/thumbnail/video/' . $video['id'],
			default       => null,
		};
	}

	/**
	 * Whether the provider's player is portrait.
	 *
	 * @param array{provider: string, id: string} $video Parsed video.
	 */
	public static function is_vertical( array $video ): bool {
		return in_array( $video['provider'], self::VERTICAL, true );
	}

	/**
	 * Facade markup. The player URL sits in a data attribute for the module.
	 *
	 * @param array{provider: string, id: string} $video         Parsed video.
	 * @param string                              $label         Accessible button name.
	 * @param string                              $custom_poster Local poster URL.
	 */
	public static function facade( array $video, string $label, string $custom_poster = '' ): string {
		$poster = '' !== $custom_poster ? $custom_poster : self::poster_url( $video );
		$image  = null === $poster ? '' : sprintf( '<img src="%s" alt="" width="480" height="360" loading="lazy" decoding="async">', esc_url( $poster ) );
		$class  = 'wub-video wub-video--' . $video['provider'] . ( self::is_vertical( $video ) ? ' wub-video--vertical' : '' );

		return sprintf(
			'<div class="%1$s" data-embed="%2$s" data-kind="%3$s"><button type="button" class="wub-video__play" aria-label="%4$s">%5$s<span class="wub-video__icon" aria-hidden="true"></span></button></div>',
			esc_attr( $class ),
			esc_url( self::embed_url( $video ) ),
			'file' === $video['provider'] ? 'file' : 'embed',
			esc_attr( $label ),
			$image
		);
	}
}
