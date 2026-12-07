const wpScriptsConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	{ ignores: [ 'assets/build/**', 'vendor/**' ] },
	...wpScriptsConfig,
	{
		rules: {
			// Theme code must never depend on jQuery.
			'no-restricted-globals': [ 'error', 'jQuery', '$' ],
			'no-restricted-imports': [ 'error', { paths: [ 'jquery' ] } ],
		},
	},
];
