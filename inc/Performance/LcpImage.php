<?php
/**
 * LCP image preload, fetch priority and lazy-load rules.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * Picks one image per request as the likely Largest Contentful Paint element.
 * That image gets a `<link rel="preload" as="image">` and `fetchpriority="high"`
 * and is never lazy-loaded. All other images keep core's `loading="lazy"`.
 *
 * Default candidate: the featured image of a singular view. Templates that use
 * a different hero (e.g. the product gallery) return its attachment ID from the
 * `wub_shop_lcp_image_id` filter; return 0 to disable. The candidate must be
 * rendered above the fold at the same size (`wub_shop_lcp_image_size`),
 * otherwise the preload is wasted bandwidth.
 */
final class LcpImage {

	/**
	 * Attachment ID chosen for this request; null until resolved.
	 *
	 * @var int|null
	 */
	private ?int $image_id = null;

	/**
	 * Whether the prioritised image was already output (only one gets it).
	 *
	 * @var bool
	 */
	private bool $rendered = false;

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_preload' ), 3 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'prioritise' ), 10, 2 );
	}

	/**
	 * Attachment ID of the LCP candidate, 0 when none.
	 */
	public function image_id(): int {
		if ( null === $this->image_id ) {
			$default = is_singular() && ! is_front_page() && ! post_password_required() ? (int) get_post_thumbnail_id() : 0;
			$id      = apply_filters( 'wub_shop_lcp_image_id', $default );

			$this->image_id = is_numeric( $id ) ? max( 0, (int) $id ) : 0;
		}
		return $this->image_id;
	}

	/**
	 * Image size used for the preload and the prioritised tag.
	 */
	public function size(): string {
		$size = apply_filters( 'wub_shop_lcp_image_size', 'large' );
		return is_string( $size ) && '' !== $size ? $size : 'large';
	}

	/**
	 * Print the preload link.
	 */
	public function print_preload(): void {
		$id = $this->image_id();
		if ( 0 === $id ) {
			return;
		}

		$src = wp_get_attachment_image_src( $id, $this->size() );
		if ( ! is_array( $src ) ) {
			return;
		}

		$srcset = wp_get_attachment_image_srcset( $id, $this->size() );
		$sizes  = wp_get_attachment_image_sizes( $id, $this->size() );

		$html = '<link rel="preload" as="image"';
		foreach ( self::link_attributes( $src[0], is_string( $srcset ) ? $srcset : '', is_string( $sizes ) ? $sizes : '' ) as $name => $value ) {
			$html .= sprintf( ' %s="%s"', $name, 'href' === $name ? esc_url( $value ) : esc_attr( $value ) );
		}
		echo $html . ">\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Values escaped above.
	}

	/**
	 * Give the LCP image high priority and make sure it is not lazy-loaded.
	 *
	 * @param array<string, mixed> $attr       Image tag attributes.
	 * @param \WP_Post             $attachment Attachment post.
	 * @return array<string, mixed>
	 */
	public function prioritise( array $attr, \WP_Post $attachment ): array {
		if ( $this->rendered || is_admin() || $attachment->ID !== $this->image_id() ) {
			return $attr;
		}

		$this->rendered        = true;
		$attr['fetchpriority'] = 'high';
		$attr['loading']       = 'eager';

		return $attr;
	}

	/**
	 * Attributes for the preload link, dropping empty ones.
	 * `imagesrcset` and `imagesizes` let the browser preload the same candidate
	 * the `<img>` will pick.
	 *
	 * @param string $href   Fallback image URL.
	 * @param string $srcset `srcset` value.
	 * @param string $sizes  `sizes` value.
	 * @return array<string, string>
	 */
	public static function link_attributes( string $href, string $srcset = '', string $sizes = '' ): array {
		$attributes = array( 'href' => $href );

		if ( '' !== $srcset ) {
			$attributes['imagesrcset'] = $srcset;
			if ( '' !== $sizes ) {
				$attributes['imagesizes'] = $sizes;
			}
		}

		$attributes['fetchpriority'] = 'high';
		return $attributes;
	}
}
