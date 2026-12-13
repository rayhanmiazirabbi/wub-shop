<?php
/**
 * Slider block registration and helpers.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Assets\Manifest;
use WubShop\Core\Theme;

/**
 * Registers `wub-shop/slider` and its `wub-shop/slide` children.
 *
 * Slides sit in a CSS scroll-snap track, so the slider works without
 * JavaScript (swipe, trackpad, keyboard scroll). The `@wub-shop/slider`
 * module adds arrows, dots, optional autoplay with a pause button and
 * `inert` on hidden slides; it loads only on pages that render the block.
 *
 * The first image of the first prioritised slider on a request gets
 * `fetchpriority="high"` and no `loading` attribute (it is usually the LCP
 * element); every other slide image is lazy-loaded.
 */
final class Slider {

	/**
	 * Parent block name.
	 */
	public const BLOCK = 'wub-shop/slider';

	/**
	 * Editor script handle (both blocks).
	 */
	public const EDITOR_SCRIPT = 'wub-shop-slider-editor';

	/**
	 * Aspect ratios offered in the editor.
	 */
	public const RATIOS = array( '3/1', '21/9', '16/9', '3/2', '4/3', '1/1', '4/5', '3/4', '2/3', '9/16' );

	/**
	 * Whether a slider already took the high-priority image this request.
	 *
	 * @var bool
	 */
	private static bool $prioritised = false;

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_blocks' ) );

		Theme::instance()->assets()->add_module( '@wub-shop/slider', 'slider' );
	}

	/**
	 * Register the editor script and both block types.
	 */
	public function register_blocks(): void {
		$asset = ( new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ) )->get( 'slider-editor' );
		wp_register_script(
			self::EDITOR_SCRIPT,
			get_theme_file_uri( 'assets/build/slider-editor.js' ),
			array_values( array_filter( $asset['dependencies'], 'is_string' ) ),
			$asset['version'],
			true
		);
		wp_set_script_translations( self::EDITOR_SCRIPT, 'wub-shop' );

		register_block_type( WUB_SHOP_DIR . '/blocks/slider' );
		register_block_type( WUB_SHOP_DIR . '/blocks/slide' );
	}

	/**
	 * CSS `aspect-ratio` value from an attribute.
	 *
	 * @param mixed  $value    Attribute value, e.g. `21/9`.
	 * @param string $fallback Ratio used when the value is not offered.
	 * @return string E.g. `21 / 9`.
	 */
	public static function ratio( mixed $value, string $fallback ): string {
		$ratio = is_string( $value ) && in_array( $value, self::RATIOS, true ) ? $value : $fallback;
		return str_replace( '/', ' / ', $ratio );
	}

	/**
	 * Autoplay delay in milliseconds, clamped to 3–15 seconds.
	 *
	 * @param mixed $seconds Attribute value.
	 */
	public static function interval_ms( mixed $seconds ): int {
		$seconds = is_numeric( $seconds ) ? (int) $seconds : 6;
		return 1000 * max( 3, min( 15, $seconds ) );
	}

	/**
	 * Slide text position.
	 *
	 * @param mixed $value Attribute value.
	 * @return string `left`, `center` or `right`.
	 */
	public static function content_position( mixed $value ): string {
		return is_string( $value ) && in_array( $value, array( 'left', 'center', 'right' ), true ) ? $value : 'left';
	}

	/**
	 * `sizes` for slide images: wide sliders stop growing at the theme's wide size.
	 *
	 * @param mixed $align Parent `align` attribute.
	 */
	public static function sizes( mixed $align ): string {
		return 'full' === $align ? '100vw' : '(min-width: 1280px) 1280px, 100vw';
	}

	/**
	 * Preload exactly the source the first picture will select.
	 *
	 * @param string $src    Image URL.
	 * @param string $srcset Desktop candidates.
	 * @param string $sizes  Desktop sizes.
	 * @param string $mobile Optional mobile candidates.
	 */
	public static function preload( string $src, string $srcset, string $sizes, string $mobile ): void {
		$desktop = array( 'as' => 'image' ) + \WubShop\Performance\LcpImage::link_attributes( $src, $srcset, $sizes );
		$links   = array();
		if ( '' !== $mobile ) {
			$desktop['media'] = '(min-width: 782px)';
			$links[]          = array(
				'as'            => 'image',
				'media'         => '(max-width: 781px)',
				'imagesrcset'   => $mobile,
				'imagesizes'    => '100vw',
				'fetchpriority' => 'high',
			);
		}
		$links[] = $desktop;
		add_filter( 'wp_preload_resources', static fn( array $resources ): array => array_merge( $resources, $links ) );
	}

	/**
	 * Claim the request's high-priority slider image. True only once.
	 */
	public static function claim_priority(): bool {
		if ( self::$prioritised ) {
			return false;
		}
		self::$prioritised = true;
		return true;
	}

	/**
	 * Reset the priority claim (tests and long-running processes).
	 */
	public static function reset(): void {
		self::$prioritised = false;
	}
}
