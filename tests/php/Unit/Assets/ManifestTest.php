<?php
/**
 * Manifest reader tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Assets;

use PHPUnit\Framework\TestCase;
use WubShop\Assets\Manifest;

final class ManifestTest extends TestCase {

	private string $dir;

	protected function setUp(): void {
		$this->dir = sys_get_temp_dir() . '/wub-manifest-' . uniqid();
		mkdir( $this->dir );
	}

	protected function tearDown(): void {
		array_map( 'unlink', glob( $this->dir . '/*' ) ?: array() );
		rmdir( $this->dir );
	}

	public function test_missing_manifest_falls_back_to_theme_version(): void {
		$manifest = new Manifest( $this->dir, '1.2.3' );
		$this->assertSame(
			array(
				'dependencies' => array(),
				'version'      => '1.2.3',
			),
			$manifest->get( 'nope' )
		);
	}

	public function test_reads_dependencies_and_hash(): void {
		file_put_contents(
			$this->dir . '/nav.asset.php',
			"<?php return array( 'dependencies' => array( '@wordpress/interactivity', array( 'id' => '@wordpress/a11y', 'import' => 'dynamic' ), 42 ), 'version' => 'abc123' );"
		);
		$asset = ( new Manifest( $this->dir . '/', '1.0.0' ) )->get( 'nav' );

		$this->assertSame( 'abc123', $asset['version'] );
		$this->assertSame(
			array( '@wordpress/interactivity', array( 'id' => '@wordpress/a11y', 'import' => 'dynamic' ) ),
			$asset['dependencies']
		);
	}

	public function test_empty_version_falls_back(): void {
		file_put_contents( $this->dir . '/x.asset.php', "<?php return array( 'version' => '' );" );
		$this->assertSame( '9.9.9', ( new Manifest( $this->dir, '9.9.9' ) )->get( 'x' )['version'] );
	}
}
