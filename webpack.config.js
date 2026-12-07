/**
 * Extends the WordPress Scripts config with the admin app entry. Front-end
 * modules still come from src/js via the default module config.
 */
const path = require( 'path' );
const defaults = require( '@wordpress/scripts/config/webpack.config' );

const [ scriptConfig, ...rest ] = Array.isArray( defaults )
	? defaults
	: [ defaults ];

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
	...rest,
];
