<?php
/**
 * Breadcrumb provider tests.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use WubShop\Layout\Breadcrumbs;

final class BreadcrumbsTest extends TestCase {

	public function test_off_hides_breadcrumbs_even_with_seo_plugins(): void {
		$this->assertSame( 'off', Breadcrumbs::provider( 'off', true, true ) );
	}

	public function test_auto_prefers_enabled_seo_plugin(): void {
		$this->assertSame( 'yoast', Breadcrumbs::provider( 'auto', true, true ) );
		$this->assertSame( 'rankmath', Breadcrumbs::provider( 'auto', false, true ) );
		$this->assertSame( 'woocommerce', Breadcrumbs::provider( 'auto', false, false ) );
	}

	public function test_woocommerce_mode_ignores_seo_plugins(): void {
		$this->assertSame( 'woocommerce', Breadcrumbs::provider( 'woocommerce', true, true ) );
	}
}
