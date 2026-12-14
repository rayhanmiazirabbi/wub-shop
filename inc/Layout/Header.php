<?php
/**
 * Header behaviour: sticky state and announcement bar.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

/**
 * - Adds the `has-sticky-header` body class (CSS in `core-template-part.css`).
 *   Disable with the `wub_shop_sticky_header` filter until the options page exists.
 * - Hides the announcement bar template part while its text is empty, so an
 *   unconfigured store shows no bar and no invented message.
 */
final class Header {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'render_block_core/template-part', array( $this, 'maybe_hide_announcement' ), 10, 2 );
		add_filter( 'render_block_woocommerce/mini-cart', array( $this, 'label_cart' ) );
		add_filter( 'render_block_core/navigation-link', array( $this, 'mark_current' ), 10, 2 );
		add_filter( 'render_block_wub-shop/mega-menu', array( $this, 'mark_current' ), 10, 2 );
	}

	/**
	 * Give the mini-cart button a tooltip and, if missing, an accessible name.
	 *
	 * @param mixed $content Rendered block HTML.
	 */
	public function label_cart( mixed $content ): string {
		$content = is_string( $content ) ? $content : '';
		$tags    = new \WP_HTML_Tag_Processor( $content );
		if ( $tags->next_tag( array( 'class_name' => 'wc-block-mini-cart__button' ) ) ) {
			$tags->set_attribute( 'title', __( 'Cart', 'wub-shop' ) );
			if ( null === $tags->get_attribute( 'aria-label' ) ) {
				$tags->set_attribute( 'aria-label', __( 'Cart', 'wub-shop' ) );
			}
		}
		return $tags->get_updated_html();
	}

	/**
	 * Mark the navigation item for the current page (Shop, categories, Cart...).
	 *
	 * Core only does this for post-type links, so WooCommerce archives, product
	 * pages and sorted shop links need help.
	 *
	 * @param mixed                $content Rendered block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function mark_current( mixed $content, array $block ): string {
		$content = is_string( $content ) ? $content : '';
		$attrs   = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
		$url     = is_string( $attrs['url'] ?? null ) ? $attrs['url'] : '';

		if ( '' === $content || '' === $url || ! function_exists( 'is_shop' ) || ! self::is_current_item( $attrs, $url ) ) {
			return $content;
		}

		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( $tags->next_tag( array( 'tag_name' => 'li' ) ) ) {
			$tags->add_class( 'current-menu-item' );
		}
		if ( $tags->next_tag( array( 'tag_name' => 'a' ) ) ) {
			$tags->set_attribute( 'aria-current', 'page' );
		}
		return $tags->get_updated_html();
	}

	/**
	 * Whether a navigation item points at the page being viewed.
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 * @param string               $url   Item URL.
	 */
	private static function is_current_item( array $attrs, string $url ): bool {
		if ( 'product_cat' === ( $attrs['type'] ?? '' ) && isset( $attrs['id'] ) ) {
			return is_product_category() && (int) get_queried_object_id() === (int) $attrs['id'];
		}

		$parts = wp_parse_url( $url );
		$shop  = (string) wp_parse_url( (string) wc_get_page_permalink( 'shop' ), PHP_URL_PATH );
		$path  = untrailingslashit( (string) ( $parts['path'] ?? '' ) );
		$query = array();
		parse_str( (string) ( $parts['query'] ?? '' ), $query );
		$orderby = isset( $query['orderby'] ) ? sanitize_key( (string) $query['orderby'] ) : '';
		$current = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display state.

		if ( '' !== $shop && untrailingslashit( $shop ) === $path ) {
			if ( '' !== $orderby ) {
				return is_shop() && $current === $orderby;
			}
			// Plain "Shop" stays active for the unsorted archive and product pages.
			return ( is_shop() && ! in_array( $current, array( 'date', 'popularity' ), true ) ) || is_product();
		}

		$request = untrailingslashit( (string) wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ) );
		return '' !== $path && $path === $request;
	}

	/**
	 * Add the sticky header class.
	 *
	 * @param mixed $classes Body classes.
	 * @return list<string>
	 */
	public function body_class( mixed $classes ): array {
		$classes = is_array( $classes ) ? array_values( array_filter( $classes, 'is_string' ) ) : array();

		if ( true === apply_filters( 'wub_shop_sticky_header', true ) ) {
			$classes[] = 'has-sticky-header';
		}
		return $classes;
	}

	/**
	 * Drop the announcement bar output when it has no text.
	 *
	 * @param mixed                $content Rendered block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function maybe_hide_announcement( mixed $content, array $block ): string {
		$content = is_string( $content ) ? $content : '';
		$slug    = $block['attrs']['slug'] ?? '';

		return 'announcement-bar' === $slug && self::is_blank( $content ) ? '' : $content;
	}

	/**
	 * Whether markup contains no visible text.
	 *
	 * @param string $html Markup.
	 */
	public static function is_blank( string $html ): bool {
		return '' === trim( html_entity_decode( (string) preg_replace( '/<[^>]*>/', '', $html ), ENT_QUOTES | ENT_HTML5 ), " \t\n\r\0\x0B\xC2\xA0" );
	}
}
