<?php
/**
 * Starter sites: demo pages, categories and options.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Core;

/**
 * A starter is a JSON file in `starters/`. Importing one:
 *
 * - creates its pages as **drafts** from the block patterns (placeholder copy,
 *   nothing published until the owner has replaced it);
 * - creates its product categories (WooCommerce only);
 * - applies its theme options.
 *
 * Importing is idempotent: pages carry a meta key and are not created twice.
 * No products, prices, reviews or stock are invented; the fixture script in
 * `bin/` imports sample products for development.
 */
final class Starters {

	/**
	 * Post meta marking an imported page: `<starter>/<page key>`.
	 */
	public const META = '_wub_shop_starter';

	/**
	 * Directory with starter definitions.
	 */
	public const DIR = 'starters';

	/**
	 * Validate and normalise a decoded definition.
	 *
	 * @param mixed $data Decoded JSON.
	 * @return array{slug: string, title: string, description: string, options: array<string, mixed>, categories: list<string>, pages: list<array{key: string, title: string, front: bool, patterns: list<string>}>}|null
	 */
	public static function validate( mixed $data ): ?array {
		if ( ! is_array( $data ) ) {
			return null;
		}

		$slug  = $data['slug'] ?? null;
		$title = $data['title'] ?? null;
		if ( ! is_string( $slug ) || 1 !== preg_match( '/^[a-z0-9-]+$/', $slug ) || ! is_string( $title ) || '' === trim( $title ) ) {
			return null;
		}

		$pages = array();
		foreach ( is_array( $data['pages'] ?? null ) ? $data['pages'] : array() as $page ) {
			if ( ! is_array( $page ) || ! is_string( $page['key'] ?? null ) || 1 !== preg_match( '/^[a-z0-9-]+$/', $page['key'] ) || ! is_string( $page['title'] ?? null ) ) {
				continue;
			}
			$patterns = array_values(
				array_filter(
					is_array( $page['patterns'] ?? null ) ? $page['patterns'] : array(),
					static fn( mixed $p ): bool => is_string( $p ) && 1 === preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $p )
				)
			);
			if ( array() === $patterns ) {
				continue;
			}
			$pages[] = array(
				'key'      => $page['key'],
				'title'    => trim( $page['title'] ),
				'front'    => true === ( $page['front'] ?? false ),
				'patterns' => $patterns,
			);
		}

		if ( array() === $pages ) {
			return null;
		}

		return array(
			'slug'        => $slug,
			'title'       => trim( $title ),
			'description' => is_string( $data['description'] ?? null ) ? $data['description'] : '',
			'options'     => is_array( $data['options'] ?? null ) ? $data['options'] : array(),
			'categories'  => array_values( array_filter( is_array( $data['categories'] ?? null ) ? $data['categories'] : array(), static fn( mixed $c ): bool => is_string( $c ) && '' !== trim( $c ) ) ),
			'pages'       => $pages,
		);
	}

	/**
	 * Merge a starter's option overrides over the current options, validated.
	 *
	 * @param mixed                $current   Stored options.
	 * @param array<string, mixed> $overrides Starter options.
	 * @return array<string, array<string, bool|int|string>>
	 */
	public static function merge_options( mixed $current, array $overrides ): array {
		$base = Options::sanitize( $current );
		foreach ( $overrides as $group => $values ) {
			if ( is_array( $values ) && isset( $base[ $group ] ) ) {
				$base[ $group ] = array_merge( $base[ $group ], $values );
			}
		}
		return Options::sanitize( $base );
	}

	/**
	 * Meta value identifying a page.
	 *
	 * @param string $starter Starter slug.
	 * @param string $key     Page key.
	 */
	public static function page_id( string $starter, string $key ): string {
		return $starter . '/' . $key;
	}

	/**
	 * Starter definition files.
	 *
	 * @return list<string>
	 */
	private static function files(): array {
		$files = glob( WUB_SHOP_DIR . '/' . self::DIR . '/*.json' );
		return false === $files ? array() : $files;
	}

	/**
	 * All valid starters found on disk.
	 *
	 * @return array<string, array<string, mixed>> Slug => definition.
	 */
	public static function all(): array {
		$found = array();
		foreach ( self::files() as $file ) {
			$json = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$def  = false === $json ? null : self::validate( json_decode( $json, true ) );
			if ( null !== $def ) {
				$found[ $def['slug'] ] = $def;
			}
		}
		ksort( $found );
		return $found;
	}

	/**
	 * Import a starter. Caller checks capabilities.
	 *
	 * @param string $slug Starter slug.
	 * @return array{created: list<array{key: string, id: int, edit: string}>, skipped: list<string>, categories: int}|null Null for an unknown starter.
	 */
	public static function import( string $slug ): ?array {
		$def = self::all()[ $slug ] ?? null;
		if ( null === $def ) {
			return null;
		}

		$result = array(
			'created'    => array(),
			'skipped'    => array(),
			'categories' => 0,
		);

		foreach ( $def['pages'] as $page ) {
			$marker = self::page_id( $slug, $page['key'] );
			$exists = get_posts(
				array(
					'post_type'      => 'page',
					'post_status'    => 'any',
					'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'     => $marker, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'fields'         => 'ids',
					'posts_per_page' => 1,
				)
			);
			if ( array() !== $exists ) {
				$result['skipped'][] = $page['key'];
				continue;
			}

			$content = '';
			foreach ( $page['patterns'] as $pattern ) {
				$content .= self::pattern_content( $pattern ) . "\n\n";
			}

			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $page['title'],
					'post_content' => trim( $content ),
					'meta_input'   => array( self::META => $marker ),
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				$result['created'][] = array(
					'key'  => $page['key'],
					'id'   => $id,
					'edit' => (string) get_edit_post_link( $id, 'raw' ),
				);
			}
		}

		if ( taxonomy_exists( 'product_cat' ) ) {
			foreach ( $def['categories'] as $name ) {
				if ( ! term_exists( $name, 'product_cat' ) && ! is_wp_error( wp_insert_term( $name, 'product_cat' ) ) ) {
					++$result['categories'];
				}
			}
		}

		if ( array() !== $def['options'] ) {
			update_option( Options::NAME, self::merge_options( get_option( Options::NAME, array() ), $def['options'] ) );
		}

		return $result;
	}

	/**
	 * Block markup of a registered pattern.
	 *
	 * @param string $slug Pattern slug.
	 */
	private static function pattern_content( string $slug ): string {
		$pattern = \WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );
		if ( ! is_array( $pattern ) ) {
			return '';
		}
		if ( isset( $pattern['content'] ) && is_string( $pattern['content'] ) && '' !== $pattern['content'] ) {
			return $pattern['content'];
		}
		if ( isset( $pattern['filePath'] ) && is_string( $pattern['filePath'] ) && is_readable( $pattern['filePath'] ) ) {
			ob_start();
			include $pattern['filePath'];
			return (string) ob_get_clean();
		}
		return '';
	}
}
