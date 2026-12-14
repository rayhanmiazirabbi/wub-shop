<?php
/**
 * Blurred low-resolution placeholders for lazy-loaded images.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

use WubShop\Core\Options;
use WubShop\Core\Theme;

/**
 * With `performance.blur_placeholder` on, every lazy-loaded attachment image
 * gets a tiny (16px) copy of itself, blurred through an inline SVG filter, as
 * its CSS background. The visitor sees a soft preview instead of an empty box
 * until the real file arrives. Eager images (the LCP image, first catalogue
 * cards) are left alone.
 *
 * The tiny copy is built once and stored as attachment meta: on upload, and
 * for older images lazily, at most a few per request so a page view never
 * stalls on image processing.
 */
final class BlurPlaceholder {

	/**
	 * Attachment meta key holding the base64 data URI.
	 */
	public const META_KEY = '_wub_lqip';

	/**
	 * Placeholder width in pixels.
	 */
	private const WIDTH = 16;

	/**
	 * Older images processed per request.
	 */
	private const BACKFILL_PER_REQUEST = 4;

	/**
	 * Images processed this request.
	 *
	 * @var int
	 */
	private int $generated = 0;

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! Options::get( 'performance.blur_placeholder' ) ) {
			return;
		}
		add_filter( 'wp_generate_attachment_metadata', array( $this, 'on_upload' ), 10, 2 );
		// After LcpImage (10) has switched the LCP image to eager.
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'attributes' ), 20, 2 );
		add_action( 'wp_head', array( $this, 'print_style' ), 20 );
		Theme::instance()->assets()->add_module( '@wub-shop/blur-placeholder', 'blur-placeholder', static fn(): bool => ! is_admin() );
	}

	/**
	 * Build the placeholder when an image is uploaded.
	 *
	 * @param mixed $metadata      Attachment metadata.
	 * @param int   $attachment_id Attachment ID.
	 * @return mixed
	 */
	public function on_upload( mixed $metadata, int $attachment_id ): mixed {
		$this->generate( $attachment_id );
		return $metadata;
	}

	/**
	 * Add the placeholder background to lazy-loaded images.
	 *
	 * @param array<string, mixed> $attr       Image attributes.
	 * @param \WP_Post             $attachment Attachment.
	 * @return array<string, mixed>
	 */
	public function attributes( array $attr, \WP_Post $attachment ): array {
		if ( is_admin() || 'lazy' !== ( $attr['loading'] ?? '' ) ) {
			return $attr;
		}
		$placeholder = self::parse( $this->placeholder( $attachment->ID ) );
		if ( null === $placeholder ) {
			return $attr;
		}
		$attr['class'] = trim( ( is_string( $attr['class'] ?? null ) ? $attr['class'] : '' ) . ' wub-lqip' );
		$attr['style'] = trim( ( is_string( $attr['style'] ?? null ) ? rtrim( $attr['style'], '; ' ) . ';' : '' ) . self::style( ...$placeholder ) );
		return $attr;
	}

	/**
	 * Stored placeholder (`WxH:data-uri`, `none`, or empty), building it for
	 * older images within the per-request budget.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public function placeholder( int $attachment_id ): string {
		$stored = get_post_meta( $attachment_id, self::META_KEY, true );
		if ( is_string( $stored ) && '' !== $stored ) {
			return $stored;
		}
		if ( $this->generated >= self::BACKFILL_PER_REQUEST ) {
			return '';
		}
		return $this->generate( $attachment_id );
	}

	/**
	 * Resize to a tiny JPEG, store it as a data URI and return it.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public function generate( int $attachment_id ): string {
		++$this->generated;
		$file = get_attached_file( $attachment_id );
		$mime = get_post_mime_type( $attachment_id );
		if ( ! is_string( $file ) || ! is_string( $mime ) || ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif' ), true ) || ! file_exists( $file ) ) {
			update_post_meta( $attachment_id, self::META_KEY, 'none' );
			return '';
		}

		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			update_post_meta( $attachment_id, self::META_KEY, 'none' );
			return '';
		}
		$editor->set_quality( 40 );
		$resized = $editor->resize( self::WIDTH, self::WIDTH * 4 );
		$size    = $editor->get_size();
		if ( ! function_exists( 'wp_tempnam' ) ) {
			// Front-end backfill: the helper lives in an admin include.
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$temp  = wp_tempnam( 'wub-lqip' ) . '.jpg';
		$saved = is_wp_error( $resized ) ? $resized : $editor->save( $temp, 'image/jpeg' );
		if ( is_wp_error( $saved ) || ! is_readable( $saved['path'] ) ) {
			update_post_meta( $attachment_id, self::META_KEY, 'none' );
			return '';
		}

		$bytes = (string) file_get_contents( $saved['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temp file.
		wp_delete_file( $saved['path'] );
		wp_delete_file( substr( $temp, 0, -4 ) );

		$uri = '' === $bytes ? 'none' : sprintf( '%dx%d:data:image/jpeg;base64,%s', $size['width'], $size['height'], base64_encode( $bytes ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Image data URI.
		update_post_meta( $attachment_id, self::META_KEY, $uri );
		return $uri;
	}

	/**
	 * Split a stored value (`WxH:data-uri`) into its parts.
	 *
	 * @param string $stored Stored placeholder.
	 * @return array{0: string, 1: int, 2: int}|null Data URI, width, height.
	 */
	public static function parse( string $stored ): ?array {
		if ( 1 !== preg_match( '#^(\d{1,3})x(\d{1,3}):(data:image/jpeg;base64,[A-Za-z0-9+/=]+)$#', $stored, $found ) || 0 === (int) $found[1] || 0 === (int) $found[2] ) {
			return null;
		}
		return array( $found[3], (int) $found[1], (int) $found[2] );
	}

	/**
	 * Inline style: the tiny image inside an SVG with a Gaussian blur, so the
	 * preview is smooth rather than blocky at any display size. The SVG keeps
	 * the image's aspect ratio, so `cover` crops it like `object-fit: cover`.
	 *
	 * @param string $data_uri Tiny JPEG data URI.
	 * @param int    $width    Tiny image width.
	 * @param int    $height   Tiny image height.
	 */
	public static function style( string $data_uri, int $width, int $height ): string {
		$view = ( $width * 10 ) . ' ' . ( $height * 10 );
		$svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 " . $view . "'>"
			. "<filter id='b' color-interpolation-filters='sRGB'><feGaussianBlur stdDeviation='20'/><feComponentTransfer><feFuncA type='discrete' tableValues='1 1'/></feComponentTransfer></filter>"
			. "<image width='100%' height='100%' preserveAspectRatio='none' filter='url(#b)' href='" . $data_uri . "'/></svg>";
		return 'background-image:url("data:image/svg+xml;charset=utf-8,' . rawurlencode( $svg ) . '")';
	}

	/**
	 * Placeholder sizing; the background is dropped once the image has loaded
	 * so transparent images do not show it through.
	 */
	public function print_style(): void {
		echo "<style id=\"wub-lqip\">.wub-lqip{background-size:cover;background-position:50%;background-repeat:no-repeat}.wub-lqip.is-loaded{background-image:none!important}</style>\n";
	}
}
