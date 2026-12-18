<?php

defined('ABSPATH') || exit;

/**
 * The shared ACF render_callback of every block.
 *
 * 1. In the inserter preview, show preview.png when the block has one.
 * 2. Include render.php and call the closure it returns (normally the
 *    cb_render_block_wrapper() one-liner).
 * 3. Without a callable render.php, include template.php with no wrapper.
 */
function custom_render_block($block, $content = '', $is_preview = false, $post_id = 0, $wp_block = null, $context = []) {
    $block_dir = $block['path'] ?? '';
    $block_render_path = $block_dir . '/render.php';

    if ($is_preview && file_exists($block_dir . '/preview.png')) {
        editor_add_preview_image($block);
    }

    if (file_exists($block_render_path)) {
        $block_render_function = include $block_render_path;

        if (is_callable($block_render_function)) {
            block_render_template($block, $content, $is_preview, $block_render_function, $post_id);
            return;
        }
    }

    // No render.php: use the template on its own.
    block_render_template_default($block, $is_preview);
}

/**
 * Add the wrapper classes: `cb-block cb-<name>`.
 */
function block_include_params($block) {
    $cb_block_name = block_name_remove_namespace($block);
    $block['cb_block_classname'] = 'cb-block cb-' . $cb_block_name;
    return $block;
}

/**
 * Print preview.png for the block inserter's hover preview, and hide it in the editor canvas.
 *
 * @param array|string $block The block array, or (legacy) a plugin block name.
 */
function editor_add_preview_image($block) {
    if (is_string($block)) {
        $block = [
            'name' => $block,
            'path' => CB_BLOCKS_PATH . '/' . $block,
        ];
    }

    $preview_url = cb_get_block_asset_url($block, 'preview.png');

    if (!$preview_url) {
        return;
    }

    echo '<img class="block-preview-image" width="100%" src="' . esc_url($preview_url) . '" alt="">';
    echo "<style>
            /* In the editor canvas: hide the preview image */
            .wp-block .block-preview-image {
                display: none;
            }
            body.block-editor-iframe__body {
                background-color: #000;
                padding: 0 !important;
            }
            /* In the inserter hover preview: show only the image */
            body.block-editor-iframe__body .block-preview-image {
                display: block;
            }
            .block-editor-block-list__block {
                margin: 0 !important;
                max-width: unset;
            }
            body.block-editor-iframe__body .block-preview-image ~ * {
                display: none;
            }
        </style>";
}

/**
 * Call the render.php closure. In the editor, also print the block's script.js inline
 * so the preview behaves like the front end.
 */
function block_render_template($block, $content, $is_preview, $block_render_function, $post_id = 0) {
    $block_render_function(block_include_params($block), $content, $is_preview, $post_id);

    if (!$is_preview) {
        return;
    }

    $block_script_path = ($block['path'] ?? '') . '/script.js';

    if (file_exists($block_script_path)) {
        echo '<script>' . file_get_contents($block_script_path) . '</script>';
    }
}

/**
 * Include template.php without the wrapper (used when the block has no render.php).
 */
function block_render_template_default($block, $is_preview = false) {
    $block_template_path = ($block['path'] ?? '') . '/template.php';

    if (file_exists($block_template_path)) {
        $fields = cb_get_block_fields($block);
        include $block_template_path;
        return;
    }

    if (is_admin() || $is_preview) {
        echo esc_html('Custom Blocks: template.php not found for ' . ($block['name'] ?? 'unknown block'));
    }
}

/**
 * Render the block inside templates/block-wrapper.php: <section id class style>.
 * The usual body of a block's render.php.
 */
function cb_render_block_wrapper($block) {
    $block_wrapper_template_path = cb_locate_template('block-wrapper');

    if (!$block_wrapper_template_path) {
        return;
    }

    if (!isset($block['cb_block_classname'])) {
        $block = block_include_params($block);
    }

    if (!isset($block['index'])) {
        $block['index'] = cb_get_current_block_index();
    }

    include $block_wrapper_template_path;
}

/**
 * Include the block's template.php with `$block`, `$fields` and `$controller` in scope.
 */
function block_render_template_front($block, $fields, $controller = null) {
    $block_template_path = ($block['path'] ?? '') . '/template.php';

    if (!file_exists($block_template_path)) {
        return;
    }

    include $block_template_path;
}
