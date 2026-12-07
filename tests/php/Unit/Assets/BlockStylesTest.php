<?php
/**
 * Block stylesheet naming tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Assets;

use PHPUnit\Framework\TestCase;
use WubShop\Assets\BlockStyles;

final class BlockStylesTest extends TestCase {

	public function test_maps_file_name_to_block_name(): void {
		$this->assertSame( 'core/button', BlockStyles::block_name( 'core-button.css' ) );
		$this->assertSame( 'core/post-title', BlockStyles::block_name( 'core-post-title.css' ) );
		$this->assertSame( 'woocommerce/product-button', BlockStyles::block_name( 'woocommerce-product-button.css' ) );
	}

	public function test_rejects_names_without_namespace(): void {
		$this->assertNull( BlockStyles::block_name( 'button.css' ) );
		$this->assertNull( BlockStyles::block_name( 'Core-Button.css' ) );
		$this->assertNull( BlockStyles::block_name( 'core-button.scss' ) );
	}
}
