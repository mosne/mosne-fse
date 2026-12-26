<?php
/**
 * Plugin Name: Mosne Works
 * Description: Adds the Works post type, for portfolio projects.
 * Version: 1.0.0
 * Requires at least: 7.2
 * Requires PHP: 7.4
 * Author: Mosne
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mosne-works
 *
 * @package Mosne_Works
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the admin menu icon: a framed picture on top of a stack.
 *
 * WordPress recolors the fill to match the admin color scheme, but only in a
 * base64 SVG.
 *
 * @since 1.0.0
 *
 * @return string The icon as a data URI.
 */
function mosne_works_menu_icon() {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M6 1.5h8V3H6zM4 4h12v1.5H4zM3.5 6.5h13A1.5 1.5 0 0 1 18 8v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 2 17V8a1.5 1.5 0 0 1 1.5-1.5zM3.5 8v7.5l4-4 3 3 2-2 4 4V8zM13 9a1.25 1.25 0 1 0 0 2.5A1.25 1.25 0 0 0 13 9z"/></svg>';

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encodes the static icon above.
	return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

/**
 * Registers the Works post type.
 *
 * Works are stored under the "works" key. Changing it hides existing works.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mosne_works_register_post_type() {
	register_post_type(
		'works',
		array(
			'labels'       => array(
				'name'                     => _x( 'Works', 'Post type general name', 'mosne-works' ),
				'singular_name'            => _x( 'Work', 'Post type singular name', 'mosne-works' ),
				'add_new'                  => __( 'Add Work', 'mosne-works' ),
				'add_new_item'             => __( 'Add Work', 'mosne-works' ),
				'edit_item'                => __( 'Edit Work', 'mosne-works' ),
				'new_item'                 => __( 'New Work', 'mosne-works' ),
				'view_item'                => __( 'View Work', 'mosne-works' ),
				'view_items'               => __( 'View Works', 'mosne-works' ),
				'search_items'             => __( 'Search Works', 'mosne-works' ),
				'not_found'                => __( 'No works found.', 'mosne-works' ),
				'not_found_in_trash'       => __( 'No works found in Trash.', 'mosne-works' ),
				'all_items'                => __( 'All Works', 'mosne-works' ),
				'archives'                 => __( 'Works', 'mosne-works' ),
				'attributes'               => __( 'Work Attributes', 'mosne-works' ),
				'insert_into_item'         => __( 'Insert into work', 'mosne-works' ),
				'uploaded_to_this_item'    => __( 'Uploaded to this work', 'mosne-works' ),
				'filter_items_list'        => __( 'Filter works list', 'mosne-works' ),
				'items_list_navigation'    => __( 'Works list navigation', 'mosne-works' ),
				'items_list'               => __( 'Works list', 'mosne-works' ),
				'item_published'           => __( 'Work published.', 'mosne-works' ),
				'item_published_privately' => __( 'Work published privately.', 'mosne-works' ),
				'item_reverted_to_draft'   => __( 'Work reverted to draft.', 'mosne-works' ),
				'item_trashed'             => __( 'Work trashed.', 'mosne-works' ),
				'item_scheduled'           => __( 'Work scheduled.', 'mosne-works' ),
				'item_updated'             => __( 'Work updated.', 'mosne-works' ),
				'item_link'                => _x( 'Work Link', 'Navigation link block title', 'mosne-works' ),
				'item_link_description'    => _x( 'A link to a work.', 'Navigation link block description', 'mosne-works' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array(
				'slug'       => 'works',
				'with_front' => false,
			),
			// The block editor and the Query Loop block need REST access.
			'show_in_rest' => true,
			'menu_icon'    => mosne_works_menu_icon(),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);
}
add_action( 'init', 'mosne_works_register_post_type' );

/**
 * Registers the post type, then rebuilds the permalinks so /works/ responds at once.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mosne_works_activate() {
	mosne_works_register_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'mosne_works_activate' );

/**
 * Removes the /works/ permalinks. The works stay in the database.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mosne_works_deactivate() {
	unregister_post_type( 'works' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'mosne_works_deactivate' );
