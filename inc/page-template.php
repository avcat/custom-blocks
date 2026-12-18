<?php

defined('ABSPATH') || exit;

/*
 * Optional "Custom Blocks" page template for CB_TEMPLATE_POST_TYPES:
 * header, the post content in <main class="cb-main">, footer.
 * Block assets load on any page with ACF blocks; the template is not needed for that.
 */

const CB_PAGE_TEMPLATE = 'template-custom-blocks.php';

function cb_init_page_template() {
    add_filter('theme_templates', 'cb_add_page_template', 10, 4);
    add_filter('template_include', 'cb_include_page_template');
}

function cb_add_page_template($post_templates, $wp_theme = null, $post = null, $post_type = null) {
    if (in_array($post_type, (array) CB_TEMPLATE_POST_TYPES, true)) {
        $post_templates[CB_PAGE_TEMPLATE] = __('Custom Blocks', 'custom-blocks');
    }

    return $post_templates;
}

function cb_include_page_template($template) {
    if (!cb_is_custom_blocks_template()) {
        return $template;
    }

    $page_template = cb_locate_template('template-custom-blocks');

    return $page_template ?: $template;
}

/**
 * True on a singular post that uses the "Custom Blocks" page template.
 */
function cb_is_custom_blocks_template() {
    if (!is_singular()) {
        return false;
    }

    return basename((string) get_page_template_slug(get_queried_object_id())) === CB_PAGE_TEMPLATE;
}
