// Compares the two exports made by publish-content.php, for publish-content.sh.
//   node publish-content.mjs list <local.json> <live.json>
//   node publish-content.mjs compare <local.json> <live.json> <folder>
//   node publish-content.mjs images <images.json> <missing file names> <folder>
// "compare" writes in the folder: new.json, and the old and new text of each
// changed item. Exit code 3: nothing to publish.
import { createHash } from 'node:crypto';
import { copyFileSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { basename } from 'node:path';

const [ mode, localFile, liveFile, folder ] = process.argv.slice( 2 );

// Copies the images to upload into the folder and adds them to new.json.
if ( mode === 'images' ) {
	const images = JSON.parse( readFileSync( localFile, 'utf8' ) );
	const names = readFileSync( liveFile, 'utf8' ).split( '\n' ).filter( Boolean );
	const lost = names.filter( ( name ) => ! images.find( ( image ) => image.name === name )?.source );
	if ( lost.length ) {
		process.stderr.write( `\nStopped: these images are in a text, but not on this Mac: ${ lost.join( ', ' ) }.\n` );
		process.exit( 1 );
	}
	const content = JSON.parse( readFileSync( `${ folder }/new.json`, 'utf8' ) );
	images.forEach( ( image, index ) => {
		const { source, size, dimensions, ...rest } = image;
		// One folder each: two images can have the same name in different months.
		rest.file = `${ index }/${ basename( source ) }`;
		mkdirSync( `${ folder }/images/${ index }`, { recursive: true } );
		copyFileSync( source, `${ folder }/images/${ rest.file }` );
		content.images.push( rest );
		process.stdout.write( `  ${ image.path } (${ [ dimensions, `${ Math.ceil( size / 1024 ) } KB` ].filter( Boolean ).join( ', ' ) }), alternative text: ${ image.alt || 'none' }\n` );
	} );
	writeFileSync( `${ folder }/new.json`, JSON.stringify( content ) );
	process.exit( 0 );
}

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
	const others = other ? differ( item.others, other.others ) : [];
	if ( others.length ) {
		warnings.push( `${ label( name, item ) }: ${ others.join( ', ' ) } differ on the live site, and this command does not publish that.` );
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
	const [ type, path ] = [ name.slice( 0, name.indexOf( ':' ) ), name.slice( name.indexOf( ':' ) + 1 ) ];
	if ( ! other ) {
		needs.add( `new:${ name }` );
		if ( path.includes( '/' ) ) {
			needs.add( `{{page:${ path.slice( 0, path.lastIndexOf( '/' ) ) }}}` );
		}
	}
	for ( const [ field, taxonomy ] of [ [ 'Categories', type === 'post' ? 'category' : 'work-category' ], [ 'Tags', 'post_tag' ] ] ) {
		( item.fields[ field ] ?? '' ).split( ', ' ).filter( Boolean ).forEach( ( slug ) => needs.add( `term:${ taxonomy }:${ slug }` ) );
	}
	publish[ name ] = { fields: item.fields, expected: other?.hash ?? '', needs: itemNeeds, ...( other ? {} : { create: item.create } ) };
	const file = String( ++number ).padStart( 2, '0' );
	writeFileSync( `${ folder }/old/${ file }`, other ? readable( other.fields ) : '' );
	writeFileSync( `${ folder }/new/${ file }`, readable( item.fields ) );
	writeFileSync( `${ folder }/new/${ file }.title`, `${ other ? 'Changed' : 'New' }: ${ label( name, item ) }` );
}

const created = new Set( Object.keys( publish ).filter( ( name ) => ! publish[ name ].expected ) );
writeFileSync( `${ folder }/needs`, [ ...needs ].filter( ( need ) => ! created.has( need.slice( 2, -2 ) ) ).map( ( need ) => `${ need }\n` ).join( '' ) );
writeFileSync( `${ folder }/new.json`, JSON.stringify( { items: publish, images: [] } ) );
writeFileSync( `${ folder }/edited`, edited.map( ( line ) => `  ${ line }\n` ).join( '' ) );
writeFileSync( `${ folder }/warnings`, warnings.map( ( line ) => `  ${ line }\n` ).join( '' ) );
const main = Object.keys( publish ).find( ( name ) => local.items[ name ].url );
writeFileSync( `${ folder }/url`, main ? live.items[ main ]?.url ?? local.items[ main ].url.replace( local.home, live.home ) : `${ live.home }/` );
process.exit( number ? 0 : 3 );
