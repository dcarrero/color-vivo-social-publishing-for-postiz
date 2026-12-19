/**
 * The default wp-scripts config, plus the @wordpress packages that WordPress
 * itself provides at runtime: the build leaves them out of the bundle, so they
 * are not installed and the import rules must not look for them.
 */
const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaultConfig,
	{
		settings: {
			'import/core-modules': [
				'@wordpress/api-fetch',
				'@wordpress/block-editor',
				'@wordpress/components',
				'@wordpress/compose',
				'@wordpress/core-data',
				'@wordpress/data',
				'@wordpress/date',
				'@wordpress/editor',
				'@wordpress/element',
				'@wordpress/html-entities',
				'@wordpress/i18n',
				'@wordpress/notices',
				'@wordpress/plugins',
				'@wordpress/url',
			],
		},
	},
];
