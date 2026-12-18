# How it renders

This page follows the code from plugin load to the printed `<section>`. The file names are relative to the plugin root.

## 1. Load (`custom-blocks.php`)

When WordPress loads the plugin, `custom-blocks.php`:

1. Defines the path and URL constants (`CB_ROOT`, `CB_URL`, `CB_BLOCKS_PATH`, …).
2. Registers a small autoloader for `CustomBlocks\` → `src/`. It is a fallback for zip installs. With Composer,
   Composer's PSR-4 autoloader loads the classes instead.
3. Requires the function files in `inc/`. None of them calls ACF while it loads.
4. Hooks `cb_boot()` on `after_setup_theme` at priority 0. That runs after the theme's `functions.php`, so a theme
   can define constants and add filters first.

## 2. Boot (`cb_boot()`)

1. `cb_define_constants()` defines `CB_INITIAL_INDEX`, `CB_TEMPLATE_POST_TYPES` and `BLOCK_GENERAL_SETTINGS`,
   but only those the theme has not defined already.
2. If ACF Pro is missing (`acf_register_block_type()` does not exist), the plugin hooks an admin notice and stops there.
3. `cb_init_blocks()`, `cb_init_block_index()`, `cb_init_assets()` and `cb_init_page_template()` add their hooks.

## 3. Discovery (`inc/register-blocks.php`)

`cb_get_blocks_dirs()` builds the list of block folders: the plugin's `blocks/`, then the parent theme's `blocks/`,
then the child theme's `blocks/` (if the stylesheet directory is different from the template directory). Then the
`cb_blocks_dirs` filter runs, and folders that do not exist are dropped.

`cb_get_blocks()` globs every sub-folder of each of those folders. It skips `acf`, and keys the blocks by folder
name, so a later folder replaces an earlier block with the same name. The result is cached for the request.
Each entry has:

```php
['name' => 'cta-link', 'path' => '/…/blocks/cta-link', 'url' => 'https://…/blocks/cta-link', 'source' => 'plugin']
```

Next, still at `after_setup_theme`, `cb_include_blocks_logic()` includes each block's `index.php`, if it has one.

## 4. Registration

- **`acf/init`** → `cb_register_blocks()` calls `acf_register_block_type(cb_block_create_options($block))` for each block.
  The settings are `BLOCK_GENERAL_SETTINGS` plus `name`, `title` (the folder name unslugified), `path`, `url` and `source`,
  then the `cb_block_settings` filter. ACF keeps the extra keys and passes them back in `$block` at render time.
- **`acf/settings/load_json`** → `cb_acf_load_json_paths()` adds `<blocks dir>/acf` for each folder,
  and `<block>/acf` for each block.
- **`block_categories_all`** → adds the *Custom Blocks* category (`custom_blocks`), unless it already exists.

## 5. Numbering (`inc/block-index.php`)

WordPress renders blocks one by one, and nested blocks inside their parents:

```
render_block_data (filter)  ->  the block renders (inner blocks first, then render_callback)  ->  render_block (filter)
```

`cb_block_index_push()` runs on `render_block_data`. For every `acf/*` block, it takes the next number (starting at
`CB_INITIAL_INDEX`) and pushes it on a stack. `cb_block_index_pop()` runs on `render_block` and pops the number again.
While a block's render callback runs, `cb_get_current_block_index()` reads the top of the stack, which is that block's
own number, even if nested ACF blocks rendered before it.

Editor previews do not go through these filters, so they get `CB_INITIAL_INDEX`.

## 6. Render (`inc/render.php`)

ACF calls the shared `render_callback`, `custom_render_block($block, $content, $is_preview, $post_id, …)`:

1. **Inserter preview.** If `$is_preview` is true and the block has `preview.png`, `editor_add_preview_image()`
   prints the image and a small stylesheet. In the inserter's hover preview, the stylesheet shows only the image.
   In the editor canvas, it hides the image.
2. **`render.php`.** The plugin includes it. If the file returns a callable, `block_render_template()` calls it with
   `block_include_params($block)`, which adds `cb_block_classname = 'cb-block cb-<name>'`. In the editor, the block's
   `script.js` is printed inline after it.
3. **No `render.php`.** If the file is missing, or does not return a callable, `block_render_template_default()`
   includes `template.php` with `$block` and `$fields`. There is no wrapper.

The usual `render.php` closure calls `cb_render_block_wrapper($block)`. That function:

1. Finds the wrapper template with `cb_locate_template('block-wrapper')`: the theme's
   `custom-blocks/block-wrapper.php` if it exists, otherwise `templates/block-wrapper.php`.
2. Sets `$block['index']` from `cb_get_current_block_index()`, unless `render.php` set it already.
3. Includes the wrapper.

## 7. The wrapper (`templates/block-wrapper.php` + `src/BlockController.php`)

The wrapper creates:

```php
new CustomBlocks\BlockController($block, cb_get_block_fields($block), get_field('block-settings'));
```

The constructor builds the class and style strings in this order:

| Step | Source | Adds |
|---|---|---|
| 1 | `$block['cb_block_classname']` | `cb-block cb-<name>` |
| 2 | `$block['className']` (the editor's *Additional CSS class(es)*) | those classes |
| 3 | `$fields['alignment']` | `alignment-<value>` |
| 4 | `block-settings`: `class:<name>` / `style:<property>` | classes and inline styles (a bare number gets `px` in styles) |
| 5 | `$block['default']['spacing']` (set in `render.php`) | default `padding-*` / `margin-*` |
| 6 | `$block['style']['spacing']` (the editor's spacing controls) | `padding-*` / `margin-*`, which replace the defaults side by side |

In steps 5 and 6, `var:preset|spacing|<slug>` and bare slugs are turned into sizes with `resolve_spacing_preset_value()`.
It reads `wp_get_global_settings(['spacing', 'spacingSizes'])`: the default, theme and custom presets. A `0` from the
editor becomes `0px`.

Then the wrapper prints:

```html
<section id="cb-<index>" class="<classes>" style="<styles>" <custom attributes>>
    <!-- block_render_template_front($block, $fields, $controller) includes template.php -->
</section>
```

Every value is escaped: the classes and the style with `esc_attr()`. Custom attribute names are stripped to
`[a-zA-Z0-9_-]` and their values go through `esc_attr()`.

## 8. Assets (`inc/assets.php`)

- **Front end.** `wp_enqueue_scripts` → `cb_enqueue_front_assets()`. It does nothing unless
  `cb_should_enqueue_assets()` is true. That function checks two things: does the queried post use the *Custom Blocks*
  page template, or does it contain `wp:acf/` (`BlockController::does_page_contain_acf_blocks()`)? The result then
  goes through the `cb_enqueue_assets` filter.
- **Editor.** `enqueue_block_assets` → `cb_enqueue_editor_assets()`. It runs only in the admin, and also reaches
  the iframed editor canvas. It enqueues `css/override-admin-styles.css`.
- Both call `cb_output_css_js_front()` (at most once per request). It enqueues `css/global-blocks.css` as
  `global-blocks-css` and adds every block's `style.css` inline after it (`cb_get_blocks_css()` → `cb_blocks_css`).
  If any block has `script.js`, it registers `global-blocks-js` with no source file, adds every block's `script.js`
  inline (`cb_get_blocks_js()` → `cb_blocks_js`), and prints it in the footer.

The files are read from disk only when they are printed, not on every request.

## 9. The page template (`inc/page-template.php`)

`theme_templates` adds *Custom Blocks* (`template-custom-blocks.php`) to the template list of each post type in
`CB_TEMPLATE_POST_TYPES`. `template_include` swaps in `cb_locate_template('template-custom-blocks')` for posts that
use it. That template prints `get_header()`, the content in `<main class="cb-main">`, and `get_footer()`.
