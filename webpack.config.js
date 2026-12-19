/**
 * Extends the WordPress Scripts config with the admin app and block editor entries. Front-end
 * modules still come from src/js via the default module config.
 */
const path = require( 'path' );
const defaults = require( '@wordpress/scripts/config/webpack.config' );

const [ scriptConfig, ...rest ] = Array.isArray( defaults )
	? defaults
	: [ defaults ];

const [ moduleConfig, ...others ] = rest;

/**
 * Add theme front-end modules to the module build's discovered entries.
 *
 * @return {Promise<Object>} Entry map.
 */
async function moduleEntries() {
	const found =
		typeof moduleConfig.entry === 'function'
			? await moduleConfig.entry()
			: moduleConfig.entry;
	return {
		...found,
		'load-more': path.resolve( __dirname, 'src/js/load-more.mjs' ),
		'video-facade': path.resolve( __dirname, 'src/js/video-facade.mjs' ),
		'mega-menu': path.resolve( __dirname, 'src/js/mega-menu.mjs' ),
		'dark-mode': path.resolve( __dirname, 'src/js/dark-mode.mjs' ),
		'login-modal': path.resolve( __dirname, 'src/js/login-modal.mjs' ),
		slider: path.resolve( __dirname, 'src/js/slider.mjs' ),
		scroller: path.resolve( __dirname, 'src/js/scroller.mjs' ),
		'product-tabs': path.resolve( __dirname, 'src/js/product-tabs.mjs' ),
		promo: path.resolve( __dirname, 'src/js/promo.mjs' ),
		'card-cart': path.resolve( __dirname, 'src/js/card-cart.mjs' ),
		'catalogue-busy': path.resolve(
			__dirname,
			'src/js/catalogue-busy.mjs'
		),
		'account-tabs': path.resolve( __dirname, 'src/js/account-tabs.mjs' ),
		'search-modal': path.resolve( __dirname, 'src/js/search-modal.mjs' ),
		'product-qty': path.resolve( __dirname, 'src/js/product-qty.mjs' ),
		'product-qa': path.resolve( __dirname, 'src/js/product-qa.mjs' ),
		'price-trim': path.resolve( __dirname, 'src/js/price-trim.mjs' ),
		popup: path.resolve( __dirname, 'src/js/popup.mjs' ),
		'recent-sales': path.resolve( __dirname, 'src/js/recent-sales.mjs' ),
		'product-share': path.resolve( __dirname, 'src/js/product-share.mjs' ),
		'mini-cart-close': path.resolve(
			__dirname,
			'src/js/mini-cart-close.mjs'
		),
		'product-excerpt': path.resolve(
			__dirname,
			'src/js/product-excerpt.mjs'
		),
		'checkout-trust': path.resolve(
			__dirname,
			'src/js/checkout-trust.mjs'
		),
		'blur-placeholder': path.resolve(
			__dirname,
			'src/js/blur-placeholder.mjs'
		),
		'variation-guard': path.resolve(
			__dirname,
			'src/js/variation-guard.mjs'
		),
	};
}

module.exports = [
	{
		...scriptConfig,
		entry: {
			'admin-options': path.resolve(
				__dirname,
				'src/admin/options/index.jsx'
			),
			'mega-menu-editor': path.resolve(
				__dirname,
				'src/blocks/mega-menu/index.jsx'
			),
			'visibility-editor': path.resolve(
				__dirname,
				'src/blocks/visibility/index.jsx'
			),
			'slider-editor': path.resolve(
				__dirname,
				'src/blocks/slider/index.jsx'
			),
			'commerce-editor': path.resolve(
				__dirname,
				'src/blocks/commerce/index.jsx'
			),
			'checkout-extras': path.resolve(
				__dirname,
				'src/checkout/index.jsx'
			),
		},
	},
	...( moduleConfig
		? [ { ...moduleConfig, entry: moduleEntries }, ...others ]
		: [] ),
];
