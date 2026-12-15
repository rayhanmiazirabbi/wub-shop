<?php
/**
 * Theme options schema and sanitisation tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use WubShop\Core\Options;

final class OptionsTest extends TestCase {

	public function test_empty_input_yields_defaults(): void {
		$this->assertSame( Options::defaults(), Options::sanitize( array() ) );
		$this->assertSame( Options::defaults(), Options::sanitize( 'garbage' ) );
	}

	public function test_every_option_has_a_default_and_valid_type(): void {
		foreach ( Options::schema() as $fields ) {
			foreach ( $fields as $field ) {
				$this->assertContains( $field['type'], array( 'boolean', 'string', 'integer' ) );
				$this->assertArrayHasKey( 'default', $field );
				if ( isset( $field['enum'] ) ) {
					$this->assertContains( $field['default'], $field['enum'] );
				}
			}
		}
	}

	public function test_chat_number_must_be_international_digits(): void {
		foreach ( array( '+8801712345678', '12025550123', '123', '0', '1234567?text=x', '1234567890123456' ) as $i => $number ) {
			$options = Options::sanitize( array( 'integrations' => array( 'whatsapp' => $number ) ) );
			$this->assertSame( $i < 2 ? $number : '', $options['integrations']['whatsapp'] );
		}
	}

	public function test_enum_rejects_unknown_values(): void {
		$result = Options::sanitize( array( 'header' => array( 'sticky' => 'reveal-or-else' ) ) );
		$this->assertSame( 'always', $result['header']['sticky'] );

		$result = Options::sanitize( array( 'header' => array( 'sticky' => ' off ' ) ) );
		$this->assertSame( 'off', $result['header']['sticky'] );
	}

	public function test_booleans_are_coerced(): void {
		$result = Options::sanitize( array( 'performance' => array( 'remove_emoji' => '0', 'view_transitions' => 'nonsense' ) ) );

		$this->assertFalse( $result['performance']['remove_emoji'] );
		$this->assertTrue( $result['performance']['view_transitions'] );
	}

	public function test_integers_are_clamped_and_validated(): void {
		$this->assertSame( 2000, Options::sanitize( array( 'general' => array( 'content_width' => '99999' ) ) )['general']['content_width'] );
		$this->assertSame( 0, Options::sanitize( array( 'general' => array( 'content_width' => -5 ) ) )['general']['content_width'] );
		$this->assertSame( 0, Options::sanitize( array( 'general' => array( 'content_width' => 'wide' ) ) )['general']['content_width'] );
		$this->assertSame( 960, Options::sanitize( array( 'general' => array( 'content_width' => '960' ) ) )['general']['content_width'] );
	}

	public function test_unknown_keys_and_groups_are_dropped(): void {
		$result = Options::sanitize( array( 'evil' => array( 'x' => 1 ), 'header' => array( 'nope' => 1 ) ) );

		$this->assertSame( Options::defaults(), $result );
	}

	public function test_lookup_reads_dotted_paths(): void {
		$this->assertSame( 'always', Options::lookup( Options::defaults(), 'header.sticky' ) );
		$this->assertNull( Options::lookup( Options::defaults(), 'header.missing' ) );
		$this->assertNull( Options::lookup( Options::defaults(), 'header' ) );
	}

	public function test_rest_schema_mirrors_schema(): void {
		$schema = Options::rest_schema();

		$this->assertSame( 'object', $schema['type'] );
		$this->assertSame( array( 'off', 'always' ), $schema['properties']['header']['properties']['sticky']['enum'] );
		$this->assertSame( 2000, $schema['properties']['general']['properties']['content_width']['maximum'] );
	}

	public function test_existing_options_gain_commerce_defaults(): void {
		$result = Options::sanitize( array( 'header' => array( 'sticky' => 'off' ) ) );
		$this->assertSame( 'off', $result['header']['sticky'] );
		$this->assertSame( 'grid', $result['shop']['view'] );
		$this->assertSame( 'numbered', $result['shop']['pagination'] );
		$this->assertTrue( $result['product']['gallery_zoom'] );
		$this->assertSame( 'two-column', $result['checkout']['layout'] );
	}

	public function test_gallery_layout_accepts_only_known_layouts(): void {
		$this->assertSame( 'thumbs-below', Options::defaults()['product']['gallery_layout'] );
		$this->assertSame( 'thumbs-side', Options::sanitize( array( 'product' => array( 'gallery_layout' => 'thumbs-side' ) ) )['product']['gallery_layout'] );
		$this->assertSame( 'thumbs-below', Options::sanitize( array( 'product' => array( 'gallery_layout' => 'masonry' ) ) )['product']['gallery_layout'] );
	}

	public function test_pagination_accepts_only_known_modes(): void {
		$this->assertSame( 'load_more', Options::sanitize( array( 'shop' => array( 'pagination' => 'load_more' ) ) )['shop']['pagination'] );
		$this->assertSame( 'infinite', Options::sanitize( array( 'shop' => array( 'pagination' => 'infinite' ) ) )['shop']['pagination'] );
		$this->assertSame( 'numbered', Options::sanitize( array( 'shop' => array( 'pagination' => 'invalid' ) ) )['shop']['pagination'] );
	}

	public function test_card_glass_accepts_only_known_presets(): void {
		$this->assertSame( 'frosted', Options::sanitize( array( 'shop' => array( 'view' => 'list' ) ) )['shop']['card_glass'] );
		$this->assertSame( 'off', Options::sanitize( array( 'shop' => array( 'card_glass' => 'off' ) ) )['shop']['card_glass'] );
		$this->assertSame( 'subtle', Options::sanitize( array( 'shop' => array( 'card_glass' => 'subtle' ) ) )['shop']['card_glass'] );
		$this->assertSame( 'frosted', Options::sanitize( array( 'shop' => array( 'card_glass' => 'unknown' ) ) )['shop']['card_glass'] );
		$this->assertSame( array( 'off', 'subtle', 'frosted' ), Options::rest_schema()['properties']['shop']['properties']['card_glass']['enum'] );
	}
}
