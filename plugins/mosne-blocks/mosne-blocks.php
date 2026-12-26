<?php
/**
 * Plugin Name: Mosne Blocks
 * Description: Adds our custom blocks to the editor.
 * Version: 0.1.0
 * Requires at least: 7.2
 * Requires PHP: 7.4
 * Author: Mosne
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mosne-blocks
 *
 * @package Mosne_Blocks
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers every compiled block in build/.
 *
 * The folder isn't in Git. "npm run build" creates it once there is a block.
 *
 * @since 0.1.0
 *
 * @return void
 */
function mosne_blocks_register_blocks() {
	$manifest = __DIR__ . '/build/blocks-manifest.php';

	if ( file_exists( $manifest ) ) {
		wp_register_block_types_from_metadata_collection( __DIR__ . '/build', $manifest );
	}
}
add_action( 'init', 'mosne_blocks_register_blocks' );
