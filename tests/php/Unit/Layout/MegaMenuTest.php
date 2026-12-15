<?php
/**
 * Mega menu helper tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\MegaMenu;

final class MegaMenuTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../..';

	public function test_part_slug_accepts_template_part_slugs(): void {
		$this->assertSame( 'mega-menu-shop', MegaMenu::part_slug( 'mega-menu-shop' ) );
		$this->assertSame( 'menu_2', MegaMenu::part_slug( ' Menu_2 ' ) );
	}

	public function test_part_slug_rejects_unusable_values(): void {
		$this->assertSame( '', MegaMenu::part_slug( '' ) );
		$this->assertSame( '', MegaMenu::part_slug( '../header' ) );
		$this->assertSame( '', MegaMenu::part_slug( 'a b' ) );
		$this->assertSame( '', MegaMenu::part_slug( array( 'x' ) ) );
		$this->assertSame( '', MegaMenu::part_slug( 5 ) );
	}

	public function test_panel_content_detection(): void {
		$this->assertFalse( MegaMenu::has_content( '' ) );
		$this->assertFalse( MegaMenu::has_content( '<div class="wub-mega-menu__content"><div class="wp-block-columns"></div></div>' ) );
		$this->assertTrue( MegaMenu::has_content( '<div><a href="/shop">Shop</a></div>' ) );
		$this->assertTrue( MegaMenu::has_content( '<figure><img src="banner.webp" alt=""></figure>' ) );
	}

	public function test_navigation_allows_the_block_once(): void {
		$menu     = new MegaMenu();
		$metadata = array(
			'name'          => 'core/navigation',
			'allowedBlocks' => array( 'core/navigation-link' ),
		);

		$once  = $menu->allow_in_navigation( $metadata );
		$twice = $menu->allow_in_navigation( $once );

		$this->assertSame( array( 'core/navigation-link', MegaMenu::BLOCK ), $twice['allowedBlocks'] );
	}

	public function test_other_blocks_are_left_alone(): void {
		$metadata = array(
			'name'          => 'core/group',
			'allowedBlocks' => array( 'core/paragraph' ),
		);

		$this->assertSame( $metadata, ( new MegaMenu() )->allow_in_navigation( $metadata ) );
		$this->assertSame( 'x', ( new MegaMenu() )->allow_in_navigation( 'x' ) );
	}

	public function test_block_metadata_matches_service(): void {
		$data = json_decode( (string) file_get_contents( self::ROOT . '/blocks/mega-menu/block.json' ), true );

		$this->assertIsArray( $data );
		$this->assertSame( MegaMenu::BLOCK, $data['name'] );
		$this->assertSame( MegaMenu::EDITOR_SCRIPT, $data['editorScript'] );
		$this->assertSame( array( 'core/navigation' ), $data['parent'] );
		$this->assertFileExists( self::ROOT . '/blocks/mega-menu/render.php' );
		$this->assertFileExists( self::ROOT . '/blocks/mega-menu/style.css' );
	}
}
