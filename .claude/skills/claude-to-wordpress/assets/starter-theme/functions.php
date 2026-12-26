<?php
/**
 * Theme functions.
 *
 * @package my-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		// editor.css repairs what the Gutenberg canvas breaks by forcing
		// position:relative on every block.
		add_editor_style( array( 'style.css', 'assets/editor.css' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$version = wp_get_theme()->get( 'Version' );

		// Replace with the families chosen in the design plan.
		wp_enqueue_style(
			'my-theme-fonts',
			'https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);

		wp_enqueue_style( 'my-theme', get_stylesheet_uri(), array( 'my-theme-fonts' ), $version );

		// Never enqueue a missing file: it would 404 on every page.
		if ( file_exists( get_theme_file_path( 'assets/app.js' ) ) ) {
			wp_enqueue_script(
				'my-theme',
				get_theme_file_uri( 'assets/app.js' ),
				array(),
				$version,
				array( 'strategy' => 'defer' )
			);
		}
	}
);

/**
 * Load the fonts in the editor too, so it matches the site.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_style(
			'my-theme-editor-fonts',
			'https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category(
			'my-theme',
			array( 'label' => __( 'My Theme', 'my-theme' ) )
		);
	}
);
