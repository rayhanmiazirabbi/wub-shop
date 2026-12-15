<?php
/**
 * Product showcase helpers.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * Store API query and "view all" link for the `wub-shop/product-showcase`
 * and `wub-shop/product-showcase-banner` blocks. Products come from the
 * Store API run in-process, the same source as the product tabs.
 */
final class ProductShowcase {

	/**
	 * Where products come from.
	 */
	public const SOURCES = array( 'all', 'products', 'categories', 'tags' );

	/**
	 * Banner column widths: attribute value => CSS share of the row.
	 */
	public const BANNER_WIDTHS = array(
		'narrow' => '22%',
		'medium' => '28%',
		'wide'   => '34%',
	);

	/**
	 * Store API `/wc/store/v1/products` query for the block attributes.
	 *
	 * Returns null when the chosen source has nothing chosen (e.g. "products"
	 * with no products picked), so the block renders nothing.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array<string, mixed>|null
	 */
	public static function query( array $attributes ): ?array {
		$source = in_array( $attributes['source'] ?? '', self::SOURCES, true ) ? (string) $attributes['source'] : 'all';
		$limit  = CommerceBlocks::clamp( $attributes['limit'] ?? 8, 1, 24, 8 );
		$order  = is_string( $attributes['order'] ?? null ) ? $attributes['order'] : 'popularity';

		[ $orderby, $direction ] = CommerceBlocks::ORDERS[ $order ] ?? CommerceBlocks::ORDERS['popularity'];

		$query = array(
			'per_page' => $limit,
			'orderby'  => $orderby,
			'order'    => $direction,
		);

		if ( 'products' === $source ) {
			$ids = CommerceBlocks::ids( $attributes['products'] ?? array() );
			if ( array() === $ids ) {
				return null;
			}
			$query['include']  = array_slice( $ids, 0, 24 );
			$query['per_page'] = count( $query['include'] );
			$query['orderby']  = 'include';
			$query['order']    = 'asc';
		} elseif ( 'categories' === $source || 'tags' === $source ) {
			$ids = CommerceBlocks::ids( $attributes[ $source ] ?? array() );
			if ( array() === $ids ) {
				return null;
			}
			$query[ 'categories' === $source ? 'category' : 'tag' ] = implode( ',', $ids );
		}

		if ( true === ( $attributes['onSale'] ?? false ) ) {
			$query['on_sale'] = true;
		}
		if ( true === ( $attributes['featured'] ?? false ) ) {
			$query['featured'] = true;
		}
		if ( false !== ( $attributes['inStockOnly'] ?? true ) ) {
			$query['stock_status'] = array( 'instock', 'onbackorder' );
		}
		return $query;
	}

	/**
	 * "View all" URL: the custom URL when set, the term archive when the
	 * block shows a single category or tag, otherwise the shop page.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public static function link( array $attributes ): string {
		$custom = is_string( $attributes['linkUrl'] ?? null ) ? trim( $attributes['linkUrl'] ) : '';
		if ( '' !== $custom ) {
			return $custom;
		}
		$source = $attributes['source'] ?? 'all';
		if ( 'categories' === $source || 'tags' === $source ) {
			$ids = CommerceBlocks::ids( $attributes[ $source ] ?? array() );
			if ( 1 === count( $ids ) ) {
				$link = get_term_link( $ids[0], 'categories' === $source ? 'product_cat' : 'product_tag' );
				if ( is_string( $link ) ) {
					return $link;
				}
			}
		}
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}

	/**
	 * Banner slides with an image, normalised.
	 *
	 * @param mixed $value `banners` attribute.
	 * @return list<array{imageId: int, url: string, heading: string, text: string, button: string}>
	 */
	public static function banners( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$slides = array();
		foreach ( $value as $slide ) {
			if ( ! is_array( $slide ) || ! is_numeric( $slide['imageId'] ?? null ) || (int) $slide['imageId'] <= 0 ) {
				continue;
			}
			$slides[] = array(
				'imageId' => (int) $slide['imageId'],
				'url'     => is_string( $slide['url'] ?? null ) ? trim( $slide['url'] ) : '',
				'heading' => is_string( $slide['heading'] ?? null ) ? trim( $slide['heading'] ) : '',
				'text'    => is_string( $slide['text'] ?? null ) ? trim( $slide['text'] ) : '',
				'button'  => is_string( $slide['button'] ?? null ) ? trim( $slide['button'] ) : '',
			);
		}
		return array_slice( $slides, 0, 8 );
	}
}
