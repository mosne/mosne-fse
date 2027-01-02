<?php
/**
 * The WordPress side of publish-content.sh. Runs with `wp eval-file`, on the
 * local site and on the live one.
 *
 * IDs and addresses differ between the two sites, so content travels in a
 * portable form: {{home}}, {{wp_block:contacts-paolo}}, {{file:a.png}}, and
 * {{folder:a.png}} for the month folder of an image, which can differ too.
 *
 *   list    <live home>             all published items, as JSON
 *   export  <live home> <item>...   those items and the patterns they use, with their history
 *   missing <portable text>...      what this site doesn't have, one per line
 *   apply   <folder>                publishes <folder>/new.json, saves <folder>/before.json
 *   undo    <folder>                puts back <folder>/before.json
 *
 * list, export and missing only read.
 */

const MOSNE_TYPES = array( 'page', 'post', 'works', 'wp_block' );
const MOSNE_YOAST = array(
	'Google title'        => '_yoast_wpseo_title',
	'Google description'  => '_yoast_wpseo_metadesc',
	'Sharing image'       => '_yoast_wpseo_opengraph-image',
	'Sharing image, file' => '_yoast_wpseo_opengraph-image-id',
);

/** "type:path", the name of an item on both sites. */
function mosne_name( WP_Post $post ) {
	return $post->post_type . ':' . ( 'page' === $post->post_type ? get_page_uri( $post ) : $post->post_name );
}

function mosne_find( $name ) {
	list( $type, $path ) = explode( ':', $name, 2 );
	if ( 'page' === $type ) {
		$post = get_page_by_path( $path );
		return $post && 'publish' === $post->post_status ? $post : null;
	}
	$posts = get_posts( array( 'post_type' => $type, 'name' => $path, 'post_status' => 'publish', 'numberposts' => 2, 'suppress_filters' => true ) );
	return 1 === count( $posts ) ? $posts[0] : null;
}

/** The images of this site: file name => list of ID => path. */
function mosne_files() {
	static $files = null;
	if ( null === $files ) {
		global $wpdb;
		$files = array();
		foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file'" ) as $row ) {
			$files[ basename( $row->meta_value ) ][ $row->post_id ] = $row->meta_value;
		}
	}
	return $files;
}

/** An image is known by its file name, or by its path when two have the same name. */
function mosne_file_id( $name ) {
	$found = mosne_files()[ basename( $name ) ] ?? array();
	return str_contains( $name, '/' ) ? (int) array_search( $name, $found, true ) : ( 1 === count( $found ) ? (int) key( $found ) : 0 );
}

/** The portable name of an ID, or the ID itself when it is not a post. */
function mosne_id_out( $id ) {
	$post = get_post( (int) $id );
	if ( ! $post ) {
		return $id;
	}
	if ( 'attachment' === $post->post_type ) {
		$file = (string) get_post_meta( $post->ID, '_wp_attached_file', true );
		return '{{file:' . ( mosne_file_id( basename( $file ) ) ? basename( $file ) : $file ) . '}}';
	}
	return in_array( $post->post_type, MOSNE_TYPES, true ) ? '{{' . mosne_name( $post ) . '}}' : $id;
}

