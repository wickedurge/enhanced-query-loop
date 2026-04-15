const path = require( 'path' );
const defaultPreset = require( '@wordpress/jest-preset-default/jest-preset' );

module.exports = {
	preset: '@wordpress/jest-preset-default',
	transform: {
		'\\.[jt]sx?$': path.join(
			require.resolve( '@wordpress/scripts/package.json' ),
			'../config/babel-transform'
		),
	},
	transformIgnorePatterns: [
		'/node_modules/(?!(parsel-js)/)/',
	],
	setupFilesAfterEnv: [
		...( defaultPreset.setupFilesAfterEnv ?? [] ),
		require.resolve( '@testing-library/jest-dom' ),
	],
};
