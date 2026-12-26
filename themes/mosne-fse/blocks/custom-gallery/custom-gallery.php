<?php
/**
 * Custom gallery Block Template.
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
if (!empty($block['anchor'])) {
    $anchor = 'id="' . esc_attr($block['anchor']) . '" ';
}

// Create class attribute allowing for custom "className" and "align" values.
$class_name = 'block-works';
if (!empty($block['className'])) {
    $class_name .= ' ' . $block['className'];
}
if (!empty($block['align'])) {
    $class_name .= ' align' . $block['align'];
}

$images = array_values(array_filter((array) get_field('images', get_the_id())));
$color = get_field('color', get_the_id());
$theme_color = (!empty($color)) ? "--carousel--theme--color: $color" : '';
$extra_attrs['class'] = $className ?? '';
$extra_attrs['style'] = $theme_color ?? '';

$count = count($images);

// The same values as the getters in view.js, for the first paint.
wp_interactivity_state('mosne-fse/custom-gallery', [
    'number'    => static fn() => wp_interactivity_get_context()['index'] + 1,
    'isAtStart' => static fn() => 0 === wp_interactivity_get_context()['index'],
    'isAtEnd'   => static fn() => wp_interactivity_get_context()['index'] >= wp_interactivity_get_context()['count'] - 1,
    'isCurrent' => static fn() => wp_interactivity_get_context()['position'] === wp_interactivity_get_context()['index'],
]);
?>
<div <?php echo $anchor; ?> <?php echo get_block_wrapper_attributes($extra_attrs); ?>>
    <?php if ($is_preview) : ?>
       Gallery
    <?php endif; ?>
    <?php if ($images) : ?>
        <?php // Roles and names follow https://www.w3.org/WAI/ARIA/apg/patterns/carousel/ ?>
        <section
            class="m-carousel"
            aria-roledescription="<?php esc_attr_e('carousel', 'mosne'); ?>"
            aria-label="<?php esc_attr_e('Project images', 'mosne'); ?>"
            data-wp-interactive="mosne-fse/custom-gallery"
            <?php echo wp_interactivity_data_wp_context(['index' => 0, 'count' => $count]); ?>
        >
            <div class="m-carousel__rel m-carousel__noscrollbar">
                <div class="m-carousel__nav">
                    <button type="button" class="m-carousel__button m-carousel__prev" aria-label="<?php esc_attr_e('Previous image', 'mosne'); ?>" data-wp-on--click="actions.previous" data-wp-bind--hidden="state.isAtStart">Prev</button>
                    <button type="button" class="m-carousel__button m-carousel__next" aria-label="<?php esc_attr_e('Next image', 'mosne'); ?>" data-wp-on--click="actions.next" data-wp-bind--hidden="state.isAtEnd">Next</button>
                </div>
                <div
                    class="m-carousel__wrapper"
                    role="group"
                    aria-label="<?php esc_attr_e('Scrollable images', 'mosne'); ?>"
                    <?php echo $count > 1 ? 'tabindex="0"' : ''; ?>
                    data-wp-on--scroll="actions.scrolled"
                >
                    <?php foreach ($images as $key => $img) : ?>
                        <div
                            class="m-carousel__slide"
                            role="group"
                            aria-roledescription="<?php esc_attr_e('slide', 'mosne'); ?>"
                            aria-label="<?php echo esc_attr(sprintf(/* translators: 1: image number, 2: number of images. */ __('%1$d of %2$d', 'mosne'), $key + 1, $count)); ?>"
                        >
                            <div class="m-carousel__content">
                                <?php echo mosne_image($img, 'large', 'figure', true); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="m-carousel__dots" role="group" aria-label="<?php esc_attr_e('Choose the image to show', 'mosne'); ?>">
                    <?php for ($position = 0; $position < $count; $position++) : ?>
                        <button
                            type="button"
                            class="m-carousel__dot"
                            <?php echo wp_interactivity_data_wp_context(['position' => $position]); ?>
                            data-wp-on--click="actions.select"
                            data-wp-bind--aria-current="state.isCurrent"
                        ><span class="sr-only"><?php echo esc_html(sprintf(/* translators: %d: image number. */ __('Go to image %d', 'mosne'), $position + 1)); ?></span></button>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="m-carousel__counter" aria-live="polite" aria-atomic="true">
                <span class="m-carousel__current" data-wp-text="state.number"></span>
                <span class="m-carousel__separator">/</span>
                <span class="m-carousel__tot"><?php echo (int) $count; ?></span>
            </div>
        </section>
    <?php endif; ?>
</div>