function mosne_text_out( $text, $live_home ) {
	$text = str_replace( "\r\n", "\n", (string) $text );
	foreach ( array_unique( array( home_url(), $live_home ) ) as $home ) {
		$text = preg_replace( '#' . preg_quote( $home, '#' ) . '(?![\w.:-])#', '{{home}}', $text );
		$text = preg_replace( '#' . preg_quote( str_replace( '/', '\/', $home ), '#' ) . '(?![\w.:-])#', '{{home-json}}', $text );
	}
	$text = preg_replace_callback(
		'#\{\{home\}\}/wp-content/uploads/(\d{4}/\d\d)/([^\s"\'<>\\\\)?/]+)#',
		function ( $m ) {
			foreach ( array( $m[2], preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $m[2] ) ) as $name ) {
				$id = mosne_file_id( $name );
				if ( $id && mosne_files()[ $name ][ $id ] === "$m[1]/$name" ) {
					return '{{folder:' . $name . '}}/' . $m[2];
				}
			}
			return $m[0];
		},
		$text
	);
	// IDs in the settings of blocks: patterns, images, links, and lists such as the selected works.
	$text = preg_replace_callback(
		'/<!-- wp:\S+ \{.*?\} \/?-->/s',
		function ( $block ) {
			$number = function ( $m ) {
				return $m[1] . preg_replace_callback( '/\d+/', function ( $n ) { return mosne_id_out( $n[0] ); }, $m[2] );
			};
			$out = preg_replace_callback( '/("(?:ref|id|mediaId|mediaID)":)("?\d+"?)/', $number, $block[0] );
			return preg_replace_callback( '/("\w*(?:selected_works|images|ids)":)(\[[\d",\s]*\])/', $number, $out );
		},
		$text
	);
	$text = preg_replace_callback( '/\bwp-image-(\d+)/', function ( $m ) { return 'wp-image-' . mosne_id_out( $m[1] ); }, $text );
	return rtrim( $text );
}

/** Back to this site's own IDs and addresses. Anything missing here goes into $missing. */
function mosne_text_in( $text, array $new_ids, array &$missing ) {
	if ( preg_match_all( '#\{\{home\}\}(/wp-content/uploads/[^\s"\'<>\\\\)?]+\.\w+)#', $text, $m ) ) {
		foreach ( $m[1] as $file ) {
			if ( ! file_exists( ABSPATH . rawurldecode( ltrim( $file, '/' ) ) ) ) {
				$missing[] = "the file $file";
			}
		}
	}
	$text = str_replace( array( '{{home}}', '{{home-json}}' ), array( home_url(), str_replace( '/', '\/', home_url() ) ), $text );
	return preg_replace_callback(
		'/\{\{(file|folder|page|post|works|wp_block):([^{}]+)\}\}/',
		function ( $m ) use ( $new_ids, &$missing ) {
			$name = $m[1] . ':' . $m[2];
			if ( isset( $new_ids[ $name ] ) ) {
				return $new_ids[ $name ];
			}
			if ( 'folder' === $m[1] ) {
				$id = mosne_file_id( $m[2] );
				if ( $id ) {
					return wp_get_upload_dir()['baseurl'] . '/' . dirname( mosne_files()[ $m[2] ][ $id ] );
				}
			} elseif ( 'file' === $m[1] ) {
				$id = mosne_file_id( $m[2] );
			} else {
				$post = mosne_find( $name );
				$id   = $post ? $post->ID : 0;
			}
			if ( ! $id ) {
				$missing[] = in_array( $m[1], array( 'file', 'folder' ), true ) ? "the image $m[2]" : $name;
			}
			return $id;
		},
		$text
	);
}

/** What the command publishes. */
function mosne_fields( WP_Post $post, $live_home ) {
	$fields = array(
		'Title'   => $post->post_title,
		'Excerpt' => mosne_text_out( $post->post_excerpt, $live_home ),
	);
	if ( 'wp_block' !== $post->post_type ) {
		$thumbnail                = get_post_thumbnail_id( $post );
		$fields['Featured image'] = $thumbnail ? mosne_id_out( $thumbnail ) : '';
		foreach ( MOSNE_YOAST as $label => $key ) {
			$value            = get_post_meta( $post->ID, $key, true );
			$fields[ $label ] = str_ends_with( $key, '-id' ) && $value ? (string) mosne_id_out( $value ) : mosne_text_out( $value, $live_home );
		}
	}
	$fields['Content'] = mosne_text_out( $post->post_content, $live_home );
	return $fields;
}

