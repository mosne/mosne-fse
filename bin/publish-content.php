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
 *   images  <file name>...          the details of these images, as JSON
 *   apply   <folder>                publishes <folder>/new.json, saves <folder>/before.json
 *   undo    <folder>                puts back <folder>/before.json
 *
 * list, export, missing and images only read.
 */

const MOSNE_TYPES = array( 'page', 'post', 'works', 'wp_block' );
const MOSNE_YOAST = array(
	'Google title'        => '_yoast_wpseo_title',
	'Google description'  => '_yoast_wpseo_metadesc',
	'Sharing image'       => '_yoast_wpseo_opengraph-image',
	'Sharing image, file' => '_yoast_wpseo_opengraph-image-id',
);
// Color, link and gallery of a work: ACF fields.
const MOSNE_WORK = array( 'Color' => 'color', 'Link' => 'link', 'Gallery' => 'images' );

/** The category taxonomy of a post type, if it has one. */
function mosne_categories( $type ) {
	return array( 'post' => 'category', 'works' => 'work-category' )[ $type ] ?? '';
}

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
function mosne_files( $read_again = false ) {
	static $files = null;
	if ( null === $files || $read_again ) {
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
			$base = preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $m[2] );
			// WordPress adds "-scaled" to the name of a very large image, but not to its sizes.
			foreach ( array( $m[2], $base, preg_replace( '/(?=\.\w+$)/', '-scaled', $base ) ) as $name ) {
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
				$missing[] = "other\tthe file $file";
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
				$missing[] = in_array( $m[1], array( 'file', 'folder' ), true ) ? "image\t$m[2]" : "other\tthe " . strtr( $m[1], array( 'works' => 'work', 'wp_block' => 'synced pattern' ) ) . " $m[2]";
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
		$fields['Template'] = (string) get_page_template_slug( $post );
	}
	$categories = mosne_categories( $post->post_type );
	if ( $categories ) {
		$fields['Categories']    = mosne_terms_out( $post->ID, $categories );
		$main                    = get_term( (int) get_post_meta( $post->ID, "_yoast_wpseo_primary_$categories", true ), $categories );
		$fields['Main category'] = $main instanceof WP_Term ? $main->slug : '';
	}
	if ( 'post' === $post->post_type ) {
		$fields['Tags'] = mosne_terms_out( $post->ID, 'post_tag' );
	}
	if ( 'works' === $post->post_type ) {
		foreach ( MOSNE_WORK as $label => $key ) {
			$value            = get_post_meta( $post->ID, $key, true );
			$fields[ $label ] = is_array( $value ) ? implode( ', ', array_map( 'mosne_id_out', array_filter( $value ) ) ) : mosne_text_out( $value, $live_home );
		}
	}
	$fields['Content'] = mosne_text_out( $post->post_content, $live_home );
	return $fields;
}

function mosne_terms_out( $id, $taxonomy ) {
	$terms = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'slugs', 'orderby' => 'slug' ) );
	return is_wp_error( $terms ) ? '' : implode( ', ', $terms );
}

/** What it leaves alone on an item that is already there, to warn about it. */
function mosne_others( WP_Post $post ) {
	return array( 'date' => 'wp_block' === $post->post_type ? '' : $post->post_date, 'order' => $post->menu_order );
}

/** What a new item also needs. */
function mosne_create( WP_Post $post ) {
	$author = get_userdata( $post->post_author );
	$create = array(
		'author'         => $author ? $author->user_login : '',
		'post_date'      => $post->post_date,
		'menu_order'     => $post->menu_order,
		'comment_status' => $post->comment_status,
		'ping_status'    => $post->ping_status,
		'keys'           => array(),
	);
	if ( 'works' === $post->post_type ) {
		foreach ( MOSNE_WORK as $key ) {
			$create['keys'][ "_$key" ] = (string) get_post_meta( $post->ID, "_$key", true ); // ACF's own name for the field.
		}
	}
	return $create;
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
		'create' => mosne_create( $post ),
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
		if ( array() === $value || '' === $value || null === $value ) {
			delete_post_meta( $id, $key );
		} else {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
	}
	$result = wp_update_post( wp_slash( array( 'ID' => $id ) + $raw['post'] ), true );
	if ( is_wp_error( $result ) ) {
		throw new Exception( $result->get_error_message() );
	}
	foreach ( $raw['terms'] as $taxonomy => $terms ) {
		$result = wp_set_object_terms( $id, array_map( 'intval', $terms ), $taxonomy );
		if ( is_wp_error( $result ) ) {
			throw new Exception( $result->get_error_message() );
		}
	}
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $raw['post']['post_content'] ) {
		throw new Exception( "the text of $id was not saved as it was sent" );
	}
}

