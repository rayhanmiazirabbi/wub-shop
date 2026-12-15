<?php
/**
 * Header and footer variants, including per-context headers.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;

/**
 * The `header` and `footer` template parts each have variants stored as their
 * own parts (`header-centered`, `footer-minimal`, ...), so every variant stays
 * editable in the Site Editor. The variant chosen in theme options replaces the
 * part when the template renders; templates keep referencing `header` and
 * `footer`. A separate front page header can be chosen (conditional header).
 */
final class Variants {

	/**
	 * Available variants per template part area. `default` uses the plain part.
	 */
	public const VARIANTS = array(
		'header' => array( 'default', 'centered', 'minimal' ),
		'footer' => array( 'default', 'minimal' ),
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'render_block_data', array( $this, 'swap_part' ) );
	}

	/**
	 * Point `header` / `footer` template part blocks at the chosen variant.
	 *
	 * @param mixed $block Parsed block.
	 * @return mixed
	 */
	public function swap_part( mixed $block ): mixed {
		if ( ! is_array( $block ) || 'core/template-part' !== ( $block['blockName'] ?? '' ) || ! is_array( $block['attrs'] ?? null ) ) {
			return $block;
		}

		$slug = $block['attrs']['slug'] ?? '';
		if ( ! is_string( $slug ) || ! isset( self::VARIANTS[ $slug ] ) ) {
			return $block;
		}
		if ( isset( $block['attrs']['theme'] ) && get_stylesheet() !== $block['attrs']['theme'] ) {
			return $block;
		}

		$configured = (string) Options::get( $slug . '.variant' );
		$front      = 'header' === $slug ? (string) Options::get( 'header.front_variant' ) : 'inherit';
		$variant    = self::resolve( $slug, $configured, $front, is_front_page() );

		$block['attrs']['slug'] = self::part_slug( $slug, $variant );
		return $block;
	}

	/**
	 * Pick the variant for this request.
	 *
	 * @param string $area       `header` or `footer`.
	 * @param string $configured Site-wide variant.
	 * @param string $front      Front page variant, or `inherit`.
	 * @param bool   $is_front   Whether this is the front page.
	 */
	public static function resolve( string $area, string $configured, string $front, bool $is_front ): string {
		$allowed = self::VARIANTS[ $area ] ?? array( 'default' );
		$chosen  = $is_front && 'inherit' !== $front ? $front : $configured;
		return in_array( $chosen, $allowed, true ) ? $chosen : 'default';
	}

	/**
	 * Template part slug for a variant.
	 *
	 * @param string $area    `header` or `footer`.
	 * @param string $variant Variant name.
	 */
	public static function part_slug( string $area, string $variant ): string {
		return 'default' === $variant ? $area : $area . '-' . $variant;
	}
}
