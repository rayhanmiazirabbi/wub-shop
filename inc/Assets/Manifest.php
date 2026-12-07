<?php
/**
 * Reads `*.asset.php` files produced by `@wordpress/scripts`.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Assets;

/**
 * Resolves dependencies and a content-hash version for a built entry.
 * Missing manifests fall back to no dependencies and the theme version,
 * so an unbuilt checkout still loads without fatal errors.
 */
final class Manifest {

	/**
	 * Lookups already resolved this request.
	 *
	 * @var array<string, array{dependencies: list<string|array<string, string>>, version: string}>
	 */
	private array $cache = array();

	/**
	 * Constructor.
	 *
	 * @param string $build_dir        Absolute path to the build output directory.
	 * @param string $fallback_version Version used when no manifest exists.
	 */
	public function __construct(
		private readonly string $build_dir,
		private readonly string $fallback_version
	) {}

	/**
	 * Get dependencies and version for an entry name (e.g. `navigation`).
	 *
	 * @param string $entry Entry name relative to the build dir, without extension.
	 * @return array{dependencies: list<string|array<string, string>>, version: string}
	 */
	public function get( string $entry ): array {
		if ( isset( $this->cache[ $entry ] ) ) {
			return $this->cache[ $entry ];
		}

		$result = array(
			'dependencies' => array(),
			'version'      => $this->fallback_version,
		);

		$file = rtrim( $this->build_dir, '/\\' ) . '/' . $entry . '.asset.php';
		if ( is_readable( $file ) ) {
			$data = require $file;
			if ( is_array( $data ) ) {
				if ( isset( $data['dependencies'] ) && is_array( $data['dependencies'] ) ) {
					$result['dependencies'] = array_values(
						array_filter(
							$data['dependencies'],
							static fn( mixed $dep ): bool => is_string( $dep ) || is_array( $dep )
						)
					);
				}
				if ( isset( $data['version'] ) && is_string( $data['version'] ) && '' !== $data['version'] ) {
					$result['version'] = $data['version'];
				}
			}
		}

		$this->cache[ $entry ] = $result;
		return $result;
	}
}