/** What it leaves alone, to warn about it. */
function mosne_others( WP_Post $post ) {
	$others = array( 'template' => get_page_template_slug( $post ) ?: '' );
	foreach ( array( 'category', 'post_tag', 'work-category' ) as $taxonomy ) {
		$terms = taxonomy_exists( $taxonomy ) ? wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'slugs', 'orderby' => 'slug' ) ) : array();
		$others[ 'category' === $taxonomy || 'work-category' === $taxonomy ? 'categories' : 'tags' ] = implode( ',', array_merge( array_filter( array( $others[ 'post_tag' === $taxonomy ? 'tags' : 'categories' ] ?? '' ) ), is_wp_error( $terms ) ? array() : $terms ) );
	}
	if ( 'works' === $post->post_type ) {
		$others['color']   = (string) get_post_meta( $post->ID, 'color', true );
		$others['link']    = maybe_serialize( get_post_meta( $post->ID, 'link', true ) );
		$others['gallery'] = implode( ',', array_map( 'mosne_id_out', array_filter( (array) get_post_meta( $post->ID, 'images', true ) ) ) );
	}
	return $others;
}

function mosne_hash( array $fields ) {
	return md5( wp_json_encode( $fields ) );
}

function mosne_item( WP_Post $post, $live_home ) {
	$fields = mosne_fields( $post, $live_home );
	return array(
		'fields' => $fields,
		'hash'   => mosne_hash( $fields ),
		'others' => mosne_others( $post ),
		'url'    => 'wp_block' === $post->post_type ? '' : get_permalink( $post ),
	);
}

/** An item typed by a person: an address, a path, an ID, or its name. */
function mosne_target( $target, $live_home ) {
	$target = trim( str_replace( array( home_url(), $live_home ), '', $target ) );
	if ( '' === trim( $target, '/' ) || 'home' === $target ) {
		$post = get_post( (int) get_option( 'page_on_front' ) );
	} elseif ( ctype_digit( $target ) ) {
		$post = get_post( (int) $target );
	} elseif ( preg_match( '/^(' . implode( '|', MOSNE_TYPES ) . '):/', $target ) ) {
		$post = mosne_find( $target );
	} else {
		$path = trim( $target, '/' );
		$post = get_page_by_path( $path );
		$post = $post ? $post : mosne_find( 'works:' . basename( $path ) );
		$post = $post ? $post : mosne_find( 'post:' . basename( $path ) );
		$post = $post ? $post : mosne_find( 'wp_block:' . basename( $path ) );
	}
	return $post && in_array( $post->post_type, MOSNE_TYPES, true ) && 'publish' === $post->post_status ? $post : null;
}

/** Writes fields into a post with WordPress's own functions, so that it keeps a revision. */
function mosne_write( $id, array $raw ) {
	foreach ( $raw['meta'] as $key => $value ) {
		if ( '' === (string) $value ) {
			delete_post_meta( $id, $key );
		} else {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
	}
	$result = wp_update_post( wp_slash( array( 'ID' => $id ) + $raw['post'] ), true );
	if ( is_wp_error( $result ) ) {
		throw new Exception( $result->get_error_message() );
	}
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $raw['post']['post_content'] ) {
		throw new Exception( "the text of $id was not saved as it was sent" );
	}
}

/** The raw values to put back. */
function mosne_raw( WP_Post $post ) {
	$raw = array( 'post' => array( 'post_title' => $post->post_title, 'post_excerpt' => $post->post_excerpt, 'post_content' => $post->post_content ), 'meta' => array() );
	if ( 'wp_block' !== $post->post_type ) {
		foreach ( array_merge( array( '_thumbnail_id' ), array_values( MOSNE_YOAST ) ) as $key ) {
			$raw['meta'][ $key ] = get_post_meta( $post->ID, $key, true );
		}
	}
	return $raw;
}

function mosne_put_back( array $before ) {
	foreach ( $before['items'] as $item ) {
		mosne_write( $item['id'], $item['raw'] );
	}
	foreach ( $before['created'] as $id ) {
		wp_trash_post( $id ); // The Trash, not a deletion.
	}
}

// The texts come from the site's own editor: keep them as they are.
kses_remove_filters();

