<?php
/**
 * Renders the button and its window, a native dialog element: the browser keeps
 * the focus inside it, closes it with Escape, and gives the focus back to the
 * button. The content is in the page from the start, so search engines read it.
 *
 * Follows the W3C's modal dialog pattern:
 * https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/
 *
 * @var array  $attributes The block attributes.
 * @var string $content    The rendered content.
 *
 * @package Mosne_Blocks
 */

defined( 'ABSPATH' ) || exit;

$mosne_blocks_label = trim( wp_kses( $attributes['label'], array() ) );
if ( '' === $mosne_blocks_label ) {
	return;
}

$mosne_blocks_title_id = wp_unique_id( 'mosne-modal-title-' );
?>
<div
	<?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the function. ?>
	data-wp-interactive="mosne-blocks/modal"
>
	<button
		type="button"
		class="wp-block-mosne-blocks-modal__button"
		aria-haspopup="dialog"
		data-wp-on--click="actions.open"
	><?php echo $mosne_blocks_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Went through wp_kses(). ?></button>
	<dialog
		class="wp-block-mosne-blocks-modal__dialog"
		aria-labelledby="<?php echo esc_attr( $mosne_blocks_title_id ); ?>"
		data-wp-on--click="actions.closeFromBackdrop"
	>
		<div class="wp-block-mosne-blocks-modal__content">
			<h3 class="wp-block-mosne-blocks-modal__title" id="<?php echo esc_attr( $mosne_blocks_title_id ); ?>"><?php echo $mosne_blocks_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Went through wp_kses(). ?></h3>
			<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks. ?>
			<button
				type="button"
				class="wp-block-mosne-blocks-modal__close"
				aria-label="<?php esc_attr_e( 'Close', 'mosne-blocks' ); ?>"
				data-wp-on--click="actions.close"
			></button>
		</div>
	</dialog>
</div>
