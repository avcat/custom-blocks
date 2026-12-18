<?php

/*
 * Plugin Name:       Custom Blocks
 * Plugin URI:        https://github.com/avcat/custom-blocks
 * Description:       Folder-based ACF Pro blocks: one folder in blocks/ becomes one Gutenberg block. Requires Advanced Custom Fields PRO.
 * Version:           4.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Author:            Arkadii Vodolazskyi
 * Author URI:        https://github.com/avcat
 * Text Domain:       custom-blocks
 */

defined('ABSPATH') || exit;

define('CB_VERSION', '4.0.0');
define('CB_FILE', __FILE__);

define('CB_ROOT', plugin_dir_path(__FILE__));
define('CB_URL', plugin_dir_url(__FILE__));

define('CB_CSS_PATH', CB_ROOT . 'css');
define('CB_BLOCKS_PATH', CB_ROOT . 'blocks');
define('CB_TEMPL_PATH', CB_ROOT . 'templates');

define('CB_CSS_DIR', CB_URL . 'css');
define('CB_BLOCKS_URL', CB_URL . 'blocks');

/*
 * Classes. When the plugin is installed with Composer, Composer's autoloader
 * already maps CustomBlocks\ to src/. This fallback covers zip installs.
 */
spl_autoload_register(function ($class) {
    $prefix = 'CustomBlocks\\';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $file = CB_ROOT . 'src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Plain functions. Safe to load without ACF: nothing here calls ACF at load time.
require_once CB_ROOT . 'inc/helpers.php';
require_once CB_ROOT . 'inc/render.php';
require_once CB_ROOT . 'inc/block-index.php';
require_once CB_ROOT . 'inc/assets.php';
require_once CB_ROOT . 'inc/page-template.php';
require_once CB_ROOT . 'inc/register-blocks.php';

/*
 * Boot after the theme is loaded, so a theme can define the overridable
 * constants and add the `cb_blocks_dirs` filter in its functions.php.
 */
add_action('after_setup_theme', 'cb_boot', 0);

function cb_boot() {
    cb_define_constants();

    if (!cb_is_acf_pro_active()) {
        add_action('admin_notices', 'cb_admin_notice_acf_missing');
        return;
    }

    cb_init_blocks();
    cb_init_block_index();
    cb_init_assets();
    cb_init_page_template();
}

/**
 * Constants a theme may define first to override the defaults.
 */
function cb_define_constants() {
    // Number of the first ACF block on a page. Used for the wrapper id: cb-<index>.
    defined('CB_INITIAL_INDEX') || define('CB_INITIAL_INDEX', 1);

    // Post types that get the optional "Custom Blocks" page template.
    defined('CB_TEMPLATE_POST_TYPES') || define('CB_TEMPLATE_POST_TYPES', [
        'page',
        'post',
    ]);

    // Settings shared by every block. Per-block changes: the `cb_block_settings` filter.
    defined('BLOCK_GENERAL_SETTINGS') || define('BLOCK_GENERAL_SETTINGS', [
        'namespace' => 'acf',
        'category' => 'custom_blocks',
        'mode' => 'edit',
        'render_callback' => 'custom_render_block',
        'example' => [
            'attributes' => [
                'mode' => 'preview',
            ],
        ],
        'supports' => [
            'spacing' => [
                'margin' => true,
                'padding' => true,
            ],
        ],
    ]);
}

function cb_is_acf_pro_active() {
    return function_exists('acf_register_block_type') && function_exists('get_field');
}

function cb_admin_notice_acf_missing() {
    if (!current_user_can('activate_plugins')) {
        return;
    }

    echo '<div class="notice notice-warning"><p>';
    echo esc_html__('Custom Blocks needs Advanced Custom Fields PRO. Install and activate it to use the blocks.', 'custom-blocks');
    echo '</p></div>';
}
