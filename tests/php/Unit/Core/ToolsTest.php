<?php
/**
 * Options tools tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use WubShop\Core\Options;
use WubShop\Core\Tools;

final class ToolsTest extends TestCase {

	public function test_export_then_import_round_trips(): void {
		$options = Options::sanitize( array( 'header' => array( 'variant' => 'centered' ) ) );
		$parsed  = Tools::parse_import( Tools::export( $options, '1.0.0' ) );

		$this->assertSame( $options, $parsed );
	}

	public function test_import_rejects_other_json(): void {
		$this->assertNull( Tools::parse_import( array( 'options' => array() ) ) );
		$this->assertNull( Tools::parse_import( array( 'format' => 'other', 'options' => array() ) ) );
		$this->assertNull( Tools::parse_import( array( 'format' => Tools::FORMAT, 'options' => 'x' ) ) );
		$this->assertNull( Tools::parse_import( 'string' ) );
	}

	public function test_import_sanitises_values(): void {
		$parsed = Tools::parse_import(
			array(
				'format'  => Tools::FORMAT,
				'options' => array(
					'header' => array( 'variant' => '<script>', 'unknown' => 1 ),
					'evil'   => array( 'x' => 1 ),
				),
			)
		);

		$this->assertSame( 'default', $parsed['header']['variant'] );
		$this->assertArrayNotHasKey( 'evil', $parsed );
		$this->assertArrayNotHasKey( 'unknown', $parsed['header'] );
	}

	public function test_status_rows_skip_empty_facts(): void {
		$rows = Tools::status_rows( array( 'theme' => '1.0.0', 'woocommerce' => '', 'php' => '8.2.0' ) );

		$this->assertSame( array( 'theme', 'php' ), array_column( $rows, 'key' ) );
	}
}
