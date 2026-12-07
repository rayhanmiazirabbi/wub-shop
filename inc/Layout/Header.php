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
