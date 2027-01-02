<?php
/**
 * The "manage consent" item of the footer menu, which opens the cookie banner
 * again. It replaces the plugin's own tab, which covered the search bar.
 *
 * In the menu it is a custom link to #manage-consent. Complianz only listens to
 * a button with its class, so the link becomes a button here.
 */

/**
 * Turn the link to #manage-consent into a button, or leave it out when there is
 * no cookie banner to open.
 *
 * @param string $block_content HTML of the menu item.
 * @param array  $block         Parsed block.
 *
 * @return string
 */
function mosne_manage_consent_button( string $block_content, array $block ): string {
	if ( '#manage-consent' !== ( $block['attrs']['url'] ?? '' ) ) {
		return $block_content;
	}

	if ( ! defined( 'CMPLZ_VERSION' ) ) {
		return '';
	}

	return (string) preg_replace(
		'#<a\b[^>]*>(.*?)</a>#s',
		'<button type="button" class="wp-block-navigation-item__content cmplz-manage-consent" aria-haspopup="dialog">$1</button>',
		$block_content,
		1
	);
}

add_filter( 'render_block_core/navigation-link', 'mosne_manage_consent_button', 10, 2 );
