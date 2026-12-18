# Custom Blocks

[![Packagist](https://img.shields.io/packagist/v/avcat/custom-blocks)](https://packagist.org/packages/avcat/custom-blocks)

A WordPress plugin for building Gutenberg blocks with ACF Pro, one folder per block. Make a folder
in `blocks/` and you have a block. There is no `block.json`, no JavaScript build and no registration code.

```
blocks/cta-link/          ->  block "acf/cta-link", title "Cta Link"
├── render.php                renders the shared <section> wrapper
├── template.php              the markup; gets $fields
├── style.scss / style.css    scoped under .cb-cta-link
└── acf/acf.json              the block's ACF field group
```

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start: add a block](#quick-start-add-a-block)
- [Block files](#block-files)
- [Fields: the `block` group](#fields-the-block-group)
- [Block settings: the `block-settings` group](#block-settings-the-block-settings-group)
- [The wrapper](#the-wrapper)
- [Blocks in themes](#blocks-in-themes)
- [CSS and JS](#css-and-js)
- [Reference: hooks, constants, functions](#reference-hooks-constants-functions)
- [Building SCSS](#building-scss)
- [Conventions](#conventions)
- [Upgrading from v3](#upgrading-from-v3)
- [More docs](#more-docs)

## Features

- **One folder, one block.** The plugin finds block folders and registers them with ACF on its own.
- **Blocks in the plugin and in themes.** It reads the plugin's `blocks/`, then the parent theme's `blocks/`,
  then the child theme's `blocks/`. A theme block can replace a plugin block that has the same name.
- **One wrapper for every block.** `<section id="cb-3" class="cb-block cb-cta-link …" style="…">` holds the
  classes, the editor's margin and padding, and the classes and styles chosen in the block's settings.
- **Editor spacing** (margin and padding) on every block. It understands the spacing presets in `theme.json`.
- **CSS and JS load only where they are used.** They are printed on pages that contain ACF blocks, and not on other pages.
- **Inserter previews.** If a block folder has a `preview.png`, the editor shows it when you hover over the block in the inserter.
- No fatal errors without ACF Pro: the plugin shows an admin notice instead.

## Requirements

| | |
|---|---|
| WordPress | 6.0 or newer |
| PHP | 8.0 or newer (the plugin uses `str_starts_with` / `str_contains`) |
| [Advanced Custom Fields PRO](https://www.advancedcustomfields.com/pro/) | 6.x (ACF blocks are a PRO feature) |
| Node.js | only if you want to compile SCSS |

## Installation

### As a zip

1. Download the zip of a release from [GitHub](https://github.com/avcat/custom-blocks/tags). You can also use
   **Code → Download ZIP**.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, upload the zip and activate the plugin.
   You can also unzip it into `wp-content/plugins/` yourself. The name of the folder does not matter.

You do not need Composer for this. The plugin loads its classes without it.

### With Composer

```bash
composer require avcat/custom-blocks
```

`composer/installers` comes with the package. To install the plugin in a custom path (for example Bedrock's
`web/app/plugins/`), set `installer-paths` in your project's `composer.json`:

```json
{
  "extra": {
    "installer-paths": {
      "web/app/plugins/{$name}/": ["type:wordpress-plugin"]
    }
  }
}
```

If Packagist is not reachable, add `{ "type": "vcs", "url": "https://github.com/avcat/custom-blocks" }` to
`repositories` and require the package the same way.

The package type is `wordpress-plugin`. By default `composer/installers` puts it in `wp-content/plugins/custom-blocks/`.
Activate it like any other plugin. If your project loads Composer's autoloader, the `CustomBlocks\` namespace
is autoloaded from `src/`.

## Quick start: add a block

This example adds a block called `notice`: a title and some text.

**1. Make the folder** `blocks/notice/`. You can make it in the plugin, or in your theme (see [Blocks in themes](#blocks-in-themes)).
The folder name becomes the block name `acf/notice` and the title "Notice".

**2. `render.php`.** It renders the block inside the shared wrapper. Nearly every block uses this file exactly as it is:

```php
<?php

return function($block) {
    cb_render_block_wrapper($block);
};
```

**3. `template.php`.** This is the markup. `$fields` holds the values of the block's `block` field group:

```php
<?php
    $title = $fields['title'] ?? '';
    $text = $fields['text'] ?? '';
?>

<div class="inner">
    <?php if ($title) { ?>
        <h2 class="title"><?= esc_html($title) ?></h2>
    <?php } ?>

    <?php if ($text) { ?>
        <div class="text"><?= wp_kses_post($text) ?></div>
    <?php } ?>
</div>
```

**4. The fields.** In **ACF → Field Groups**, make a group with the location rule **Block** · *is equal to* ·
**Notice**. Inside it, add one field of type **Group** with the name **`block`**. Then add the block's fields inside
that group. Export the field group as JSON and save it as `blocks/notice/acf/acf.json`. Then delete the field
group from the database, so that the JSON file is the only copy. In short, the file looks like this:

```json
{
    "key": "group_notice",
    "title": "Block: Notice",
    "fields": [
        {
            "key": "field_notice_block",
            "label": "Notice",
            "name": "block",
            "type": "group",
            "layout": "block",
            "sub_fields": [
                { "key": "field_notice_title", "label": "Title", "name": "title", "type": "text" },
                { "key": "field_notice_text", "label": "Text", "name": "text", "type": "wysiwyg" }
            ]
        }
    ],
    "location": [
        [ { "param": "block", "operator": "==", "value": "acf/notice" } ]
    ],
    "active": true
}
```

The file holds **one object** `{…}`, not the array `[{…}]` that the ACF export gives you. Remove the outer square
brackets. The field group and field keys must be unique across the site. If you are not sure, keep the keys that ACF generated.

**5. `style.scss`** (or write `style.css` directly). Scope every rule under `.cb-<name>`:

```scss
.cb-notice {
  padding-block: 40px;

  .title {
    font-size: 24px;
  }

  .text {
    margin-top: 12px;
  }
}
```

Run `npm run prod` to compile it to `style.css`. The plugin reads `style.css` at runtime, so commit the compiled file too.

The block now appears in the editor under **Custom Blocks**. For a complete, working example, see [`blocks/cta-link/`](blocks/cta-link/).

## Block files

| File | Required | What it does |
|---|---|---|
| `template.php` | yes | The block's markup. It has `$block`, `$fields` and `$controller` (a `CustomBlocks\BlockController`) in scope. |
| `render.php` | in practice | Returns a closure, which the plugin calls with `($block, $content, $is_preview, $post_id)`. Normally it is the `cb_render_block_wrapper($block)` one-liner. **Without it, `template.php` is printed without the wrapper**: no `<section>`, no classes and no spacing. |
| `acf/*.json` | no | The block's ACF field groups. The plugin adds the folder to ACF's JSON load paths. |
| `style.css` | no | The block's CSS. All blocks' CSS is joined and printed together (see [CSS and JS](#css-and-js)). |
| `style.scss` | no | The source for `style.css`. The build compiles it in place. |
| `script.js` | no | The block's JS. All blocks' JS is joined and printed in the footer. Editor previews get it too. |
| `index.php` | no | Loaded early (at `after_setup_theme`), before the block is registered. Use it for hooks and helper functions. |
| `preview.png` | no | The picture the editor shows when you hover over the block in the inserter. |

A folder named `acf` directly inside `blocks/` is not a block. It is a general ACF JSON folder, for field groups
that several blocks share.

## Fields: the `block` group

The wrapper reads `get_field('block')` and gives the result to `template.php` as **`$fields`**. So every block's
fields go **inside one top-level Group field named `block`**:

```
Field group "Block: CTA with Link"  (location: Block == CTA Link)
└── block            (Group)    -> $fields
    ├── title        (Text)     -> $fields['title']
    ├── link         (Link)     -> $fields['link']
    └── alignment    (Button Group: left/center/right)
```

One key in `block` has a special meaning: **`alignment`**. Its value becomes the class `alignment-<value>` on the
wrapper, and `css/global-blocks.css` styles `alignment-left|center|right`.

To change `$fields` before the template sees them, use the `cb_block_fields` filter.

ACF returns `''` or `null` for empty fields. Read the fields with `?? ''` and check them before you print them.

## Block settings: the `block-settings` group

The block can also have a second top-level Group field named **`block-settings`**. It is for presentation options.
`BlockController` reads the **names** of the fields in it:

| Field name | Value | Result on the wrapper |
|---|---|---|
| `class:<name>` | `dark` | class `<name>-dark` |
| `class:<name>` | `true` (True / False field) | class `<name>` |
| `style:<property>` | `960px` | `style="<property>: 960px;"` |
| `style:<property>` | `960` (a bare number) | `style="<property>: 960px;"`: `px` is added |
| `style:--<custom-property>` | `80%` | `style="--<custom-property>: 80%;"` |
| a name without `:` | anything | ignored |

Empty values (`''`, `false`, `null`) are skipped. For example, `blocks/cta-link` has a field `class:theme` (Dark/Light)
that adds `theme-dark` or `theme-light`. It also has a field `style:--inner-max-width` that sets a CSS variable,
which its stylesheet reads.

`$controller->get_block_settings('class:theme')` returns one raw value inside a template.

## The wrapper

`cb_render_block_wrapper($block)` includes `templates/block-wrapper.php`, which prints:

```html
<section id="cb-3" class="cb-block cb-cta-link my-class alignment-left theme-light"
         style="--inner-max-width: 960px; padding-top: 30px;" data-style="wide">
    … template.php …
</section>
```

- **`id="cb-<index>"`**: the ACF blocks on a page are numbered in document order, starting at `CB_INITIAL_INDEX` (1).
  Nested blocks get their own numbers. Editor previews always use `CB_INITIAL_INDEX`.
- **`class`**: `cb-block cb-<name>`, then the editor's *Additional CSS class(es)*, then `alignment-…`, then the classes from `block-settings`.
- **`style`**: the styles from `block-settings`, then the default spacing, then the editor's margin and padding.
  Spacing presets such as `var:preset|spacing|30` are turned into their `theme.json` size.
- **Extra attributes**: set them in `render.php`. **Default spacing**, which the editor values override, works the same way.
  Use theme.json preset slugs or CSS values:

```php
<?php

return function($block) {
    $settings = get_field('block-settings');

    $block['custom_attributes'] = ['data-style' => $settings['style'] ?? 'default'];
    $block['default']['spacing']['padding']['top'] = '30';   // preset slug "30", or e.g. '2rem'
    $block['default']['spacing']['padding']['bottom'] = '30';

    cb_render_block_wrapper($block);
};
```

To change the wrapper markup, copy `templates/block-wrapper.php` to `custom-blocks/block-wrapper.php` in your
(child) theme. The page template can be overridden the same way.

## Blocks in themes

Blocks are read from these folders, in this order:

| Source | Folder | `$block['source']` |
|---|---|---|
| Plugin | `wp-content/plugins/custom-blocks/blocks/` | `plugin` |
| Parent theme | `get_template_directory() . '/blocks'` | `parent` |
| Child theme (only if one is active) | `get_stylesheet_directory() . '/blocks'` | `child` |

**If two folders have a block with the same name, the later one wins.** The block that loses is ignored completely:
its `index.php`, its `acf/` folder and its CSS and JS are not loaded. So a theme can replace a plugin block, and a
child theme can replace a parent theme block. Nothing warns you when this happens. See [docs/gotchas.md](docs/gotchas.md).

Each registered block knows its own `path`, `url` and `source`. So `style.css`, `script.js` and `preview.png` load
from the right place, and `cb_get_block_asset_url($block, 'icon.svg')` works for any block.

You can add or reorder folders with the `cb_blocks_dirs` filter, in your theme's `functions.php`:

```php
add_filter('cb_blocks_dirs', function ($dirs) {
    $dirs[] = [
        'path' => WP_CONTENT_DIR . '/shared-blocks',
        'url' => content_url('shared-blocks'),
        'source' => 'shared',
    ];

    return $dirs;
});
```

Add this filter before `after_setup_theme`, for example at the top level of `functions.php` or in a plugin.
The plugin reads the folders once, at `after_setup_theme`.

## CSS and JS

- `css/global-blocks.css` (handle `global-blocks-css`) holds a few base rules. Every rule uses `:where()`,
  so its specificity is zero.
- **Every block's `style.css` is printed inline after it, and every block's `script.js` is printed in the footer**
  (handle `global-blocks-js`). This is all blocks, not only the ones on the page. So **scope every block's CSS
  under `.cb-<name>`**.
- On the front end, all of this is printed only when the queried post contains `wp:acf/` blocks, or when it uses
  the *Custom Blocks* page template. On archives, search pages and other pages without post content, force it with a filter:

```php
add_filter('cb_enqueue_assets', function ($enqueue) {
    return $enqueue || is_post_type_archive('event');
});
```

- In the editor, the same CSS and JS load, together with `css/override-admin-styles.css`.

The optional **Custom Blocks** page template (for `page` and `post`; change the list with `CB_TEMPLATE_POST_TYPES`)
prints the theme's header, the content in `<main class="cb-main">`, and the footer. Block assets do not need this template.

## Reference: hooks, constants, functions

### Filters

| Filter | Arguments | Use |
|---|---|---|
| `cb_blocks_dirs` | `array $dirs` | The block folders: a list of `['path' => …, 'url' => …, 'source' => …]`. |
| `cb_block_fields` | `mixed $fields, array $block` | The block's `$fields`. By default this is `get_field('block')`. |
| `cb_block_settings` | `array $settings, array $block` | The settings passed to `acf_register_block_type()` for one block: title, description, icon, keywords, supports and so on. |
| `cb_enqueue_assets` | `bool $enqueue` | Whether to print the block CSS and JS on the current front-end request. |
| `cb_blocks_css` | `string $css` | All blocks' CSS, before it is printed. |
| `cb_blocks_js` | `string $js` | All blocks' JS, before it is printed. |

Example: give one block a description and an icon.

```php
add_filter('cb_block_settings', function ($settings, $block) {
    if ($block['name'] === 'cta-link') {
        $settings['description'] = 'A title with one button.';
        $settings['icon'] = 'megaphone';
    }

    return $settings;
}, 10, 2);
```

### Constants

You can define these in your theme's `functions.php`. The plugin defines them only if you have not:

| Constant | Default | Use |
|---|---|---|
| `CB_INITIAL_INDEX` | `1` | The number of the first block on a page (`id="cb-1"`). |
| `CB_TEMPLATE_POST_TYPES` | `['page', 'post']` | The post types that get the *Custom Blocks* page template. |
| `BLOCK_GENERAL_SETTINGS` | see `custom-blocks.php` | Settings shared by all blocks: category `custom_blocks`, `mode => edit`, `render_callback`, inserter example, margin/padding support. |

The plugin also defines these read-only constants: `CB_VERSION`, `CB_FILE`, `CB_ROOT`, `CB_URL`, `CB_BLOCKS_PATH`, `CB_BLOCKS_URL`,
`CB_CSS_PATH`, `CB_CSS_DIR`, `CB_TEMPL_PATH`, `CB_PAGE_TEMPLATE`.

### Functions for templates and themes

| Function | Returns / does |
|---|---|
| `cb_render_block_wrapper($block)` | Renders the block in the wrapper. Use it in `render.php`. |
| `cb_get_block_asset_url($block, $file)` | The URL of a file in the block's folder, or `false` if the file does not exist. |
| `cb_get_template($name, $args = [])` | Includes `custom-blocks/<name>.php` from the theme, or `templates/<name>.php` from the plugin. `$args` is in scope. |
| `cb_locate_template($name)` | The path that `cb_get_template()` would include, or `''`. |
| `cb_get_blocks()` | All blocks, keyed by name: `['name', 'path', 'url', 'source']`. |
| `cb_get_blocks_dirs()` | The block folders, after `cb_blocks_dirs`. Only folders that exist are returned. |
| `cb_get_block_fields($block)` | `get_field('block')` after the `cb_block_fields` filter. Call it while a block is rendering. |
| `cb_get_current_block_index()` | The number of the ACF block that is rendering now. |
| `cb_should_enqueue_assets()` | Whether the current request prints the block CSS and JS. |

### `CustomBlocks\BlockController`

`templates/block-wrapper.php` creates it, and `template.php` gets it as `$controller`.

| Method | Returns |
|---|---|
| `get_block($key = null)` | The ACF block array, or one key of it (`null` if the key is not set). |
| `get_fields()` | The `block` group (`$fields`). |
| `get_block_settings($key = null)` | The `block-settings` group, or one key of it. |
| `get_class_names()` / `get_style()` / `get_attributes()` | The wrapper's `class`, `style` and extra attributes. |
| `get_block_slug()` / `get_block_id()` | `cta-link` / `cta-link:3`. |
| `BlockController::output_image($acf_image)` | An `<img>` tag from an ACF image array, or `''` if there is no image. Width and height are left out when they are unknown, as with SVG. |
| `BlockController::get_iframe_url($html)` | The `src` of an `<iframe>`, for example from an oEmbed field, or `''`. |
| `BlockController::does_page_contain_acf_blocks($post = null)` | Whether the post (by default, the queried object) contains `wp:acf/` blocks. |
| `BlockController::resolve_spacing_preset_value($slug)` | A `theme.json` spacing preset slug turned into its size. Any other value is returned unchanged. |

## Building SCSS

The build is optional. You can write `style.css` by hand instead.

| Command | What it does |
|---|---|
| `npm install` | Installs Sass locally. |
| `npm run dev` | Compiles every `blocks/**/*.scss` to `.css` next to it, once. |
| `npm run watch` | Compiles again on every change. |
| `npm run prod` | Compiles and minifies. Run it before you commit. |

Files whose names start with `_` are partials and are not compiled. Theme blocks need their own build, because
these scripts only compile the plugin's `blocks/`.

## Conventions

- **One section, one block.** Make more small blocks rather than one block with many options.
- Use only the file names from [Block files](#block-files). Give other files, such as the JSON in `acf/`,
  names that say what they are.
- Put all of a block's fields in the `block` group, and presentation options in `block-settings`.
- **Scope all CSS under `.cb-<name>`.** Use CSS variables for colours and sizes, so themes can override them.
- Escape everything you print: `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`.
- Use `data-*` attributes as JS hooks (`data-js="toggle"`), not classes. Wrap block JS in an IIFE, or guard it,
  because it runs on every page that has blocks.
- Avoid third-party libraries unless you really need them.

## Upgrading from v3

v4 is a breaking release. The short version:

1. In every block's field group, **rename the top-level Group field from `fields` to `block`**. Content that is
   already saved stays under the old name. You can migrate it, or you can read the old name with a one-line filter.
   See [CHANGELOG.md](CHANGELOG.md#migrating-from-3x-to-400).
2. The *Custom Blocks* page template is optional now. Block assets load on any page that contains ACF blocks.
3. PHP 8.0 or newer is required.

## More docs

- [docs/how-it-renders.md](docs/how-it-renders.md): what happens from boot to the printed `<section>`.
- [docs/gotchas.md](docs/gotchas.md): traps to know before you build blocks.
- [CHANGELOG.md](CHANGELOG.md)

## License

[MIT](LICENSE) © 2023-2026 Arkadii Vodolazskyi