$mosne_action = array_shift( $args );

if ( 'list' === $mosne_action || 'export' === $mosne_action ) {
	$mosne_live_home = array_shift( $args );
	$mosne_found     = array();
	$mosne_unknown   = array();
	if ( 'list' === $mosne_action ) {
		$mosne_queue = get_posts( array( 'post_type' => MOSNE_TYPES, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) );
	} else {
		$mosne_queue = array();
		foreach ( $args as $mosne_target ) {
			$mosne_post = mosne_target( $mosne_target, $mosne_live_home );
			if ( $mosne_post ) {
				$mosne_queue[] = $mosne_post;
			} else {
				$mosne_unknown[] = $mosne_target;
			}
		}
	}
	while ( $mosne_queue ) {
		$mosne_post = array_shift( $mosne_queue );
		$mosne_name = mosne_name( $mosne_post );
		if ( isset( $mosne_found[ $mosne_name ] ) ) {
			continue;
		}
		$mosne_found[ $mosne_name ] = mosne_item( $mosne_post, $mosne_live_home );
		// Every text this item ever had here: tells if the other site has one that was never here.
		$mosne_found[ $mosne_name ]['history'] = array( md5( $mosne_found[ $mosne_name ]['fields']['Content'] ) );
		foreach ( wp_get_post_revisions( $mosne_post->ID, array( 'check_enabled' => false ) ) as $mosne_revision ) {
			$mosne_found[ $mosne_name ]['history'][] = md5( mosne_text_out( $mosne_revision->post_content, $mosne_live_home ) );
		}
		if ( 'export' === $mosne_action && preg_match_all( '/\{\{(wp_block:[^{}]+)\}\}/', $mosne_found[ $mosne_name ]['fields']['Content'], $mosne_used ) ) {
			foreach ( $mosne_used[1] as $mosne_pattern ) {
				$mosne_post = mosne_find( $mosne_pattern );
				if ( $mosne_post ) {
					$mosne_queue[] = $mosne_post;
				}
			}
		}
	}
	echo "\n", wp_json_encode( array( 'home' => home_url(), 'items' => (object) $mosne_found, 'unknown' => $mosne_unknown ) ), "\n";
	return;
}

if ( 'missing' === $mosne_action ) {
	$mosne_missing = array();
	foreach ( $args as $mosne_text ) {
		mosne_text_in( $mosne_text, array(), $mosne_missing );
	}
	echo "\n", implode( "\n", array_unique( $mosne_missing ) ), "\n";
	return;
}

$mosne_folder = rtrim( $args[0], '/' );

if ( 'undo' === $mosne_action ) {
	$mosne_before = json_decode( file_get_contents( "$mosne_folder/before.json" ), true );
	foreach ( $mosne_before['after'] as $mosne_id => $mosne_hash ) {
		$mosne_post = get_post( $mosne_id );
		if ( ! $mosne_post || mosne_hash( mosne_fields( $mosne_post, home_url() ) ) !== $mosne_hash ) {
			WP_CLI::error( ( $mosne_post ? $mosne_post->post_title : $mosne_id ) . ' changed on the live site after this publication. Use its revisions in the editor instead.' );
		}
	}
	mosne_put_back( $mosne_before );
	echo "undone\n";
	return;
}

if ( 'apply' !== $mosne_action ) {
	WP_CLI::error( 'unknown action' );
}

