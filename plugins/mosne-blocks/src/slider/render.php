<?php
/**
 * Renders the slider. The slides scroll by themselves, so they stay reachable
 * without JavaScript. The arrows and dots appear once view.js runs.
 *
 * Roles and names follow the W3C's grouped carousel pattern:
 * https://www.w3.org/WAI/ARIA/apg/patterns/carousel/
 *
 * @var array    $attributes The block attributes.
 * @var string   $content    The rendered slides.
 * @var WP_Block $block      The block instance.
 *
 * @package Mosne_Blocks
 */

defined( 'ABSPATH' ) || exit;

$mosne_blocks_count = count( $block->inner_blocks );
if ( ! $mosne_blocks_count ) {
	return;
}

$mosne_blocks_columns = min( 4, max( 1, (int) $attributes['columns'] ) );

// Numbers the slides. A slider inside a slide has already numbered its own.
$mosne_blocks_slides = new WP_HTML_Tag_Processor( $content );
$mosne_blocks_number = 0;
while ( $mosne_blocks_slides->next_tag( array( 'class_name' => 'wp-block-mosne-blocks-slide' ) ) ) {
	if ( null !== $mosne_blocks_slides->get_attribute( 'aria-roledescription' ) ) {
		continue;
	}
	++$mosne_blocks_number;
	$mosne_blocks_slides->set_attribute( 'role', 'group' );
	$mosne_blocks_slides->set_attribute( 'aria-roledescription', __( 'slide', 'mosne-blocks' ) );
	$mosne_blocks_slides->set_attribute(
		'aria-label',
		/* translators: 1: slide number, 2: number of slides. */
		sprintf( __( '%1$d of %2$d', 'mosne-blocks' ), $mosne_blocks_number, $mosne_blocks_count )
	);
}

// The same values as the getters in view.js, for the first paint.
$mosne_blocks_last = static function () {
	$context = wp_interactivity_get_context();
	return max( 0, $context['count'] - $context['visible'] );
};
wp_interactivity_state(
	'mosne-blocks/slider',
	array(
		'isAtStart'   => static fn() => wp_interactivity_get_context()['index'] <= 0,
		'isAtEnd'     => static fn() => wp_interactivity_get_context()['index'] >= $mosne_blocks_last(),
		'isCurrent'   => static fn() => wp_interactivity_get_context()['position'] === wp_interactivity_get_context()['index'],
		'isBeyondEnd' => static fn() => wp_interactivity_get_context()['position'] > $mosne_blocks_last(),
		'allVisible'  => static fn() => 0 === $mosne_blocks_last(),
	)
);

$mosne_blocks_context = array(
	'index'   => 0,
	'count'   => $mosne_blocks_count,
	'visible' => $mosne_blocks_columns,
	'isReady' => false,
	'status'  => '',
);
$mosne_blocks_label   = trim( $attributes['label'] );
?>
<div
	<?php
	echo get_block_wrapper_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the function.
		array(
			// A page landmark only when it has a name of its own to tell it apart.
			'role'                 => '' !== $mosne_blocks_label ? 'region' : 'group',
			'aria-roledescription' => __( 'carousel', 'mosne-blocks' ),
			'aria-label'           => '' !== $mosne_blocks_label ? $mosne_blocks_label : __( 'Slides', 'mosne-blocks' ),
			'style'                => '--mosne-slider-columns:' . $mosne_blocks_columns,
		)
	);
	?>
	data-wp-interactive="mosne-blocks/slider"
	<?php echo wp_interactivity_data_wp_context( $mosne_blocks_context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the function. ?>
	data-wp-init="callbacks.setup"
	data-wp-class--is-ready="context.isReady"
>
	<div
		class="wp-block-mosne-blocks-slider__track"
		role="group"
		aria-label="<?php esc_attr_e( 'Scrollable slides', 'mosne-blocks' ); ?>"
		tabindex="0"
		data-wp-on--scroll="actions.scrolled"
	><?php echo $mosne_blocks_slides->get_updated_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks. ?></div>
	<?php if ( $mosne_blocks_count > 1 && ( $attributes['showArrows'] || $attributes['showDots'] ) ) : ?>
		<div class="wp-block-mosne-blocks-slider__controls" data-wp-bind--hidden="state.allVisible">
			<?php if ( $attributes['showDots'] ) : ?>
				<div class="wp-block-mosne-blocks-slider__dots" role="group" aria-label="<?php esc_attr_e( 'Choose the slide to show', 'mosne-blocks' ); ?>">
					<?php for ( $mosne_blocks_position = 0; $mosne_blocks_position < $mosne_blocks_count; $mosne_blocks_position++ ) : ?>
						<button
							type="button"
							class="wp-block-mosne-blocks-slider__dot"
							aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: number of slides. */ __( 'Slide %1$d of %2$d', 'mosne-blocks' ), $mosne_blocks_position + 1, $mosne_blocks_count ) ); ?>"
							<?php echo wp_interactivity_data_wp_context( array( 'position' => $mosne_blocks_position ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the function. ?>
							data-wp-on--click="actions.select"
							data-wp-bind--aria-disabled="state.isCurrent"
							data-wp-bind--hidden="state.isBeyondEnd"
						></button>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
			<?php if ( $attributes['showArrows'] ) : ?>
				<div class="wp-block-mosne-blocks-slider__arrows">
					<button
						type="button"
						class="wp-block-mosne-blocks-slider__arrow is-previous"
						aria-label="<?php esc_attr_e( 'Previous slide', 'mosne-blocks' ); ?>"
						data-wp-on--click="actions.previous"
						data-wp-bind--aria-disabled="state.isAtStart"
					></button>
					<button
						type="button"
						class="wp-block-mosne-blocks-slider__arrow is-next"
						aria-label="<?php esc_attr_e( 'Next slide', 'mosne-blocks' ); ?>"
						data-wp-on--click="actions.next"
						data-wp-bind--aria-disabled="state.isAtEnd"
					></button>
				</div>
			<?php endif; ?>
			<span class="wp-block-mosne-blocks-slider__status" role="status" data-wp-text="context.status"></span>
		</div>
	<?php endif; ?>
</div>
