// Compares the two exports made by publish-content.php, for publish-content.sh.
//   node publish-content.mjs list <local.json> <live.json>
//   node publish-content.mjs compare <local.json> <live.json> <folder>
// "compare" writes in the folder: new.json, and the old and new text of each
// changed item. Exit code 3: nothing to publish.
import { createHash } from 'node:crypto';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';

const [ mode, localFile, liveFile, folder ] = process.argv.slice( 2 );
const local = JSON.parse( readFileSync( localFile, 'utf8' ) );
const live = JSON.parse( readFileSync( liveFile, 'utf8' ) );
const print = ( text ) => process.stdout.write( `${ text }\n` );
const md5 = ( text ) => createHash( 'md5' ).update( text ).digest( 'hex' );
const kinds = { page: 'page', post: 'post', works: 'work', wp_block: 'synced pattern' };
const label = ( name, item ) => `${ item.fields.Title } (${ kinds[ name.split( ':' )[ 0 ] ] }, ${ name.slice( name.indexOf( ':' ) + 1 ) })`;
const differ = ( a = {}, b = {} ) => Object.keys( a ).filter( ( key ) => a[ key ] !== b[ key ] );
// The live text was never on this Mac: someone edited the live site.
const editedOnLive = ( item, other ) => ! item.history.includes( md5( other.fields.Content ) );

if ( mode === 'list' ) {
	let count = 0;
	for ( const [ name, item ] of Object.entries( local.items ) ) {
		const other = live.items[ name ];
		const notes = other
			? [ ...differ( item.fields, other.fields ), ...differ( item.others, other.others ).map( ( key ) => `${ key } (not published by this command)` ) ]
			: [ 'not on the live site' ];
		if ( notes.length ) {
			count++;
			print( `  ${ label( name, item ) }: ${ notes.join( ', ' ) }${ other && editedOnLive( item, other ) ? '. Its text was edited on the live site' : '' }` );
		}
	}
	for ( const [ name, item ] of Object.entries( live.items ) ) {
		if ( ! local.items[ name ] ) {
			count++;
			print( `  ${ label( name, item ) }: only on the live site` );
		}
	}
	print( count ? '' : '  None: both sites have the same content.' );
	process.exit( 0 );
}

const publish = {};
const needs = new Set();
const edited = [];
const warnings = [];
let number = 0;
mkdirSync( `${ folder }/old`, { recursive: true } );
mkdirSync( `${ folder }/new`, { recursive: true } );

const readable = ( fields ) =>
	Object.entries( fields )
		.filter( ( [ key, value ] ) => key === 'Content' || value !== '' )
		.map( ( [ key, value ] ) => ( key === 'Content' ? `\n${ value }` : `${ key }: ${ value }` ) )
		.join( '\n' )
		.replaceAll( '{{home}}', live.home ) + '\n';

for ( const [ name, item ] of Object.entries( local.items ) ) {
	const other = live.items[ name ];
	if ( ! other && ! name.startsWith( 'wp_block:' ) ) {
		process.stderr.write( `\nStopped: ${ label( name, item ) } is not on the live site, or has another address there. This command only updates what is already online.\n` );
		process.exit( 1 );
	}
	const others = other ? differ( item.others, other.others ) : [];
	if ( others.length ) {
		warnings.push( `${ label( name, item ) }: ${ others.join( ', ' ) } also differ, and this command does not publish that.` );
	}
	if ( other?.hash === item.hash ) {
		continue;
	}
	if ( other && editedOnLive( item, other ) ) {
		edited.push( label( name, item ) );
	}
	// What the new text needs on the live site, and the old one didn't.
	const references = ( fields ) => JSON.stringify( Object.values( fields ?? {} ).join( '\n' ) ).slice( 1, -1 ).replaceAll( '\\"', '"' ).match( /\{\{(?:file|folder|page|post|works|wp_block):[^{}]+\}\}|\{\{home\}\}\/wp-content\/uploads\/[^\s"'<>\\)?]+\.\w+/g ) ?? [];
	const before = new Set( references( other?.fields ) );
	const itemNeeds = [ ...new Set( references( item.fields ) ) ].filter( ( need ) => ! before.has( need ) );
	itemNeeds.forEach( ( need ) => needs.add( need ) );
	publish[ name ] = { fields: item.fields, expected: other?.hash ?? '', needs: itemNeeds };
	const file = String( ++number ).padStart( 2, '0' );
	writeFileSync( `${ folder }/old/${ file }`, other ? readable( other.fields ) : '' );
	writeFileSync( `${ folder }/new/${ file }`, readable( item.fields ) );
	writeFileSync( `${ folder }/new/${ file }.title`, `${ other ? 'Changed' : 'New' }: ${ label( name, item ) }` );
}

const created = new Set( Object.keys( publish ).filter( ( name ) => ! publish[ name ].expected ) );
writeFileSync( `${ folder }/needs`, [ ...needs ].filter( ( need ) => ! created.has( need.slice( 2, -2 ) ) ).map( ( need ) => `${ need }\n` ).join( '' ) );
writeFileSync( `${ folder }/new.json`, JSON.stringify( { items: publish } ) );
writeFileSync( `${ folder }/edited`, edited.map( ( line ) => `  ${ line }\n` ).join( '' ) );
writeFileSync( `${ folder }/warnings`, warnings.map( ( line ) => `  ${ line }\n` ).join( '' ) );
writeFileSync( `${ folder }/url`, Object.values( live.items ).find( ( item ) => item.url )?.url ?? `${ live.home }/` );
process.exit( number ? 0 : 3 );
