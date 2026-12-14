<?php
/**
 * Keeps flat Product Categories lists short.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

/**
 * The `woocommerce/product-categories` block has no filter of its own. While
 * it renders, this filters the `product_cat` terms its query returns:
 *
 * - the default "Uncategorized" category is always left out;
 * - a flat list (`isHierarchical: false`) shows top-level categories only,
 *   instead of every sub-category flattened into one long list.
 *
 * Lists that show children of the current category, or the nested
 * (hierarchical) view, keep every level. Terms are removed from the results
 * rather than the SQL query, so padded counts still include sub-categories.
 * Applies to the footer and mega menu even after they are edited in the
 * Site Editor.
 */
final class CategoryList {

	/**
	 * Block name.
	 */
	public const BLOCK = 'woocommerce/product-categories';

	/**
	 * Rules for the block being rendered, or null when no block is rendering.
	 *
	 * @var array{exclude: int, top_level: bool}|null
	 */
	private ?array $rules = null;

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'render_block_data', array( $this, 'start' ) );
		add_filter( 'render_block_' . self::BLOCK, array( $this, 'stop' ) );
		add_filter( 'get_terms', array( $this, 'narrow' ), 20, 2 );
	}

	/**
	 * Start narrowing when the block is about to render.
	 *
	 * @param mixed $parsed Parsed block.
	 * @return mixed
	 */
	public function start( mixed $parsed ): mixed {
		if ( is_array( $parsed ) && self::BLOCK === ( $parsed['blockName'] ?? null ) && ! is_admin() ) {
			$attrs       = is_array( $parsed['attrs'] ?? null ) ? $parsed['attrs'] : array();
			$this->rules = self::rules( $attrs, (int) get_option( 'default_product_cat', 0 ) );
		}
		return $parsed;
	}

	/**
	 * Stop narrowing once the block has rendered.
	 *
	 * @param mixed $content Block HTML.
	 * @return mixed
	 */
	public function stop( mixed $content ): mixed {
		$this->rules = null;
		return $content;
	}

	/**
	 * Filter the block's category query results.
	 *
	 * @param mixed $terms      Terms found.
	 * @param mixed $taxonomies Taxonomies queried.
	 * @return mixed
	 */
	public function narrow( mixed $terms, mixed $taxonomies ): mixed {
		if ( null === $this->rules || ! is_array( $terms ) || array( 'product_cat' ) !== array_values( (array) $taxonomies ) ) {
			return $terms;
		}
		return self::apply( $terms, $this->rules );
	}

	/**
	 * Rules for a block's attributes.
	 *
	 * @param array<mixed> $attrs         Block attributes (non-default values only).
	 * @param int          $uncategorized Default product category ID, 0 if none.
	 * @return array{exclude: int, top_level: bool}
	 */
	public static function rules( array $attrs, int $uncategorized ): array {
		return array(
			'exclude'   => max( 0, $uncategorized ),
			'top_level' => false === ( $attrs['isHierarchical'] ?? true ) && true !== ( $attrs['showChildrenOnly'] ?? false ),
		);
	}

	/**
	 * Drop the excluded category and, for top-level lists, sub-categories.
	 *
	 * Non-term values (e.g. IDs from a `fields` query) pass through untouched.
	 *
	 * @param array<mixed>                         $terms Terms found.
	 * @param array{exclude: int, top_level: bool} $rules Rules from rules().
	 * @return array<mixed>
	 */
	public static function apply( array $terms, array $rules ): array {
		return array_filter(
			$terms,
			static function ( mixed $term ) use ( $rules ): bool {
				if ( ! is_object( $term ) || ! isset( $term->term_id, $term->parent ) ) {
					return true;
				}
				if ( $rules['exclude'] > 0 && (int) $term->term_id === $rules['exclude'] ) {
					return false;
				}
				return ! $rules['top_level'] || 0 === (int) $term->parent;
			}
		);
	}
}
