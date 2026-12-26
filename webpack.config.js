/**
 * The build settings of every plugin and theme: WordPress's own, plus three
 * things. Each workspace's package.json points here.
 */
const { existsSync, rmSync } = require( 'node:fs' );
const { join, resolve } = require( 'node:path' );

// 1. Keeps Babel's cache in the root node_modules. By default it would create a
//    node_modules in each plugin and theme. Set before loading the settings.
process.env.BABEL_CACHE_DIRECTORY = join(
	__dirname,
	'node_modules/.cache/babel-loader'
);

const [
	scripts,
	modules,
] = require( '@wordpress/scripts/config/webpack.config' );

// npm runs the scripts of a workspace from its folder.
const workspace = process.cwd();

// 2. Compiling doesn't remove what deleted blocks left behind.
rmSync( join( workspace, 'build' ), { recursive: true, force: true } );

// 3. Compiles src/theme.js next to the blocks. With a block present, WordPress's
//    settings only look at the files that a block.json names.
const themeScript = resolve( workspace, 'src/theme.js' );

module.exports = [
	scripts,
	{
		...modules,
		entry: () => ( {
			...modules.entry(),
			...( existsSync( themeScript ) && { theme: themeScript } ),
		} ),
	},
];
