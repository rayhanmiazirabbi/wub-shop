<?php
/**
 * Product Categories list trimming tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use WubShop\WooCommerce\CategoryList;

final class CategoryListTest extends TestCase {

	public function test_flat_list_is_top_level_only(): void {
		$this->assertTrue( CategoryList::rules( array( 'isHierarchical' => false ), 15 )['top_level'] );
	}

	public function test_nested_and_children_only_lists_keep_every_level(): void {
		$this->assertFalse( CategoryList::rules( array(), 15 )['top_level'] );
		$this->assertFalse(
			CategoryList::rules(
				array(
					'isHierarchical'   => false,
					'showChildrenOnly' => true,
				),
				15
			)['top_level']
		);
	}

	public function test_apply_drops_uncategorized_and_sub_categories(): void {
		$terms = array(
			(object) array( 'term_id' => 15, 'parent' => 0 ),
			(object) array( 'term_id' => 20, 'parent' => 0 ),
			(object) array( 'term_id' => 21, 'parent' => 20 ),
			99,
		);

		$kept = CategoryList::apply( $terms, CategoryList::rules( array( 'isHierarchical' => false ), 15 ) );
		$this->assertSame( array( 1, 3 ), array_keys( $kept ) );

		$nested = CategoryList::apply( $terms, CategoryList::rules( array(), 15 ) );
		$this->assertSame( array( 1, 2, 3 ), array_keys( $nested ) );
	}
}
