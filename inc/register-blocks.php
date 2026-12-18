<?php

defined('ABSPATH') || exit;

/**
 * Hook block discovery and registration. Called from cb_boot() when ACF Pro is active.
 */
function cb_init_blocks() {
    add_filter('block_categories_all', 'cb_add_block_category');
    add_action('acf/init', 'cb_register_blocks');
    add_filter('acf/settings/load_json', 'cb_acf_load_json_paths');

    cb_include_blocks_logic();
}

/**
 * Folders that hold blocks, in order. A block in a later folder replaces
 * a block with the same name from an earlier one.
 *
 * Default: the plugin's blocks/, then the parent theme's blocks/, then the
 * child theme's blocks/ (only when a child theme is active).
 *
 * @return array<int, array{path: string, url: string, source: string}>
 */
function cb_get_blocks_dirs() {
    $dirs = [
        [
            'path' => CB_BLOCKS_PATH,
            'url' => CB_BLOCKS_URL,
            'source' => 'plugin',
        ],
        [
            'path' => get_template_directory() . '/blocks',
            'url' => get_template_directory_uri() . '/blocks',
            'source' => 'parent',
        ],
    ];

    if (get_stylesheet_directory() !== get_template_directory()) {
        $dirs[] = [
            'path' => get_stylesheet_directory() . '/blocks',
            'url' => get_stylesheet_directory_uri() . '/blocks',
            'source' => 'child',
        ];
    }

    $dirs = apply_filters('cb_blocks_dirs', $dirs);

    $valid_dirs = [];

    foreach ((array) $dirs as $dir) {
        if (empty($dir['path']) || !is_dir($dir['path'])) {
            continue;
        }

        $valid_dirs[] = [
            'path' => untrailingslashit($dir['path']),
            'url' => untrailingslashit($dir['url'] ?? ''),
            'source' => $dir['source'] ?? 'custom',
        ];
    }

    return $valid_dirs;
}

/**
 * Every block folder found in cb_get_blocks_dirs(), keyed by block name.
 * A folder named `acf` is a general ACF JSON folder, not a block.
 *
 * @return array<string, array{name: string, path: string, url: string, source: string}>
 */
function cb_get_blocks($refresh = false) {
    static $blocks = null;

    if ($blocks !== null && !$refresh) {
        return $blocks;
    }

    $blocks = [];

    foreach (cb_get_blocks_dirs() as $dir) {
        $folders = glob($dir['path'] . '/*', GLOB_ONLYDIR) ?: [];

        foreach ($folders as $folder) {
            $name = basename($folder);

            if ($name === 'acf') {
                continue;
            }

            // Later sources win: theme blocks replace plugin blocks, child replaces parent.
            unset($blocks[$name]);

            $blocks[$name] = [
                'name' => $name,
                'path' => $folder,
                'url' => $dir['url'] . '/' . $name,
                'source' => $dir['source'],
            ];
        }
    }

    return $blocks;
}

/**
 * Registration settings for one block: BLOCK_GENERAL_SETTINGS plus the block's
 * name, title, path, url and source. Filterable with `cb_block_settings`.
 *
 * @param array{name: string, path: string, url: string, source: string}|string $block
 *        A block from cb_get_blocks(), or a path to a block folder.
 */
function cb_block_create_options($block) {
    if (is_string($block)) {
        $block = [
            'name' => basename($block),
            'path' => $block,
            'url' => CB_BLOCKS_URL . '/' . basename($block),
            'source' => 'plugin',
        ];
    }

    $block_specific_options = [
        'name' => $block['name'],
        'title' => cb_unslugify($block['name']),
        'path' => $block['path'],
        'url' => $block['url'],
        'source' => $block['source'],
    ];

    $settings = array_merge(BLOCK_GENERAL_SETTINGS, $block_specific_options);

    return apply_filters('cb_block_settings', $settings, $block);
}

function cb_register_blocks() {
    if (!function_exists('acf_register_block_type')) {
        return;
    }

    foreach (cb_get_blocks() as $block) {
        $registered_block = acf_register_block_type(cb_block_create_options($block));

        if (!$registered_block) {
            error_log('Custom Blocks: could not register the block in ' . $block['path']);
        }
    }
}

/**
 * Include each block's optional index.php, for hooks and helper functions.
 * Runs at after_setup_theme, before the blocks are registered.
 */
function cb_include_blocks_logic() {
    foreach (cb_get_blocks() as $block) {
        $index = $block['path'] . '/index.php';

        if (file_exists($index)) {
            include_once $index;
        }
    }
}

/**
 * ACF JSON load paths: `<blocks dir>/acf` (general field groups) and
 * `<blocks dir>/<block>/acf` (one block's field groups).
 */
function cb_acf_load_json_paths($paths) {
    foreach (cb_get_blocks_dirs() as $dir) {
        if (is_dir($dir['path'] . '/acf')) {
            $paths[] = $dir['path'] . '/acf';
        }
    }

    foreach (cb_get_blocks() as $block) {
        if (is_dir($block['path'] . '/acf')) {
            $paths[] = $block['path'] . '/acf';
        }
    }

    return $paths;
}

function cb_add_block_category($categories) {
    $slug = BLOCK_GENERAL_SETTINGS['category'] ?? 'custom_blocks';

    foreach ($categories as $category) {
        if (($category['slug'] ?? '') === $slug) {
            return $categories;
        }
    }

    array_unshift($categories, [
        'slug' => $slug,
        'title' => __('Custom Blocks', 'custom-blocks'),
    ]);

    return $categories;
}
