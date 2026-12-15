<?php
/**
 * One price format everywhere.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\WooCommerce;

use WubShop\Core\Theme;

/**
 * Shows whole amounts without decimals ("1,100৳", never "1,100.00৳") and keeps
 * real decimals when there are any ("1,100.50৳"). Nothing is rounded: only a
 * decimal part that is all zeros is dropped.
 *
 * - Server rendered prices: `woocommerce_price_trim_zeros`.
 * - Currency symbol: some symbols (the Bangladeshi taka among them) ship with
 *   a trailing no-break space, which leaves a stray gap before text that
 *   follows the price ("Save 210৳ (12%)"). The symbol is trimmed; spacing comes
 *   from the store's currency position setting.
 * - Block prices (Cart block, Mini-Cart drawer) are formatted in the browser
 *   from the Store API currency data, so a small module trims the same zero
 *   decimals there.
 */
final class PriceFormat {

	/**
	 * Script module that trims zero decimals in block-rendered prices.
	 */
	public const MODULE = '@wub-shop/price-trim';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'woocommerce_price_trim_zeros', '__return_true' );
		add_filter( 'woocommerce_currency_symbol', array( self::class, 'clean_symbol' ) );
		add_filter( 'script_module_data_' . self::MODULE, array( $this, 'module_data' ) );

		Theme::instance()->assets()->add_module( self::MODULE, 'price-trim', static fn(): bool => ! is_admin() && 0 < wc_get_price_decimals() );
	}

	/**
	 * Strip no-break spaces (entity or character) from either end of a currency symbol.
	 *
	 * @param mixed $symbol Currency symbol, possibly containing HTML entities.
	 * @return mixed
	 */
	public static function clean_symbol( mixed $symbol ): mixed {
		if ( ! is_string( $symbol ) || '' === $symbol ) {
			return $symbol;
		}
		$clean = trim( str_replace( array( '&nbsp;', '&#160;', '&#xA0;', "\u{00A0}" ), ' ', $symbol ) );
		return '' === $clean ? $symbol : $clean;
	}

	/**
	 * Drop a decimal part that is all zeros from a formatted amount.
	 *
	 * Mirrors the browser module; used for plain-text labels.
	 *
	 * @param string $amount        Formatted amount, e.g. "1,100.00".
	 * @param string $decimal_sep   Decimal separator.
	 */
	public static function trim_zero_decimals( string $amount, string $decimal_sep = '.' ): string {
		return (string) preg_replace( '/(\d)' . preg_quote( $decimal_sep, '/' ) . '0+(?!\d)/u', '$1', $amount );
	}

	/**
	 * Settings for the browser module.
	 *
	 * @return array<string, mixed>
	 */
	public function module_data(): array {
		return array(
			'decimal' => wc_get_price_decimal_separator(),
		);
	}
}
