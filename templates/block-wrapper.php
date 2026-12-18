<?php
    /**
     * The wrapper of every block rendered with cb_render_block_wrapper().
     * Override it with `custom-blocks/block-wrapper.php` in the (child) theme.
     *
     * @var array $block The ACF block array, with `cb_block_classname` and `index`.
     */

    defined('ABSPATH') || exit;

    $controller = new \CustomBlocks\BlockController(
        $block,
        cb_get_block_fields($block),
        get_field('block-settings')
    );

    $attributes = $controller->get_attributes();
    $style = $controller->get_style();
?>

<section
    id="cb-<?= esc_attr($controller->get_block('index')) ?>"
    class="<?= esc_attr($controller->get_class_names()) ?>"
    <?php if ($style !== '') { ?>style="<?= esc_attr($style) ?>"<?php } ?>
    <?= $attributes ?>
>
    <?php
        block_render_template_front(
            $controller->get_block(),
            $controller->get_fields(),
            $controller
        );
    ?>
</section>
