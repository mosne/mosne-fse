<?php
/**
 * The search bar pinned to the bottom of the screen, as in the Ipsum theme.
 *
 * Block hooks place the Search bar template part after the footer in every
 * template, including the ones saved in the Site Editor, where it can be moved
 * or removed.
 */

/**
 * Style that pins a template part to the bottom of the screen. The rules are in
 * assets/scss/blocks/_search-bar.scss.
 *
 * @return void
 */
function mosne_search_bar_style(): void {
	register_block_style(
		'core/template-part',
		[
			'name'  => 'sticky-bottom',
			'label' => __( 'Pinned to bottom', 'mosne' ),
		]
	);
}

add_action( 'init', 'mosne_search_bar_style' );

/**
 * Offer a template part after each template part of a template.
 *
 * @param string[]                        $hooked_blocks Block names hooked at this place.
 * @param string                          $position      Place relative to the anchor block.
 * @param string|null                     $anchor_block  Name of the anchor block.
 * @param WP_Block_Template|WP_Post|array $context       Template, post or pattern the blocks are in.
 *
 * @return string[]
 */
function mosne_search_bar_hook( $hooked_blocks, $position, $anchor_block, $context ) {
	if ( 'after' === $position && 'core/template-part' === $anchor_block && $context instanceof WP_Block_Template && 'wp_template' === $context->type ) {
		$hooked_blocks[] = 'core/template-part';
	}

	return $hooked_blocks;
}

add_filter( 'hooked_block_types', 'mosne_search_bar_hook', 10, 4 );

/**
 * Keep it after the footer only, and make it the Search bar.
 *
 * @param array|null $hooked_block Hooked block, or null to leave it out.
 * @param string     $block_type   Name of the hooked block.
 * @param string     $position     Place relative to the anchor block.
 * @param array      $anchor_block Anchor block.
 *
 * @return array|null
 */
function mosne_search_bar_block( $hooked_block, $block_type, $position, $anchor_block ) {
	if ( null === $hooked_block || 'after' !== $position || 'core/template-part' !== $anchor_block['blockName'] ) {
		return $hooked_block;
	}

	if ( 'footer' !== ( $anchor_block['attrs']['slug'] ?? '' ) ) {
		return null;
	}

	$hooked_block['attrs'] = [
		'slug'      => 'search-bar',
		'theme'     => get_stylesheet(),
		'className' => 'is-style-sticky-bottom',
	];

	return $hooked_block;
}

add_filter( 'hooked_block_core/template-part', 'mosne_search_bar_block', 10, 4 );
