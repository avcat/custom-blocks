# Changelog

All notable changes to this plugin. Versions follow [semver](https://semver.org/).

## 4.0.1 (2026-12-18)

### Added

- MIT license (`LICENSE`).
- The package is available on [Packagist](https://packagist.org/packages/avcat/custom-blocks):
  `composer require avcat/custom-blocks`.

### Changed

- `composer.json` requires `composer/installers` ^2.0, so the plugin installs to `wp-content/plugins/` without extra setup.

## 4.0.0 (2026-12-18)

The block framework is rewritten. It now supports blocks in themes, a controller for the block wrapper, and editor
spacing. The docs are in English now.

### Breaking

- **Block fields live in an ACF Group field named `block`** (it was `fields`). The wrapper reads `get_field('block')`.
  See [Migrating](#migrating-from-3x-to-400).
- PHP 8.0 or newer is required.
- `templates/block-wrapper.php` renders `<section id="cb-<index>" class="…" style="…">`. It no longer has
  the `data-block` attribute.
- Block CSS is read from `style.css` only. `compilable.scss` / `compilable.css` are no longer supported: rename
  the file to `style.scss`.
- The general ACF JSON folder moved from `<plugin>/acf/` to `blocks/acf/`.
- The actions `cb_enqueue_styles` and `cb_enqueue_scripts` were removed. Use the `cb_blocks_css` / `cb_blocks_js` filters.
- `custom_render_block()` has the full ACF signature (`$block, $content, $is_preview, $post_id, $wp_block, $context`).
  The `render.php` closure receives `($block, $content, $is_preview, $post_id)`.

### Added

- Blocks from the parent and child theme's `blocks/` folders, after the plugin's own. A later block replaces an
  earlier one with the same name. New filter: `cb_blocks_dirs`.
- `CustomBlocks\BlockController` (in `src/`, Composer PSR-4, with a fallback autoloader for zip installs):
  - `block-settings` group: `class:<name>` and `style:<property>` keys;
  - default spacing from `render.php`, plus the editor's margin and padding, with `theme.json` spacing presets resolved;
  - custom wrapper attributes from `$block['custom_attributes']`;
  - `output_image()`, `get_iframe_url()`, `does_page_contain_acf_blocks()`, `resolve_spacing_preset_value()`.
- Margin and padding `supports` in `BLOCK_GENERAL_SETTINGS`.
- Block numbering per page (`id="cb-<index>"`), starting at `CB_INITIAL_INDEX`. Nested blocks keep their own number.
- `template.php` also gets `$controller`.
- Filters: `cb_block_fields`, `cb_block_settings`, `cb_enqueue_assets`, `cb_blocks_css`, `cb_blocks_js`.
- Template overrides from the theme: `custom-blocks/block-wrapper.php` and `custom-blocks/template-custom-blocks.php`.
- `CB_INITIAL_INDEX`, `CB_TEMPLATE_POST_TYPES` and `BLOCK_GENERAL_SETTINGS` can be defined by a theme first.
- An admin notice instead of errors when ACF Pro is not active.
- Docs: `README.md`, `docs/how-it-renders.md`, `docs/gotchas.md`.

### Changed

- **Block assets load on any page that contains `wp:acf/` blocks.** The *Custom Blocks* page template is optional.
- Block CSS and JS are read from disk only when they are printed, not on every request.
- Editor assets use `enqueue_block_assets`, so they also reach the iframed editor canvas.
- `cb_get_template()` looks in the theme's `custom-blocks/` folder first.
- `blocks/cta-link` uses the `block` and `block-settings` groups, escapes its output, and is built from `style.scss`.
- `css/global-blocks.css` has only neutral base rules, all inside `:where()`.
- The plugin header has `Requires PHP`, `Plugin URI` and the Author URI `https://github.com/avcat`.

### Removed

- Unused SVG sprites in `img/`, `cb_get_testimonial_data()`, `cb_add_footer_styles()`, an empty field-group stub,
  an empty `js/global-blocks.js`.
- The constants `THEME_ICONS_DIR`, `ACF_LOAD_PATHS_FILE`, `CB_IMG_DIR`, `CB_JS_DIR`.

### Migrating from 3.x to 4.0.0

1. **PHP 8.0+ and ACF Pro 6.x.**
2. **The `fields` group.** Choose one of these two ways:

   **A. Keep v3 field groups as they are.** Do not rename anything. Tell the plugin to fall back to the old name,
   in your theme's `functions.php` or in a small plugin:

   ```php
   add_filter('cb_block_fields', function ($fields) {
       return $fields ?: get_field('fields');
   });
   ```

   Blocks with a `block` group use it. Blocks that still have a `fields` group keep working as in v3.

   **B. Move to `block`.** In each block's `acf/*.json`, change the top-level group field's `"name": "fields"` to
   `"name": "block"`. Keep its `key`. The values that are already saved still sit under the old name inside each
   block's comment, for example `"data":{"fields_title":"…","_fields_title":"field_…"}`. Migrate them. With WP-CLI,
   take a database backup first, and run each command with `--dry-run` before you run it for real:

   ```sh
   wp search-replace '"fields_'  '"block_'  wp_posts --include-columns=post_content
   wp search-replace '"_fields_' '"_block_' wp_posts --include-columns=post_content
   wp search-replace '"fields":' '"block":' wp_posts --include-columns=post_content
   wp search-replace '"_fields":' '"_block":' wp_posts --include-columns=post_content
   ```

   Use your own table prefix instead of `wp_`. These patterns match every JSON key that starts with `fields`
   in post content. Check the dry-run output for matches outside ACF blocks.

   Do not rename the field group without migrating the data. If you do, the editor and the front end show the blocks empty.
3. **Page template.** Pages that used the *Custom Blocks* template keep working. Other pages now get block assets
   whenever they contain ACF blocks. You can move pages back to the theme's own templates.
4. **`compilable.scss`.** Rename it to `style.scss`, run `npm run prod`, and commit `style.css`. If a block had
   both a `style.css` and a `compilable.scss`, merge them first.
5. **General ACF JSON.** Move the files from `<plugin>/acf/` to `blocks/acf/`.
6. **Hooks.** Replace any `cb_enqueue_styles` / `cb_enqueue_scripts` callbacks with the `cb_blocks_css` /
   `cb_blocks_js` filters, which receive and return the string.
7. **Custom wrapper styling.** If your CSS selected `[data-block]` on the wrapper, select `.cb-<name>` instead.

## 3.0.0 (2025-05-03)

- Removed the project-specific blocks. `cta-link` stays as the example block.
- Removed the translations and a global-templates field group.
- Added `CB_TEMPLATE_POST_TYPES`, so the *Custom Blocks* page template is offered for pages and posts.
- Added `composer.json`, so the plugin can be required as `avcat/custom-blocks`.

## 2.1.0 (2023-12-23)

- The first version in this repository: folder-based ACF blocks, the `render.php` / `template.php` pair, the shared
  wrapper, inline block CSS/JS, and the *Custom Blocks* page template.
