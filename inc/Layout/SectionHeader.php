<?php
/**
 * Shared homepage section header markup.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

/**
 * Builds the block markup for a section header: optional eyebrow, an `h2`,
 * optional subtitle and an optional "View all" style link. Library patterns
 * use it so every homepage section lines up the same way.
 *
 * Pure PHP (no WordPress calls) so it can be unit tested; callers pass
 * already-translated plain text and this class escapes it.
 */
final class SectionHeader {

	/**
	 * Block markup for a section header.
	 *
	 * `heading` is required plain text. `url` and `link_text` must both be set
	 * for the link to show. `align` is `left` (default, link on the right) or
	 * `center` (stacked, centred).
	 *
	 * @param array{eyebrow?: string, heading: string, subtitle?: string, url?: string, link_text?: string, align?: string} $args Header parts.
	 * @return string Block markup, or '' when the heading is empty.
	 */
	public static function markup( array $args ): string {
		$heading = trim( $args['heading'] );
		if ( '' === $heading ) {
			return '';
		}

		$center    = 'center' === ( $args['align'] ?? 'left' );
		$eyebrow   = trim( $args['eyebrow'] ?? '' );
		$subtitle  = trim( $args['subtitle'] ?? '' );
		$link_text = trim( $args['link_text'] ?? '' );
		$url       = self::safe_url( $args['url'] ?? '' );

		$inner = '';
		if ( '' !== $eyebrow ) {
			$inner .= self::paragraph( self::esc( $eyebrow ), $center, 'is-style-eyebrow' );
		}

		$inner .= self::open( 'heading', $center ? array( 'textAlign' => 'center' ) : array() )
			. '<h2 class="wp-block-heading' . ( $center ? ' has-text-align-center' : '' ) . '">' . self::esc( $heading ) . "</h2>\n"
			. "<!-- /wp:heading -->\n";

		if ( '' !== $subtitle ) {
			$inner .= self::paragraph( self::esc( $subtitle ), $center );
		}

		$link = '';
		if ( '' !== $url && '' !== $link_text ) {
			$link = self::paragraph( '<a href="' . self::esc( $url ) . '">' . self::esc( $link_text ) . '</a>', $center, 'wub-section-header__link' );
		}

		$text_layout = array(
			'type'        => 'flex',
			'orientation' => 'vertical',
		);
		if ( $center ) {
			$text_layout['justifyContent'] = 'center';
		}

		$outer_layout = $center
			? array(
				'type'           => 'flex',
				'orientation'    => 'vertical',
				'justifyContent' => 'center',
			)
			: array(
				'type'              => 'flex',
				'flexWrap'          => 'wrap',
				'justifyContent'    => 'space-between',
				'verticalAlignment' => 'bottom',
			);

		$text_group = self::open(
			'group',
			array(
				'style'  => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|20' ) ),
				'layout' => $text_layout,
			)
		)
			. "<div class=\"wp-block-group\">\n" . $inner . "</div>\n"
			. "<!-- /wp:group -->\n";

		return self::open(
			'group',
			array(
				'className' => 'wub-section-header',
				'style'     => array(
					'spacing' => array(
						'margin'   => array( 'bottom' => 'var:preset|spacing|50' ),
						'blockGap' => 'var:preset|spacing|40',
					),
				),
				'layout'    => $outer_layout,
			)
		)
			. '<div class="wp-block-group wub-section-header" style="margin-bottom:var(--wp--preset--spacing--50)">' . "\n"
			. $text_group
			. $link
			. "</div>\n"
			. "<!-- /wp:group -->\n";
	}

	/**
	 * Accept only http(s), root-relative and fragment URLs.
	 *
	 * @param string $url Candidate URL.
	 * @return string The URL, or '' when the scheme is not allowed.
	 */
	public static function safe_url( string $url ): string {
		$url = trim( $url );
		if ( 1 === preg_match( '#^(https?://|/(?!/)|\#)#i', $url ) ) {
			return $url;
		}
		return '';
	}

	/**
	 * Paragraph block markup.
	 *
	 * @param string $html      Escaped inner HTML.
	 * @param bool   $center    Centre the text.
	 * @param string $class_name Extra class, or ''.
	 */
	private static function paragraph( string $html, bool $center, string $class_name = '' ): string {
		$attrs   = array();
		$classes = array();
		if ( $center ) {
			$attrs['align'] = 'center';
			$classes[]      = 'has-text-align-center';
		}
		if ( '' !== $class_name ) {
			$attrs['className'] = $class_name;
			array_unshift( $classes, $class_name );
		}

		return self::open( 'paragraph', $attrs )
			. '<p' . ( array() === $classes ? '' : ' class="' . implode( ' ', $classes ) . '"' ) . '>' . $html . "</p>\n"
			. "<!-- /wp:paragraph -->\n";
	}

	/**
	 * Opening block comment.
	 *
	 * @param string               $name  Core block name without namespace.
	 * @param array<string, mixed> $attrs Block attributes.
	 */
	private static function open( string $name, array $attrs ): string {
		$json = array() === $attrs ? '' : ' ' . (string) json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- pure class, unit tested without WordPress; attrs are fixed values.
		return '<!-- wp:' . $name . $json . " -->\n";
	}

	/**
	 * Escape text for HTML content and attributes.
	 *
	 * @param string $text Raw text.
	 */
	private static function esc( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}
}
