<?php
/**
 * Switcher integration detection tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Integrations;

use PHPUnit\Framework\TestCase;
use WubShop\Integrations\Switchers;

final class SwitchersTest extends TestCase {

	public function test_check_parses_kind_and_name(): void {
		$seen   = array();
		$exists = static function ( string $kind, string $name ) use ( &$seen ): bool {
			$seen[] = $kind . ':' . $name;
			return true;
		};

		$this->assertTrue( Switchers::check_passes( 'class:WOOCS', $exists ) );
		$this->assertSame( array( 'class:WOOCS' ), $seen );
		$this->assertFalse( Switchers::check_passes( 'garbage', $exists ) );
	}

	public function test_detects_first_active_plugin(): void {
		$only = static fn( string $wanted ): \Closure => static fn( string $kind, string $name ): bool => $kind . ':' . $name === $wanted;

		$this->assertSame( 'polylang', Switchers::detect( 'language', $only( 'function:pll_the_languages' ) )['id'] );
		$this->assertSame( 'aelia', Switchers::detect( 'currency', $only( 'class:WC_Aelia_CurrencySwitcher' ) )['id'] );
		$this->assertNull( Switchers::detect( 'language', static fn(): bool => false ) );
		$this->assertNull( Switchers::detect( 'unknown', static fn(): bool => true ) );
	}

	public function test_every_plugin_has_a_label_check_and_renderer(): void {
		foreach ( Switchers::PLUGINS as $plugins ) {
			foreach ( $plugins as $plugin ) {
				$this->assertNotSame( '', $plugin['label'] );
				$this->assertMatchesRegularExpression( '/^(function|class|constant):\w+$/', $plugin['check'] );
				$this->assertMatchesRegularExpression( '/^(polylang|wpml|shortcode:[\w-]+)$/', $plugin['render'] );
			}
		}
	}
}
