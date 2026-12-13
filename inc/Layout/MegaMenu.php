<?php
/**
 * Mega menu: a Navigation block extension.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Assets\Manifest;
use WubShop\Core\Theme;

/**
 * Registers the `wub-shop/mega-menu` block and lets editors add it inside the
 * core Navigation block. Each mega menu shows the content of one template part
 * from the "Mega menu" area, so categories, products, images and promo banners
 * are ordinary blocks edited in the Site Editor.
 *
 * Without JavaScript the panel opens on hover and keyboard focus (CSS). The
 * `@wub-shop/mega-menu` module adds click toggling, Escape, outside-click and
 * `aria-expanded` state. It loads only on pages that render the block.
 */
final class MegaMenu {

	/**
	 * Block name.
	 */
	public const BLOCK = 'wub-shop/mega-menu';

	/**
	 * Template part area holding mega menu content.
	 */
	public const AREA = 'wub-mega-menu';

	/**
	 * Editor script handle.
	 */
	public const EDITOR_SCRIPT = 'wub-shop-mega-menu-editor';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'block_type_metadata', array( $this, 'allow_in_navigation' ) );
		add_filter( 'default_wp_template_part_areas', array( $this, 'add_area' ) );

		Theme::instance()->assets()->add_module( '@wub-shop/mega-menu', 'mega-menu' );
	}

	/**
	 * Register the editor script and the block type.
	 */
	public function register_block(): void {
		$asset = ( new Manifest( WUB_SHOP_DIR . '/assets/build', WUB_SHOP_VERSION ) )->get( 'mega-menu-editor' );
		wp_register_script(
			self::EDITOR_SCRIPT,
			get_theme_file_uri( 'assets/build/mega-menu-editor.js' ),
			array_values( array_filter( $asset['dependencies'], 'is_string' ) ),
			$asset['version'],
			true
		);
		wp_set_script_translations( self::EDITOR_SCRIPT, 'wub-shop' );

		register_block_type( WUB_SHOP_DIR . '/blocks/mega-menu' );
	}

	/**
	 * Add the mega menu to core/navigation's allowed inner blocks.
	 *
	 * @param mixed $metadata Block metadata from block.json.
	 * @return mixed
	 */
	public function allow_in_navigation( mixed $metadata ): mixed {
		if ( ! is_array( $metadata ) || 'core/navigation' !== ( $metadata['name'] ?? '' ) || ! isset( $metadata['allowedBlocks'] ) || ! is_array( $metadata['allowedBlocks'] ) ) {
			return $metadata;
		}
		if ( ! in_array( self::BLOCK, $metadata['allowedBlocks'], true ) ) {
			$metadata['allowedBlocks'][] = self::BLOCK;
		}
		return $metadata;
	}

	/**
	 * Add the "Mega menu" template part area.
	 *
	 * @param mixed $areas Area definitions.
	 * @return array<int|string, mixed>
	 */
	public function add_area( mixed $areas ): array {
		$areas = is_array( $areas ) ? $areas : array();

		$areas[] = array(
			'area'        => self::AREA,
			'label'       => _x( 'Mega menu', 'template part area', 'wub-shop' ),
			'description' => __( 'Content of a header mega menu panel: category lists, products, images or promotions.', 'wub-shop' ),
			'icon'        => 'header',
			'area_tag'    => 'div',
		);
		return $areas;
	}

	/**
	 * Normalise a template part slug from block attributes.
	 *
	 * @param mixed $slug Attribute value.
	 * @return string Slug, or '' when unusable.
	 */
	public static function part_slug( mixed $slug ): string {
		if ( ! is_string( $slug ) ) {
			return '';
		}
		$slug = strtolower( trim( $slug ) );
		return 1 === preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $slug ) ? $slug : '';
	}

	/**
	 * Whether rendered panel markup has anything a shopper can see.
	 *
	 * @param string $html Rendered template part.
	 */
	public static function has_content( string $html ): bool {
		return ! Header::is_blank( $html ) || 1 === preg_match( '/<(img|svg|picture|video|iframe)\b/i', $html );
	}

	/**
	 * Render a mega menu template part from the active theme.
	 *
	 * @param string $slug Template part slug.
	 */
	public static function render_part( string $slug ): string {
		$attrs = wp_json_encode(
			array(
				'slug'      => $slug,
				'theme'     => get_stylesheet(),
				'tagName'   => 'div',
				'className' => 'wub-mega-menu__content',
			)
		);
		return false === $attrs ? '' : do_blocks( '<!-- wp:template-part ' . $attrs . ' /-->' );
	}
}
