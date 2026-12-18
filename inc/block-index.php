<?php

defined('ABSPATH') || exit;

/*
 * Number every `acf/*` block on the page in document order, starting at
 * CB_INITIAL_INDEX. The wrapper uses it for its id: <section id="cb-<index>">.
 *
 * `render_block_data` runs before a block renders: it takes the next number and
 * pushes it on a stack. `render_block` runs after the block (and its inner blocks)
 * rendered: it pops the number. So while a block's render_callback runs, the top
 * of the stack is that block's own number, also for blocks nested in InnerBlocks.
 */

function cb_init_block_index() {
    add_filter('render_block_data', 'cb_block_index_push', 5);
    add_filter('render_block', 'cb_block_index_pop', 5, 2);
}

function cb_block_index_push($parsed_block) {
    if (!cb_is_acf_block_name($parsed_block['blockName'] ?? null)) {
        return $parsed_block;
    }

    if (!isset($GLOBALS['cb_block_index_next'])) {
        $GLOBALS['cb_block_index_next'] = CB_INITIAL_INDEX;
    }

    $GLOBALS['cb_block_index_stack'][] = $GLOBALS['cb_block_index_next']++;

    return $parsed_block;
}

function cb_block_index_pop($block_content, $parsed_block) {
    if (cb_is_acf_block_name($parsed_block['blockName'] ?? null) && !empty($GLOBALS['cb_block_index_stack'])) {
        array_pop($GLOBALS['cb_block_index_stack']);
    }

    return $block_content;
}

/**
 * Index of the ACF block being rendered. CB_INITIAL_INDEX outside the
 * render_block flow (e.g. the editor preview).
 */
function cb_get_current_block_index() {
    $initial_index = defined('CB_INITIAL_INDEX') ? CB_INITIAL_INDEX : 1;

    if (empty($GLOBALS['cb_block_index_stack'])) {
        return $initial_index;
    }

    return end($GLOBALS['cb_block_index_stack']);
}
