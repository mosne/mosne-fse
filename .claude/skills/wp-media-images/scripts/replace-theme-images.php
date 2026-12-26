<?php
/**
 * Moves the theme images used by a page's Image blocks to the Media Library.
 *
 * Usage: wp eval-file replace-theme-images.php <page-id> [apply]
 * Without "apply", it only lists the changes.
 */

defined( 'WP_CLI' ) || exit;

$page_id = (int) ( $args[0] ?? 0 );
$apply   = 'apply' === ( $args[1] ?? '' );
$page    = get_post( $page_id );

if ( ! $page ) {
	WP_CLI::error( 'Give the ID of an existing page.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * Returns the theme file behind a URL, or an empty string.
 *
 * Only the path is compared, so a page copied from another address still works.
 */
$theme_file = static function ( $url ) {
	$path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	if ( ! preg_match( '#/themes/(.+\.(?:webp|avif|jpe?g|png|gif))$#i', $path, $match ) ) {
		return '';
	}
	$root = realpath( get_theme_root() );
	$file = realpath( $root . '/' . $match[1] );
	// A theme can be a symlink, so check for ".." instead of comparing with the root.
	return $file && false === strpos( $match[1], '..' ) ? $file : '';
};

$uploaded = array();

/** Uploads a file once, and reuses the upload of an earlier run. */
$upload = static function ( $file, $alt ) use ( &$uploaded, $page_id ) {
	$source = basename( dirname( $file ) ) . '/' . basename( $file ) . ':' . md5_file( $file );
	if ( isset( $uploaded[ $source ] ) ) {
		return $uploaded[ $source ];
	}
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_theme_image_source',
			'meta_value'     => $source,
		)
	);
	if ( $found ) {
		$uploaded[ $source ] = $found[0];
		return $found[0];
	}
	$temp = wp_tempnam( basename( $file ) );
	copy( $file, $temp );
	$id = media_handle_sideload(
		array(
			'name'     => basename( $file ),
			'tmp_name' => $temp,
		),
		$page_id
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $temp );
		WP_CLI::error( basename( $file ) . ': ' . $id->get_error_message() . ' The page was not changed.' );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
	update_post_meta( $id, '_theme_image_source', wp_slash( $source ) );
	$uploaded[ $source ] = $id;
	return $id;
};

$count = 0;

$walk = static function ( $blocks ) use ( &$walk, &$count, $theme_file, $upload, $apply ) {
	foreach ( $blocks as &$block ) {
		if ( $block['innerBlocks'] ) {
			$block['innerBlocks'] = $walk( $block['innerBlocks'] );
		}
		if ( 'core/image' !== $block['blockName'] ) {
			if ( ! empty( $block['attrs']['url'] ) && $theme_file( $block['attrs']['url'] ) ) {
				WP_CLI::warning( $block['blockName'] . ' uses ' . $block['attrs']['url'] . '. Change it by hand.' );
			}
			continue;
		}
		$html = new WP_HTML_Tag_Processor( $block['innerHTML'] );
		if ( ! $html->next_tag( 'img' ) ) {
			continue;
		}
		$url  = (string) $html->get_attribute( 'src' );
		$file = $theme_file( $url );
		if ( ! $file ) {
			if ( false !== strpos( $url, '/themes/' ) ) {
				WP_CLI::warning( "File not found for $url. Change it by hand." );
			}
			continue;
		}
		++$count;
		if ( ! $apply ) {
			WP_CLI::log( 'Would upload ' . basename( $file ) );
			continue;
		}
		$size = $block['attrs']['sizeSlug'] ?? 'full';
		$id   = $upload( $file, (string) $html->get_attribute( 'alt' ) );
		$html->set_attribute( 'src', wp_get_attachment_image_url( $id, $size ) );
		foreach ( iterator_to_array( $html->class_list() ) as $class ) {
			if ( 0 === strpos( $class, 'wp-image-' ) ) {
				$html->remove_class( $class );
			}
		}
		$html->add_class( "wp-image-$id" );
		$block['attrs']['id']  = $id;
		$block['innerHTML']    = $html->get_updated_html();
		$block['innerContent'] = array( $block['innerHTML'] );
		WP_CLI::log( basename( $file ) . " is now attachment $id" );
	}
	return $blocks;
};

$blocks = $walk( parse_blocks( $page->post_content ) );

if ( ! $count ) {
	WP_CLI::success( 'No Image block uses a theme image.' );
} elseif ( ! $apply ) {
	WP_CLI::success( "$count images to replace. Add \"apply\" to do it." );
} else {
	// WP-CLI runs without a user, so WordPress would filter the page's HTML.
	kses_remove_filters();
	$result = wp_update_post(
		array(
			'ID'           => $page_id,
			'post_content' => wp_slash( serialize_blocks( $blocks ) ),
		),
		true
	);
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( $result->get_error_message() );
	}
	WP_CLI::success( "$count images replaced in page $page_id." );
}
