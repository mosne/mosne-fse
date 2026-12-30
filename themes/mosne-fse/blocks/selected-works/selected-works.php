<?php
/**
 * Works Block Template.
 *
 * @param array $block The block settings and attributes.
 * @param string $content The block inner HTML (empty).
 * @param bool $is_preview True during backend preview render.
 * @param int $post_id The post ID the block is rendering content against.
 *          This is either the post ID currently being displayed inside a query loop,
 *          or the post ID of the post hosting this block.
 * @param array $context The context provided to the block by the post or it's parent block.
 */

// Support custom "anchor" values.
$anchor = '';
if ( ! empty( $block['anchor'] ) ) {
	$anchor = 'id="' . esc_attr( $block['anchor'] ) . '" ';
}
// Works shown for each category. The columns in style.scss go with these numbers.
$max_items         = 5;
$max_items_desktop = 6;
?>
<div <?php echo $anchor; ?> <?php echo get_block_wrapper_attributes(); ?>>
	<section
		class="selected-works"
		data-wp-interactive="mosne-fse/selected-works"
		<?php echo wp_interactivity_data_wp_context( [ 'label' => '', 'transform' => '' ] ); ?>
	>
		<?php if ( have_rows( 'taxonomies_order' ) ): ?>
			<ul class="selected-works__row has-tertiary-background-color">
				<?php while ( have_rows( 'taxonomies_order' ) ): the_row();
					$selected_works = get_sub_field( 'selected_works' ) ?: [];
					$color_class    = get_sub_field( 'color_class' );
					$counter        = 0;
					?>
					<li class="selected-works__tax">
						<p class="selected-works__tax-label">
							<a href="<?php echo esc_url( get_sub_field( 'link' ) ?? '' ); ?>">
								<?php echo esc_html( get_sub_field( 'title' ) ?? '' ); ?>
							</a>
						</p>
					</li>
					<?php foreach ( $selected_works as $selected_work ) : ?>
						<?php
						$visibility_class = '';
						if ( $counter >= $max_items_desktop ) {
							$visibility_class = ' selected-works__item-nope';
						} elseif ( $counter >= $max_items ) {
							$visibility_class = ' selected-works__item-desktop';
						}
						?>
						<li class="selected-works__item <?php echo esc_attr( $color_class ); echo esc_attr( $visibility_class); ?>">
							<a href="<?php echo esc_url( get_permalink( $selected_work) ); ?>"
							   class="selected-works__link"
							   aria-label="<?php echo esc_attr( get_the_title( $selected_work ) ); ?>"
							   data-wp-on--pointerenter="actions.enter"
							   data-wp-on--pointerleave="actions.leave"
							   data-wp-on--focus="actions.focus"
							></a>
						</li>
					<?php $counter++; endforeach;
					// reset counter
					$counter = 0;
				endwhile; ?>
			</ul>
		<?php endif; ?>
		<?php // For sighted visitors only: the links already carry the names. ?>
		<div
			class="selected-works__tooltip"
			aria-hidden="true"
			data-wp-style--transform="context.transform"
		><strong class="selected-works__tooltip-label" data-wp-text="context.label"></strong></div>
	</section>
</div>