/** The raw values to put back. */
function mosne_raw( WP_Post $post ) {
	$raw  = array( 'post' => array( 'post_title' => $post->post_title, 'post_excerpt' => $post->post_excerpt, 'post_content' => $post->post_content ), 'meta' => array(), 'terms' => array() );
	$keys = 'wp_block' === $post->post_type ? array() : array_merge( array( '_thumbnail_id', '_wp_page_template' ), array_values( MOSNE_YOAST ) );
	if ( 'works' === $post->post_type ) {
		$keys = array_merge( $keys, array_values( MOSNE_WORK ) );
	}
	$categories = mosne_categories( $post->post_type );
	foreach ( array_filter( array( $categories, 'post' === $post->post_type ? 'post_tag' : '' ) ) as $taxonomy ) {
		$raw['terms'][ $taxonomy ] = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
	}
	if ( $categories ) {
		$keys[] = "_yoast_wpseo_primary_$categories";
	}
	foreach ( $keys as $key ) {
		$raw['meta'][ $key ] = get_post_meta( $post->ID, $key, true );
	}
	return $raw;
}

/** From the portable fields to this site's raw values. */
function mosne_raw_in( $type, array $fields, array $new_ids, array &$missing ) {
	$in = array();
	foreach ( $fields as $label => $value ) {
		$in[ $label ] = mosne_text_in( $value, $new_ids, $missing );
	}
	$raw = array( 'post' => array( 'post_title' => $in['Title'], 'post_excerpt' => $in['Excerpt'], 'post_content' => $in['Content'] ), 'meta' => array(), 'terms' => array() );
	if ( 'wp_block' === $type ) {
		return $raw;
	}
	$raw['meta']['_thumbnail_id']     = $in['Featured image'];
	$raw['meta']['_wp_page_template'] = $in['Template'];
	foreach ( MOSNE_YOAST as $label => $key ) {
		$raw['meta'][ $key ] = $in[ $label ];
	}
	$term = function ( $slug, $taxonomy ) use ( &$missing ) {
		$found = get_term_by( 'slug', $slug, $taxonomy );
		if ( ! $found ) {
			$missing[] = "other\tthe " . ( 'post_tag' === $taxonomy ? 'tag' : 'category' ) . " $slug";
		}
		return $found ? $found->term_id : 0;
	};
	foreach ( array_filter( array( 'Categories' => mosne_categories( $type ), 'Tags' => 'post' === $type ? 'post_tag' : '' ) ) as $label => $taxonomy ) {
		$raw['terms'][ $taxonomy ] = array();
		foreach ( array_filter( explode( ', ', $in[ $label ] ) ) as $slug ) {
			$raw['terms'][ $taxonomy ][] = $term( $slug, $taxonomy );
		}
		if ( 'Categories' === $label ) {
			$raw['meta'][ "_yoast_wpseo_primary_$taxonomy" ] = '' === $in['Main category'] ? '' : $term( $in['Main category'], $taxonomy );
		}
	}
	if ( 'works' === $type ) {
		$raw['meta']['color']  = $in['Color'];
		$raw['meta']['link']   = $in['Link'];
		$raw['meta']['images'] = array_values( array_filter( explode( ', ', $in['Gallery'] ) ) );
	}
	return $raw;
}

/** The addresses of the uploaded images in a text, one per line, in portable form. */
function mosne_image_addresses( $text, array $images ) {
	$found = array();
	preg_match_all( '#' . preg_quote( home_url(), '#' ) . '(/wp-content/uploads/[^\s"\'<>\\\\)?]+\.\w+)#', $text, $m );
	foreach ( $m[1] as $address ) {
		foreach ( $images as $image ) {
			if ( str_contains( $address, pathinfo( $image['name'], PATHINFO_FILENAME ) ) ) {
				$found[] = '{{home}}' . $address;
			}
		}
	}
	return implode( "\n", $found );
}