// Every check comes before the first change.
$mosne_new     = json_decode( file_get_contents( "$mosne_folder/new.json" ), true );
$mosne_posts   = array();
$mosne_missing = array();
$mosne_ids     = array();
foreach ( $mosne_new['items'] as $mosne_name => $mosne_item ) {
	$mosne_posts[ $mosne_name ] = mosne_find( $mosne_name );
	if ( $mosne_posts[ $mosne_name ] ? mosne_item( $mosne_posts[ $mosne_name ], home_url() )['hash'] !== $mosne_item['expected'] : '' !== $mosne_item['expected'] ) {
		WP_CLI::error( "$mosne_name changed on the live site in the meantime. Nothing was changed by this command: run it again." );
	}
	if ( ! $mosne_posts[ $mosne_name ] ) {
		$mosne_ids[ $mosne_name ] = 1; // Created below.
	}
}
foreach ( $mosne_new['items'] as $mosne_item ) {
	foreach ( $mosne_item['needs'] as $mosne_need ) {
		mosne_text_in( $mosne_need, $mosne_ids, $mosne_missing );
	}
}
if ( $mosne_missing ) {
	WP_CLI::error( 'not on the live site: ' . implode( ', ', array_unique( $mosne_missing ) ) . '. Nothing was changed.' );
}

$mosne_before = array( 'items' => array(), 'created' => array(), 'after' => array() );
foreach ( array_filter( $mosne_posts ) as $mosne_post ) {
	$mosne_before['items'][] = array( 'id' => $mosne_post->ID, 'raw' => mosne_raw( $mosne_post ) );
}
$mosne_save = function () use ( &$mosne_before, $mosne_folder ) {
	if ( ! file_put_contents( "$mosne_folder/before.json", wp_json_encode( $mosne_before ) ) ) {
		throw new Exception( 'the old version could not be saved' );
	}
};

try {
	$mosne_save();
	// New patterns first, empty: the other texts need their IDs.
	foreach ( $mosne_posts as $mosne_name => $mosne_post ) {
		if ( $mosne_post ) {
			continue;
		}
		$mosne_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => 'wp_block',
					'post_status' => 'publish',
					'post_name'   => explode( ':', $mosne_name, 2 )[1],
					'post_title'  => $mosne_new['items'][ $mosne_name ]['fields']['Title'],
					'post_author' => (int) ( current( array_filter( $mosne_posts ) )->post_author ?? 1 ),
				)
			),
			true
		);
		if ( is_wp_error( $mosne_id ) ) {
			throw new Exception( $mosne_id->get_error_message() );
		}
		$mosne_before['created'][] = $mosne_id;
		$mosne_save();
		if ( mosne_name( get_post( $mosne_id ) ) !== $mosne_name ) {
			throw new Exception( "the name $mosne_name is already taken on the live site" );
		}
		$mosne_ids[ $mosne_name ]   = $mosne_id;
		$mosne_posts[ $mosne_name ] = get_post( $mosne_id );
	}
	foreach ( $mosne_posts as $mosne_name => $mosne_post ) {
		$mosne_in  = array_map( function ( $value ) use ( $mosne_ids, &$mosne_missing ) { return mosne_text_in( $value, $mosne_ids, $mosne_missing ); }, $mosne_new['items'][ $mosne_name ]['fields'] );
		$mosne_raw = array( 'post' => array( 'post_title' => $mosne_in['Title'], 'post_excerpt' => $mosne_in['Excerpt'], 'post_content' => $mosne_in['Content'] ), 'meta' => array() );
		if ( 'wp_block' !== $mosne_post->post_type ) {
			$mosne_raw['meta']['_thumbnail_id'] = $mosne_in['Featured image'];
			foreach ( MOSNE_YOAST as $mosne_label => $mosne_key ) {
				$mosne_raw['meta'][ $mosne_key ] = $mosne_in[ $mosne_label ];
			}
		}
		mosne_write( $mosne_post->ID, $mosne_raw );
		$mosne_hash = mosne_hash( mosne_fields( get_post( $mosne_post->ID ), home_url() ) );
		if ( $mosne_hash !== mosne_hash( $mosne_new['items'][ $mosne_name ]['fields'] ) ) {
			throw new Exception( "$mosne_name is not the same as on the local site after saving" );
		}
		$mosne_before['after'][ $mosne_post->ID ] = $mosne_hash;
	}
	$mosne_save();
} catch ( Throwable $mosne_error ) {
	mosne_put_back( $mosne_before );
	WP_CLI::error( $mosne_error->getMessage() . '. The old texts are back.' );
}
echo "published\n";
