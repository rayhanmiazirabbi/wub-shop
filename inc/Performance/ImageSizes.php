<?php
/**
 * Image sizes and `sizes` attributes for storefront grids.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * Stops product grids from downloading full-size originals.
 *
 * - WooCommerce's `woocommerce_thumbnail` sub-size is widened to 480px so
 *   300px-wide cards stay sharp on 1.6x screens without jumping to `large`.
 *   Existing uploads need their sub-sizes regenerated once.
 * - Product Collection / Product Template images are rendered by the Product
 *   Image block at `large` with `sizes="(max-width: Wpx) 100vw, Wpx"`, which
 *   makes the browser pick the biggest candidate. The `src` is swapped to the
 *   card sub-size and `sizes` describes the real grid column width.
 *
 * Loading hints are never touched: the LCP image keeps `fetchpriority="high"`
 * and no lazy-loading (see LcpImage), everything else keeps what core set.
 */
final class ImageSizes {

	/**
	 * Card image width in px (square crop height follows the shop setting).
	 */
	public const CARD_WIDTH = 480;

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'woocommerce_get_image_size_thumbnail', array( $this, 'card_size' ) );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'card_image' ), 20, 3 );
	}

	/**
	 * Widen the catalogue thumbnail sub-size.
	 *
	 * @param mixed $size WooCommerce size definition (width, height, crop).
	 * @return mixed
	 */
	public function card_size( mixed $size ): mixed {
		if ( ! is_array( $size ) ) {
			return $size;
		}
		return self::widen( $size, (int) apply_filters( 'wub_shop_card_image_width', self::CARD_WIDTH ) );
	}

	/**
	 * Raise a size definition to `$width`, scaling a fixed height with it.
	 * Never shrinks a size the owner already made larger.
	 *
	 * @param array<string, mixed> $size  Size definition (width, height, crop).
	 * @param int                  $width Target width.
	 * @return array<string, mixed>
	 */
	public static function widen( array $size, int $width ): array {
		$old = (int) ( $size['width'] ?? 0 );
		if ( $old <= 0 || $width <= $old ) {
			return $size;
		}

		$height = (int) ( $size['height'] ?? 0 );
		if ( $height > 0 ) {
			$size['height'] = (int) round( $height * $width / $old );
		}
		$size['width'] = $width;
		return $size;
	}

	/**
	 * Point grid card images at the card sub-size with an accurate `sizes`.
	 *
	 * @param string               $content  Product image block markup.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param \WP_Block            $instance Block with product context.
	 */
	public function card_image( string $content, array $block, \WP_Block $instance ): string {
		if ( '' === $content || ( empty( $instance->context['query'] ) && empty( $block['attrs']['isDescendentOfQueryLoop'] ) ) ) {
			return $content;
		}

		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag( array( 'tag_name' => 'IMG' ) ) ) {
			return $content;
		}

		$id = (int) $tags->get_attribute( 'data-image-id' );
		if ( $id > 0 ) {
			$src    = wp_get_attachment_image_src( $id, 'woocommerce_thumbnail' );
			$srcset = wp_get_attachment_image_srcset( $id, 'woocommerce_thumbnail' );
			if ( is_array( $src ) ) {
				$tags->set_attribute( 'src', $src[0] );
				$tags->set_attribute( 'width', (string) $src[1] );
				$tags->set_attribute( 'height', (string) $src[2] );
			}
			if ( is_string( $srcset ) && '' !== $srcset ) {
				$tags->set_attribute( 'srcset', $srcset );
			}
		}

		// Lazy images keep core's `auto` so the browser uses the laid-out width.
		$prefix = 'lazy' === $tags->get_attribute( 'loading' ) ? 'auto, ' : '';
		$tags->set_attribute( 'sizes', $prefix . self::grid_sizes() );

		return $tags->get_updated_html();
	}

	/**
	 * `sizes` for product grids: five columns in the wide layout, three on
	 * tablets, two on phones.
	 */
	public static function grid_sizes(): string {
		$sizes = apply_filters( 'wub_shop_grid_image_sizes', '(min-width: 1024px) 272px, (min-width: 600px) 33vw, 50vw' );
		return is_string( $sizes ) && '' !== $sizes ? $sizes : '50vw';
	}
}
