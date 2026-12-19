<?php
/**
 * Blog presentation options.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Options;

/**
 * Applies the Blog options: list or grid layout (body class read by
 * `core-post-template.css`), excerpt length, and which post details the post
 * list shows. Details are blocks tagged with a `wub-meta-*` class in the
 * `post-list` template part; switching one off removes its markup.
 */
final class Blog {

	/**
	 * Marker class => option key.
	 */
	public const DETAILS = array(
		'wub-meta-excerpt'    => 'show_excerpt',
		'wub-meta-date'       => 'show_date',
		'wub-meta-author'     => 'show_author',
		'wub-meta-categories' => 'show_categories',
	);

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'excerpt_length', array( $this, 'excerpt_length' ), 5 );
		add_filter( 'render_block', array( $this, 'filter_detail' ), 10, 2 );
	}

	/**
	 * Add `wub-blog-grid` / `wub-blog-list`.
	 *
	 * @param mixed $classes Body classes.
	 * @return list<string>
	 */
	public function body_class( mixed $classes ): array {
		$classes = is_array( $classes ) ? array_values( array_filter( $classes, 'is_string' ) ) : array();
		if ( ! is_singular() ) {
			$classes[] = 'grid' === Options::get( 'blog.layout' ) ? 'wub-blog-grid' : 'wub-blog-list';
		}
		return $classes;
	}

	/**
	 * Excerpt length in words.
	 *
	 * @param mixed $length Current length.
	 */
	public function excerpt_length( mixed $length ): int {
		$option = (int) Options::get( 'blog.excerpt_length' );
		return $option > 0 ? $option : ( is_int( $length ) ? $length : 55 );
	}

	/**
	 * Drop a post detail block when its option is off.
	 *
	 * @param mixed                $content Rendered block.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function filter_detail( mixed $content, array $block ): string {
		$content = is_string( $content ) ? $content : '';
		$class   = $block['attrs']['className'] ?? '';

		if ( '' === $content || ! is_string( $class ) ) {
			return $content;
		}

		// The card image only belongs to the grid layout.
		if ( str_contains( ' ' . $class . ' ', ' wub-card-image ' ) && 'grid' !== Options::get( 'blog.layout' ) ) {
			return '';
		}

		$key = self::detail_key( $class );
		return null !== $key && ! Options::get( 'blog.' . $key ) ? '' : $content;
	}

	/**
	 * Option key for a block's class list, or null when it is not a post detail.
	 *
	 * @param string $class_list Space separated classes.
	 */
	public static function detail_key( string $class_list ): ?string {
		foreach ( (array) preg_split( '/\s+/', trim( $class_list ) ) as $class_name ) {
			if ( isset( self::DETAILS[ $class_name ] ) ) {
				return self::DETAILS[ $class_name ];
			}
		}
		return null;
	}
}
