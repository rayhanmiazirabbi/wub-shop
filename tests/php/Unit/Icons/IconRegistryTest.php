<?php
/**
 * Icon registry tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Icons;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WubShop\Icons\IconRegistry;

final class IconRegistryTest extends TestCase {

	private const ICONS = __DIR__ . '/../../../../assets/icons';

	private string $override_dir;

	protected function setUp(): void {
		$this->override_dir = sys_get_temp_dir() . '/wub-icons-' . uniqid();
		mkdir( $this->override_dir );
	}

	protected function tearDown(): void {
		array_map( 'unlink', glob( $this->override_dir . '/*' ) ?: array() );
		rmdir( $this->override_dir );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function icon_files(): iterable {
		foreach ( glob( self::ICONS . '/*.svg' ) ?: array() as $file ) {
			yield basename( $file ) => array( $file );
		}
	}

	#[DataProvider( 'icon_files' )]
	public function test_shipped_icon_is_valid( string $file ): void {
		$svg = (string) file_get_contents( $file );
		$this->assertNotFalse( simplexml_load_string( $svg ), 'Not well-formed XML' );

		$icon = IconRegistry::parse( $svg );
		$this->assertNotNull( $icon );
		$this->assertSame( '0 0 24 24', $icon['view_box'] );
		$this->assertSame( 'currentColor', $icon['attrs']['stroke'] ?? null, 'Icons must inherit text colour' );
		$this->assertMatchesRegularExpression( '/^[a-z0-9]+(-[a-z0-9]+)*\.svg$/', basename( $file ) );
	}

	public function test_inline_mode_outputs_full_svg(): void {
		$html = ( new IconRegistry( array( self::ICONS ) ) )->render( 'bag' );

		$this->assertStringStartsWith( '<svg xmlns="http://www.w3.org/2000/svg" class="wub-icon wub-icon--bag"', $html );
		$this->assertStringContainsString( 'viewBox="0 0 24 24"', $html );
		$this->assertStringContainsString( 'stroke="currentColor"', $html );
		$this->assertStringContainsString( 'aria-hidden="true"', $html );
		$this->assertStringNotContainsString( '<use', $html );
	}

	public function test_sprite_mode_references_and_collects_used_icons_once(): void {
		$icons = new IconRegistry( array( self::ICONS ) );
		$icons->start_sprite();

		$first = $icons->render( 'search', array( 'size' => 20 ) );
		$icons->render( 'search' );
		$icons->render( 'bag' );

		$this->assertSame(
			'<svg class="wub-icon wub-icon--search" width="20" height="20" focusable="false" aria-hidden="true"><use href="#wub-icon-search"></use></svg>',
			$first
		);

		$sprite = $icons->sprite();
		$this->assertSame( 1, substr_count( $sprite, 'id="wub-icon-search"' ) );
		$this->assertSame( 1, substr_count( $sprite, 'id="wub-icon-bag"' ) );
		$this->assertSame( 2, substr_count( $sprite, '<symbol' ) );
		$this->assertNotFalse( simplexml_load_string( $sprite ) );

		// After the sprite is printed, icons inline again and nothing is re-collected.
		$this->assertStringNotContainsString( '<use', $icons->render( 'menu' ) );
		$this->assertSame( '', $icons->sprite() );
	}

	public function test_label_makes_icon_meaningful_and_is_escaped(): void {
		$html = ( new IconRegistry( array( self::ICONS ) ) )->render(
			'heart',
			array(
				'label' => 'Add "x" <b>',
				'class' => 'is-active',
			)
		);

		$this->assertStringContainsString( 'role="img" aria-label="Add &quot;x&quot; &lt;b&gt;"', $html );
		$this->assertStringContainsString( 'class="wub-icon wub-icon--heart is-active"', $html );
		$this->assertStringNotContainsString( 'aria-hidden', $html );
	}

	public function test_unknown_or_unsafe_names_render_nothing(): void {
		$icons = new IconRegistry( array( self::ICONS ) );
		foreach ( array( 'nope', '../functions', 'Bag', 'bag.svg', '' ) as $name ) {
			$this->assertSame( '', $icons->render( $name ), $name );
			$this->assertFalse( $icons->has( $name ) );
		}
	}

	public function test_earlier_directory_overrides_and_scriptable_svg_is_rejected(): void {
		file_put_contents( $this->override_dir . '/bag.svg', '<svg viewBox="0 0 16 16" stroke="currentColor"><path d="M1 1h14"/></svg>' );
		file_put_contents( $this->override_dir . '/evil.svg', '<svg viewBox="0 0 24 24"><path onload="alert(1)" d="M0 0"/></svg>' );
		$icons = new IconRegistry( array( $this->override_dir, self::ICONS ) );

		$this->assertStringContainsString( 'viewBox="0 0 16 16"', $icons->render( 'bag' ) );
		$this->assertStringContainsString( 'viewBox="0 0 24 24"', $icons->render( 'search' ) );
		$this->assertFalse( $icons->has( 'evil' ) );
	}
}
