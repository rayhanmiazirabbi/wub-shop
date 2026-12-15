<?php
/**
 * Asset registration and conditional enqueueing.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Assets;

/**
 * Every theme asset is declared here once. All assets are registered on
 * `wp_enqueue_scripts`; only those whose condition passes for the current
 * request are enqueued. Assets with no condition are never auto-enqueued
 * (they stay registered for blocks or other code to pull in on demand).
 */
final class AssetManager {

	/**
	 * Declared script modules, keyed by module ID.
	 *
	 * @var array<string, array{entry: string, when: (callable(): bool)|null}>
	 */
	private array $modules = array();

	/**
	 * Declared stylesheets, keyed by handle.
	 *
	 * @var array<string, array{entry: string, deps: list<string>, when: (callable(): bool)|null}>
	 */
	private array $styles = array();

	/**
	 * Constructor.
	 *
	 * @param Manifest $manifest  Build manifest reader.
	 * @param string   $build_url Public URL of the build output directory.
	 */
	public function __construct(
		private readonly Manifest $manifest,
		private readonly string $build_url
	) {}

	/**
	 * Declare an ES module built from `src/js/<entry>`.
	 *
	 * @param string                    $id    Module ID, e.g. `@wub-shop/navigation`.
	 * @param string                    $entry Build entry name.
	 * @param (callable(): bool)|null   $when  Enqueue condition; null = register only.
	 */
	public function add_module( string $id, string $entry, ?callable $when = null ): self {
		$this->modules[ $id ] = array(
			'entry' => $entry,
			'when'  => $when,
		);
		return $this;
	}

	/**
	 * Declare a stylesheet from the build directory (`<entry>.css`).
	 *
	 * @param string                  $handle Style handle, e.g. `wub-shop-base`.
	 * @param string                  $entry  Build entry name.
	 * @param list<string>            $deps   Style dependencies.
	 * @param (callable(): bool)|null $when   Enqueue condition; null = register only.
	 */
	public function add_style( string $handle, string $entry, array $deps = array(), ?callable $when = null ): self {
		$this->styles[ $handle ] = array(
			'entry' => $entry,
			'deps'  => $deps,
			'when'  => $when,
		);
		return $this;
	}

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register all declared assets and enqueue the ones due this request.
	 */
	public function enqueue(): void {
		$base = rtrim( $this->build_url, '/' );

		foreach ( $this->modules as $id => $module ) {
			$asset = $this->manifest->get( $module['entry'] );
			wp_register_script_module( $id, $base . '/' . $module['entry'] . '.js', $asset['dependencies'], $asset['version'] );
		}

		foreach ( $this->styles as $handle => $style ) {
			$asset = $this->manifest->get( $style['entry'] );
			wp_register_style( $handle, $base . '/' . $style['entry'] . '.css', $style['deps'], $asset['version'] );
		}

		$due = $this->due();
		foreach ( $due['modules'] as $id ) {
			wp_enqueue_script_module( $id );
		}
		foreach ( $due['styles'] as $handle ) {
			wp_enqueue_style( $handle );
		}
	}

	/**
	 * Evaluate conditions and list the assets to enqueue.
	 *
	 * @return array{modules: list<string>, styles: list<string>}
	 */
	public function due(): array {
		return array(
			'modules' => self::passing( $this->modules ),
			'styles'  => self::passing( $this->styles ),
		);
	}

	/**
	 * Keys of the declarations whose condition returns true.
	 *
	 * @param array<string, array{when: (callable(): bool)|null}> $declared Declarations.
	 * @return list<string>
	 */
	private static function passing( array $declared ): array {
		$keys = array();
		foreach ( $declared as $key => $declaration ) {
			if ( null !== $declaration['when'] && true === ( $declaration['when'] )() ) {
				$keys[] = $key;
			}
		}
		return $keys;
	}

	/**
	 * Enqueue a plain stylesheet shipped in the theme (not built by webpack)
	 * on every front-end request and inside the block editor canvas, so the
	 * editor matches the front end. Versioned by file modification time.
	 *
	 * @param string $handle   Style handle.
	 * @param string $relative Theme-relative path, e.g. `assets/css/a11y.css`.
	 */
	public function enqueue_theme_file( string $handle, string $relative ): void {
		$enqueue = static function () use ( $handle, $relative ): void {
			$path = WUB_SHOP_DIR . '/' . $relative;
			if ( is_readable( $path ) ) {
				wp_enqueue_style( $handle, get_theme_file_uri( $relative ), array(), (string) filemtime( $path ) );
			}
		};

		// Front end: priority 20 keeps these after block styles in the cascade.
		add_action( 'wp_enqueue_scripts', $enqueue, 20 );

		// Editor: `enqueue_block_assets` styles are copied into the iframed canvas.
		add_action(
			'enqueue_block_assets',
			static function () use ( $enqueue ): void {
				if ( is_admin() ) {
					$enqueue();
				}
			},
			20
		);
	}
}