/** True when a text or a field of the site still uses an image. */
function mosne_image_used( $id ) {
	global $wpdb;
	$name = '%' . $wpdb->esc_like( pathinfo( get_attached_file( $id ), PATHINFO_FILENAME ) ) . '%';
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $wpdb->posts WHERE post_type NOT IN ( 'revision', 'attachment' ) AND post_status <> 'trash' AND ( post_content LIKE %s OR post_content LIKE %s ) LIMIT 1", $name, '%wp-image-' . $id . '\"%' ) )
		|| (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE p.post_type NOT IN ( 'revision', 'attachment' ) AND p.post_status <> 'trash' AND ( m.meta_value = %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s ) LIMIT 1", $id, '%"' . $id . '"%', '%i:' . $id . ';%' ) );
}

function mosne_put_back( array $before ) {
	foreach ( $before['items'] as $item ) {
		mosne_write( $item['id'], $item['raw'] );
	}
	foreach ( array_reverse( $before['created'] ) as $id ) {
		wp_trash_post( $id ); // The Trash, not a deletion.
	}
	// The uploaded images are still on the Mac. One that something else uses by now stays.
	foreach ( $before['images'] as $id ) {
		if ( ! get_post( $id ) ) {
			continue;
		}
		$name = basename( get_attached_file( $id ) );
		if ( mosne_image_used( $id ) ) {
			echo "kept the image $name, because something else on the site uses it\n";
		} else {
			wp_delete_attachment( $id, true );
			echo "removed the uploaded image $name\n";
		}
	}
}

/** Anything of this type that already has this address, such as a draft. */
function mosne_taken( $name ) {
	list( $type, $path ) = explode( ':', $name, 2 );
	if ( 'page' === $type ) {
		return (bool) get_page_by_path( $path );
	}
	return (bool) get_posts( array( 'post_type' => $type, 'name' => $path, 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );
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
		if ( preg_match( '/^(new|term):([\w-]+):(.+)$/', $mosne_text, $mosne_m ) ) {
			if ( 'new' === $mosne_m[1] ? mosne_taken( "$mosne_m[2]:$mosne_m[3]" ) : ! get_term_by( 'slug', $mosne_m[3], $mosne_m[2] ) ) {
				$mosne_missing[] = 'new' === $mosne_m[1] ? "other\ta free address for $mosne_m[3]: an unpublished item already has it" : "other\tthe " . ( 'post_tag' === $mosne_m[2] ? 'tag' : 'category' ) . " $mosne_m[3]";
			}
			continue;
		}
		mosne_text_in( $mosne_text, array(), $mosne_missing );
	}
	echo "\n", implode( "\n", array_unique( $mosne_missing ) ), "\n";
	return;
}

if ( 'images' === $mosne_action ) {
	$mosne_images = array();
	foreach ( $args as $mosne_name ) {
		$mosne_id = mosne_file_id( $mosne_name );
		if ( ! $mosne_id ) {
			continue;
		}
		$mosne_post = get_post( $mosne_id );
		// The file as it was uploaded: WordPress makes the other sizes again.
		$mosne_source   = wp_get_original_image_path( $mosne_id );
		$mosne_source   = $mosne_source ? $mosne_source : get_attached_file( $mosne_id );
		$mosne_meta     = wp_get_attachment_metadata( $mosne_id );
		$mosne_images[] = array(
			'name'        => $mosne_name,
			'source'      => file_exists( $mosne_source ) ? $mosne_source : '',
			'path'        => get_post_meta( $mosne_id, '_wp_attached_file', true ),
			'size'        => file_exists( $mosne_source ) ? filesize( $mosne_source ) : 0,
			'dimensions'  => empty( $mosne_meta['width'] ) ? '' : "$mosne_meta[width] x $mosne_meta[height]",
			'slug'        => $mosne_post->post_name,
			'title'       => $mosne_post->post_title,
			'caption'     => $mosne_post->post_excerpt,
			'description' => $mosne_post->post_content,
			'alt'         => (string) get_post_meta( $mosne_id, '_wp_attachment_image_alt', true ),
		);
	}
	echo "\n", wp_json_encode( $mosne_images ), "\n";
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

// Every check that can come before the first change does.
$mosne_new     = json_decode( file_get_contents( "$mosne_folder/new.json" ), true );
$mosne_posts   = array();
$mosne_missing = array();
$mosne_ids     = array();
foreach ( $mosne_new['items'] as $mosne_name => $mosne_item ) {
	$mosne_posts[ $mosne_name ] = mosne_find( $mosne_name );
	if ( $mosne_posts[ $mosne_name ] ? mosne_item( $mosne_posts[ $mosne_name ], home_url() )['hash'] !== $mosne_item['expected'] : '' !== $mosne_item['expected'] || mosne_taken( $mosne_name ) ) {
		WP_CLI::error( "$mosne_name changed on the live site in the meantime. Nothing was changed by this command: run it again." );
	}
	if ( ! $mosne_posts[ $mosne_name ] ) {
		$mosne_ids[ $mosne_name ] = 1; // Created below.
	}
}
foreach ( $mosne_new['images'] as $mosne_image ) {
	$mosne_ids[ "file:$mosne_image[name]" ]   = 1; // Uploaded below.
	$mosne_ids[ "folder:$mosne_image[name]" ] = 1;
	if ( mosne_file_id( $mosne_image['name'] ) || file_exists( wp_get_upload_dir()['basedir'] . '/' . dirname( $mosne_image['path'] ) . '/' . basename( $mosne_image['file'] ) ) ) {
		WP_CLI::error( "an image named $mosne_image[name] is already on the live site. Nothing was changed." );
	}
}
foreach ( $mosne_new['items'] as $mosne_item ) {
	foreach ( $mosne_item['needs'] as $mosne_need ) {
		mosne_text_in( $mosne_need, $mosne_ids, $mosne_missing );
	}
}
if ( $mosne_missing ) {
	WP_CLI::error( 'not on the live site: ' . str_replace( array( "other\t", "image\t" ), '', implode( ', ', array_unique( $mosne_missing ) ) ) . '. Nothing was changed.' );
}

$mosne_before = array( 'items' => array(), 'created' => array(), 'images' => array(), 'after' => array() );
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

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	foreach ( $mosne_new['images'] as $mosne_image ) {
		// The same month folder as on the local site, so that the addresses match.
		$mosne_upload = array( 'name' => basename( $mosne_image['file'] ), 'tmp_name' => "$mosne_folder/images/$mosne_image[file]", 'size' => filesize( "$mosne_folder/images/$mosne_image[file]" ), 'error' => 0 );
		$mosne_file   = wp_handle_sideload(
			$mosne_upload,
			array( 'test_form' => false ),
			preg_match( '#^\d{4}/\d\d(?=/)#', $mosne_image['path'], $mosne_month ) ? $mosne_month[0] : null
		);
		if ( isset( $mosne_file['error'] ) ) {
			throw new Exception( "$mosne_image[name]: " . rtrim( $mosne_file['error'], '.' ) );
		}
		$mosne_id = wp_insert_attachment(
			wp_slash( array( 'post_mime_type' => $mosne_file['type'], 'post_title' => $mosne_image['title'], 'post_name' => $mosne_image['slug'], 'post_excerpt' => $mosne_image['caption'], 'post_content' => $mosne_image['description'], 'post_status' => 'inherit', 'guid' => $mosne_file['url'] ) ),
			$mosne_file['file'],
			0,
			true
		);
		if ( is_wp_error( $mosne_id ) ) {
			wp_delete_file( $mosne_file['file'] );
			throw new Exception( "$mosne_image[name]: " . $mosne_id->get_error_message() );
		}
		$mosne_before['images'][] = $mosne_id;
		$mosne_save();
		update_post_meta( $mosne_id, '_wp_attachment_image_alt', wp_slash( $mosne_image['alt'] ) );
		wp_update_attachment_metadata( $mosne_id, wp_generate_attachment_metadata( $mosne_id, $mosne_file['file'] ) );
		if ( basename( get_attached_file( $mosne_id ) ) !== basename( $mosne_image['name'] ) ) {
			throw new Exception( "$mosne_image[name] got another name on the live site" );
		}
		unset( $mosne_ids[ "file:$mosne_image[name]" ], $mosne_ids[ "folder:$mosne_image[name]" ] );
	}
	mosne_files( true );

	// New items first, empty and as drafts: the other texts need their IDs. Parents before children.
	$mosne_drafts = array_keys( array_filter( $mosne_posts, 'is_null' ) );
	usort( $mosne_drafts, function ( $a, $b ) { return substr_count( $a, '/' ) <=> substr_count( $b, '/' ); } );
	foreach ( $mosne_drafts as $mosne_name ) {
		list( $mosne_type, $mosne_path ) = explode( ':', $mosne_name, 2 );
		$mosne_create = $mosne_new['items'][ $mosne_name ]['create'];
		$mosne_author = get_user_by( 'login', $mosne_create['author'] );
		$mosne_parent = str_contains( $mosne_path, '/' ) ? 'page:' . dirname( $mosne_path ) : '';
		$mosne_id     = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => $mosne_type,
					'post_status'    => 'draft',
					'post_name'      => basename( $mosne_path ),
					'post_title'     => $mosne_new['items'][ $mosne_name ]['fields']['Title'],
					'post_author'    => $mosne_author ? $mosne_author->ID : (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0],
					'post_parent'    => $mosne_parent ? ( $mosne_ids[ $mosne_parent ] ?? mosne_find( $mosne_parent )->ID ) : 0,
					'menu_order'     => $mosne_create['menu_order'],
					'comment_status' => $mosne_create['comment_status'],
					'ping_status'    => $mosne_create['ping_status'],
				)
			),
			true
		);
		if ( is_wp_error( $mosne_id ) ) {
			throw new Exception( $mosne_id->get_error_message() );
		}
		$mosne_before['created'][] = $mosne_id;
		$mosne_save();
		foreach ( array_filter( $mosne_create['keys'] ) as $mosne_key => $mosne_value ) {
			update_post_meta( $mosne_id, $mosne_key, $mosne_value );
		}
		$mosne_ids[ $mosne_name ]   = $mosne_id;
		$mosne_posts[ $mosne_name ] = get_post( $mosne_id );
	}

	foreach ( $mosne_posts as $mosne_name => $mosne_post ) {
		mosne_write( $mosne_post->ID, mosne_raw_in( $mosne_post->post_type, $mosne_new['items'][ $mosne_name ]['fields'], $mosne_ids, $mosne_missing ) );
	}
	// Online only when everything is in place.
	foreach ( $mosne_drafts as $mosne_name ) {
		$mosne_result = wp_update_post( array( 'ID' => $mosne_ids[ $mosne_name ], 'post_status' => 'publish', 'post_date' => $mosne_new['items'][ $mosne_name ]['create']['post_date'], 'post_date_gmt' => get_gmt_from_date( $mosne_new['items'][ $mosne_name ]['create']['post_date'] ), 'edit_date' => true ), true );
		if ( is_wp_error( $mosne_result ) ) {
			throw new Exception( $mosne_result->get_error_message() );
		}
	}
	foreach ( $mosne_posts as $mosne_name => $mosne_post ) {
		clean_post_cache( $mosne_post->ID );
		$mosne_post = get_post( $mosne_post->ID );
		if ( mosne_name( $mosne_post ) !== $mosne_name || 'publish' !== $mosne_post->post_status ) {
			throw new Exception( "$mosne_name did not get its address on the live site" );
		}
		$mosne_hash = mosne_hash( mosne_fields( $mosne_post, home_url() ) );
		if ( mosne_hash( $mosne_new['items'][ $mosne_name ]['fields'] ) !== $mosne_hash ) {
			throw new Exception( "$mosne_name is not the same as on the local site after saving" );
		}
		$mosne_before['after'][ $mosne_post->ID ] = $mosne_hash;
		// Every image size in the text must exist.
		mosne_text_in( mosne_image_addresses( $mosne_post->post_content, $mosne_new['images'] ), array(), $mosne_missing );
	}
	if ( $mosne_missing ) {
		throw new Exception( 'not on the live site after saving: ' . str_replace( array( "other\t", "image\t" ), '', implode( ', ', array_unique( $mosne_missing ) ) ) );
	}
	$mosne_save();
} catch ( Throwable $mosne_error ) {
	mosne_put_back( $mosne_before );
	WP_CLI::error( $mosne_error->getMessage() . '. The old version is back.' );
}
echo "published\n";
