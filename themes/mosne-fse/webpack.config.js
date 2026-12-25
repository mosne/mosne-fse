const path = require( 'path' );

// Keeps Babel's cache in the root node_modules, as the root webpack.config.js
// does. Set before loading the settings.
process.env.BABEL_CACHE_DIRECTORY = path.join(
	__dirname,
	'../../node_modules/.cache/babel-loader'
);

const [
	scripts,
	modules,
] = require( '@wordpress/scripts/config/webpack.config' );

/**
 * CSS-only entries: import the SCSS from a thin JS file so @wordpress/scripts
 * emits `{stylesheet}-{entry}.css` (e.g. style-index.css), matching create-block.
 */
const scriptsConfig = {
	...scripts,
	entry: {
		index: path.resolve( process.cwd(), 'src/index.js' ),
		'blocks/selected-works/index': path.resolve(
			process.cwd(),
			'blocks/selected-works/index.js'
		),
		'blocks/custom-gallery/index': path.resolve(
			process.cwd(),
			'blocks/custom-gallery/index.js'
		),
		'blocks/circle/index': path.resolve(
			process.cwd(),
			'blocks/circle/index.js'
		),
		'blocks/archive-works/index': path.resolve(
			process.cwd(),
			'blocks/archive-works/index.js'
		),
		'blocks/copyright/index': path.resolve(
			process.cwd(),
			'blocks/copyright/index.js'
		),
	},
	output: {
		...scripts.output,
		path: path.resolve( process.cwd(), 'dist' ),
	},
	plugins: scripts.plugins.filter(
		( plugin ) => plugin.constructor.name !== 'RtlCssPlugin'
	),
};

/** Script modules: the theme's own JavaScript, and the blocks' view.js files. */
const modulesConfig = {
	...modules,
	entry: {
		theme: path.resolve( process.cwd(), 'src/theme.js' ),
		'blocks/selected-works/view': path.resolve(
			process.cwd(),
			'blocks/selected-works/view.js'
		),
		'blocks/custom-gallery/view': path.resolve(
			process.cwd(),
			'blocks/custom-gallery/view.js'
		),
	},
	output: {
		...modules.output,
		path: path.resolve( process.cwd(), 'dist' ),
	},
};

module.exports = [ scriptsConfig, modulesConfig ];
