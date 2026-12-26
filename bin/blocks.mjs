/**
 * Runs what npm can't do alone: watching every workspace at once, and creating
 * a block in the right place. How to use it: docs/development/blocks.md
 */
import { spawn } from 'node:child_process';
import { copyFileSync, existsSync, readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { basename, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = dirname( dirname( fileURLToPath( import.meta.url ) ) );
const require = createRequire( import.meta.url );
const rootSettings = join( root, 'package.json' );
const blocksPlugin = 'plugins/mosne-blocks';

function fail( message ) {
	console.error( message );
	process.exit( 1 );
}

/** Runs a Node.js file from the root folder and resolves to its exit code. */
function run( file, args ) {
	return new Promise( ( resolve ) => {
		spawn( process.execPath, [ file, ...args ], {
			cwd: root,
			stdio: 'inherit',
		} ).on( 'close', ( code ) => resolve( code ?? 1 ) );
	} );
}

// npm gives the path of its own file to the scripts it runs.
const npm = ( ...args ) => run( process.env.npm_execpath, args );

async function start() {
	const { workspaces } = JSON.parse( readFileSync( rootSettings, 'utf8' ) );
	const codes = await Promise.all(
		workspaces.map( ( path ) => npm( 'start', '--workspace', path ) )
	);
	process.exit( Math.max( ...codes ) );
}

async function create( [ name, ...rest ] ) {
	const usage =
		'Usage: npm run new-block -- <name> [plugins/<folder> or themes/<folder>] [create-block options]';
	if ( ! /^[a-z][a-z0-9-]*$/.test( name ?? '' ) ) {
		fail(
			`${ usage }\nThe name takes lowercase letters, digits and hyphens.`
		);
	}
	const workspace =
		rest[ 0 ] && ! rest[ 0 ].startsWith( '-' )
			? rest.shift().replace( /\/$/, '' )
			: blocksPlugin;
	if (
		! /^(plugins|themes)\/[^/.][^/]*$/.test( workspace ) ||
		! existsSync( join( root, workspace ) )
	) {
		fail( `${ usage }\nThere is no plugin or theme at ${ workspace }.` );
	}
	const target = `${ workspace }/src/${ name }`;
	if ( existsSync( join( root, target ) ) ) {
		fail( `${ target } already exists.` );
	}

	const manifest = require.resolve( '@wordpress/create-block/package.json' );
	const code = await run(
		join(
			dirname( manifest ),
			require( manifest ).bin[ 'wp-create-block' ]
		),
		[
			name,
			'--no-plugin',
			`--target-dir=${ target }`,
			`--namespace=${ basename( workspace ) }`,
			`--textdomain=${ basename( workspace ) }`,
			'--template=@wordpress/create-block-interactive-template',
			// Last, so that an option given by hand wins.
			...rest,
		]
	);
	if ( code ) {
		process.exit( code );
	}

	// The first block of a plugin or theme makes it a workspace.
	const settings = JSON.parse( readFileSync( rootSettings, 'utf8' ) );
	if ( ! settings.workspaces.includes( workspace ) ) {
		const own = join( root, workspace, 'package.json' );
		if ( ! existsSync( own ) ) {
			copyFileSync( join( root, blocksPlugin, 'package.json' ), own );
		}
		settings.workspaces.push( workspace );
		writeFileSync(
			rootSettings,
			JSON.stringify( settings, null, '\t' ) + '\n'
		);
		process.exit( await npm( 'install' ) );
	}
}

const [ command, ...args ] = process.argv.slice( 2 );
const commands = { start, new: create };
if ( ! commands[ command ] ) {
	fail(
		`Unknown command. Use one of: ${ Object.keys( commands ).join( ', ' ) }`
	);
}
await commands[ command ]( args );
