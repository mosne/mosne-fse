<?php
/**
 * Title: Search bar
 * Slug: mosne-fse/hidden-search-bar
 * Inserter: no
 * Description: A search button that opens into a field. The Search bar template part shows it at the bottom of the screen, on every page with the footer.
 */
?>
<!-- wp:group {"metadata":{"name":"<?php echo esc_attr_x( 'Search bar', 'Name of the search bar group', 'mosne' ); ?>"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)"><!-- wp:search {"label":"<?php esc_attr_e( 'Search', 'mosne' ); ?>","showLabel":false,"placeholder":"<?php esc_attr_e( 'Search', 'mosne' ); ?>","buttonText":"<?php esc_attr_e( 'Search', 'mosne' ); ?>","buttonPosition":"button-only","buttonUseIcon":true} /--></div>
<!-- /wp:group -->
