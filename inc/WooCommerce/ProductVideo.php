<?php
/**
 * Product video: URL parsing and click-to-load facade markup.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Stores one YouTube or Vimeo URL per product (`_wub_product_video` meta) and
 * renders a poster button. The player iframe loads only after the click, so the
 * page pays no third-party cost until the shopper asks for the video.
 */
final class ProductVideo {

	/**
	 * Product meta key holding the video URL.
	 */
	public const META_KEY = '_wub_product_video';

	/**
	 * Parse a video URL.
	 *
	 * @param string $url Shopper-facing YouTube or Vimeo URL.
	 * @return array{provider: string, id: string}|null Null when unsupported.
	 */
	public static function parse( string $url ): ?array {
		$parts = parse_url( trim( $url ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure PHP keeps this unit-testable.
		if ( ! is_array( $parts ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) ) {
			return null;
		}
		$host = strtolower( preg_replace( '/^(www|m)\./i', '', $parts['host'] ?? '' ) ?? '' );
		$path = trim( $parts['path'] ?? '', '/' );

		if ( 'youtu.be' === $host ) {
			$first = strtok( $path, '/' );
			return self::match( 'youtube', false === $first ? '' : $first );
		}
		if ( 'youtube.com' === $host || 'youtube-nocookie.com' === $host ) {
			if ( 'watch' === $path ) {
				parse_str( $parts['query'] ?? '', $query );
				return self::match( 'youtube', is_string( $query['v'] ?? null ) ? $query['v'] : '' );
			}
			if ( preg_match( '#^(?:embed|shorts|v)/([^/]+)#', $path, $found ) ) {
				return self::match( 'youtube', $found[1] );
			}
			return null;
		}
		if ( 'vimeo.com' === $host && preg_match( '#^(\d+)(?:/([a-z0-9]+))?$#i', $path, $found ) ) {
			return array(
				'provider' => 'vimeo',
				'id'       => $found[1],
			);
		}
		if ( 'player.vimeo.com' === $host && preg_match( '#^video/(\d+)$#', $path, $found ) ) {
			return array(
				'provider' => 'vimeo',
				'id'       => $found[1],
			);
		}
		return null;
	}

	/**
	 * Validate a provider ID.
	 *
	 * @param string $provider Provider name.
	 * @param string $id       Candidate ID.
	 * @return array{provider: string, id: string}|null
	 */
	private static function match( string $provider, string $id ): ?array {
		return 1 === preg_match( '/^[A-Za-z0-9_-]{11}$/', $id )
			? array(
				'provider' => $provider,
				'id'       => $id,
			)
			: null;
	}

	/**
	 * Privacy-friendly iframe URL, with autoplay because a click triggered it.
	 *
	 * @param array{provider: string, id: string} $video Parsed video.
	 */
	public static function embed_url( array $video ): string {
		return 'vimeo' === $video['provider']
			? 'https://player.vimeo.com/video/' . $video['id'] . '?autoplay=1&dnt=1'
			: 'https://www.youtube-nocookie.com/embed/' . $video['id'] . '?autoplay=1&rel=0';
	}

	/**
	 * Poster image URL. Only YouTube exposes one without an API call.
	 *
	 * @param array{provider: string, id: string} $video Parsed video.
	 */
	public static function poster_url( array $video ): ?string {
		return 'youtube' === $video['provider'] ? 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg' : null;
	}

	/**
	 * Facade markup. The iframe URL sits in a data attribute for the module.
	 *
	 * @param array{provider: string, id: string} $video Parsed video.
	 * @param string                              $label Accessible button name.
	 * @param string                              $custom_poster Local poster URL.
	 */
	public static function facade( array $video, string $label, string $custom_poster = '' ): string {
		$poster = '' !== $custom_poster ? $custom_poster : self::poster_url( $video );
		$image  = null === $poster ? '' : sprintf( '<img src="%s" alt="" width="480" height="360" loading="lazy" decoding="async">', esc_url( $poster ) );

		return sprintf(
			'<div class="wub-video" data-embed="%1$s"><button type="button" class="wub-video__play" aria-label="%2$s">%3$s<span class="wub-video__icon" aria-hidden="true"></span></button></div>',
			esc_url( self::embed_url( $video ) ),
			esc_attr( $label ),
			$image
		);
	}
}
