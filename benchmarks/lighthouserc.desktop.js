const { ci } = require( './lighthouserc.json' );

module.exports = {
	ci: {
		...ci,
		collect: {
			...ci.collect,
			settings: { preset: 'desktop', formFactor: 'desktop' },
		},
		assert: {
			assertions: {
				...ci.assert.assertions,
				'categories:performance': [ 'error', { minScore: 0.98 } ],
			},
		},
	},
};
