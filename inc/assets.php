<?php

defined('ABSPATH') || exit;

use CustomBlocks\BlockController;

/*
 * Block CSS and JS are global: every block's style.css and script.js is
 * concatenated and printed inline, after css/global-blocks.css.
 * Scope each block's styles under `.cb-<name>`.
 */

function cb_init_assets() {
    add_action('wp_enqueue_scripts', 'cb_enqueue_front_assets');
    add_action('enqueue_block_assets', 'cb_enqueue_editor_assets');
}

/**
 * Front end: only when the page needs the blocks (see cb_should_enqueue_assets()).
 */
function cb_enqueue_front_assets() {
    if (!cb_should_enqueue_assets()) {
        return;
    }

    cb_output_css_js_front();
}

/**
 * Editor: always, plus css/override-admin-styles.css.
 * `enqueue_block_assets` also reaches the iframed editor canvas.
 */
function cb_enqueue_editor_assets() {
    if (!is_admin()) {
        return;
    }

    wp_enqueue_style('override-admin-styles', CB_CSS_DIR . '/override-admin-styles.css', [], CB_VERSION);

    cb_output_css_js_front();
}

/**
 * True when the current request shows ACF blocks: the queried post contains
 * `wp:acf/` blocks or uses the "Custom Blocks" page template.
 * Filter `cb_enqueue_assets` to force it, e.g. on archives that render blocks.
 */
function cb_should_enqueue_assets() {
    $enqueue = cb_is_custom_blocks_template() || BlockController::does_page_contain_acf_blocks();

    return (bool) apply_filters('cb_enqueue_assets', $enqueue);
}

/**
 * Every block's style.css, in block order. Filterable with `cb_blocks_css`.
 */
function cb_get_blocks_css() {
    return apply_filters('cb_blocks_css', cb_concat_blocks_files('style.css'));
}

/**
 * Every block's script.js, in block order. Filterable with `cb_blocks_js`.
 */
function cb_get_blocks_js() {
    return apply_filters('cb_blocks_js', cb_concat_blocks_files('script.js'));
}

function cb_concat_blocks_files($file_name) {
    $contents = '';

    foreach (cb_get_blocks() as $block) {
        $file_path = $block['path'] . '/' . $file_name;

        if (file_exists($file_path)) {
            $contents .= file_get_contents($file_path) . "\n";
        }
    }

    return $contents;
}

/**
 * Enqueue css/global-blocks.css with all block CSS inline after it, and all
 * block JS inline in the footer. Handles: `global-blocks-css`, `global-blocks-js`.
 */
function cb_output_css_js_front() {
    static $done = false;

    if ($done) {
        return;
    }

    $done = true;

    wp_enqueue_style('global-blocks-css', CB_CSS_DIR . '/global-blocks.css', [], CB_VERSION);

    $blocks_css = cb_get_blocks_css();

    if ($blocks_css !== '') {
        wp_add_inline_style('global-blocks-css', $blocks_css);
    }

    $blocks_js = cb_get_blocks_js();

    if ($blocks_js !== '') {
        wp_register_script('global-blocks-js', false, [], CB_VERSION, true);
        wp_add_inline_script('global-blocks-js', $blocks_js);
        wp_enqueue_script('global-blocks-js');
    }
}
