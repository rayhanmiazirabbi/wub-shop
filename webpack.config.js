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
		},
	},
	...( moduleConfig
		? [ { ...moduleConfig, entry: moduleEntries }, ...others ]
		: [] ),
];
