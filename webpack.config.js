/**
 * Extends the WordPress Scripts config with the admin app entry. Front-end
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
		},
	},
	...( moduleConfig
		? [ { ...moduleConfig, entry: moduleEntries }, ...others ]
		: [] ),
];
