<?php
/**
 * The call to action above the footer.
 */

/**
 * Hides a section whose button opens the page the visitor is already on:
 * on the contact page, "Tell us about your project" would lead nowhere.
 */
function mosne_hide_call_to_action_to_itself( $html ) {
	if ( ! is_page() || ! str_contains( $html, 'wp-block-button__link' ) ) {
		return $html;
	}

	$current = untrailingslashit( get_permalink( get_queried_object_id() ) );
	$tags    = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( array( 'tag_name' => 'a', 'class_name' => 'wp-block-button__link' ) ) ) {
		if ( untrailingslashit( (string) $tags->get_attribute( 'href' ) ) === $current ) {
			return '';
		}
	}
	return $html;
}
add_filter( 'render_block_core/group', 'mosne_hide_call_to_action_to_itself' );
