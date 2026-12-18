<?php

defined('ABSPATH') || exit;

/**
 * `acf/cta-link` -> `cta-link`.
 */
function block_name_remove_namespace($block) {
    $block_name = $block['name'] ?? '';
    $slash_index = strpos($block_name, '/');

    if ($slash_index === false) {
        return $block_name;
    }

    return substr($block_name, $slash_index + 1);
}

/**
 * `hero-banner` -> `Hero Banner`.
 */
function cb_unslugify($block_name) {
    $words = explode('-', $block_name);
    $words = array_map('ucfirst', $words);
    return implode(' ', $words);
}

/**
 * True for block names in the `acf/` namespace.
 */
function cb_is_acf_block_name($block_name) {
    return is_string($block_name) && str_starts_with($block_name, 'acf/');
}

/**
 * The block's content fields: the ACF group `block`, filterable with `cb_block_fields`.
 * Call it while the block renders (ACF has set up the block's data then).
 */
function cb_get_block_fields($block = []) {
    return apply_filters('cb_block_fields', get_field('block'), $block);
}

/**
 * Public URL of a file inside a block folder, or false when the file does not exist.
 * Works for blocks from any source (plugin, parent theme, child theme, custom).
 */
function cb_get_block_asset_url($block, $asset_name) {
    $block_dir = $block['path'] ?? '';

    if (!$block_dir || !file_exists($block_dir . '/' . $asset_name)) {
        return false;
    }

    if (!empty($block['url'])) {
        return $block['url'] . '/' . $asset_name;
    }

    // A block array without a URL: assume the plugin's own blocks folder.
    return CB_BLOCKS_URL . '/' . block_name_remove_namespace($block) . '/' . $asset_name;
}

/**
 * Find a template: `custom-blocks/<name>.php` in the child or parent theme first,
 * then the plugin's `templates/<name>.php`. Returns '' when none exists.
 */
function cb_locate_template($name) {
    $theme_template = locate_template(['custom-blocks/' . $name . '.php']);

    if ($theme_template) {
        return $theme_template;
    }

    $plugin_template = CB_TEMPL_PATH . '/' . $name . '.php';

    return file_exists($plugin_template) ? $plugin_template : '';
}

/**
 * Include a template part with `$args` in scope. See cb_locate_template().
 */
function cb_get_template($name, $args = []) {
    $template_path = cb_locate_template($name);

    if (!$template_path) {
        return;
    }

    include $template_path;
}
