# Gotchas

Read these before you build blocks with the plugin.

## Block CSS and JS are global

Every block's `style.css` is printed on every page that loads block assets, **whether or not the block is on that
page**. The same goes for `script.js`. Nothing isolates one block's CSS from another's.

- Scope every rule under `.cb-<name>`. A bare `.title { … }` in one block styles the titles of all blocks, and maybe of the theme too.
- One block can reuse another block's styles on purpose, by adding a selector. That works because the CSS is shared.
- Block JS runs on every page that has blocks. Look up your own elements (`document.querySelectorAll('.cb-tabs')`),
  and do nothing if there are none.
- The `global-blocks-css` and `global-blocks-js` output grows with every block you add. If that matters, trim
  it with the `cb_blocks_css` / `cb_blocks_js` filters.

## No block assets on archives, search and other non-singular pages

On the front end, assets load when `BlockController::does_page_contain_acf_blocks()` finds `wp:acf/` in the
**queried object's `post_content`**. These pages have no such content:

- post type archives, category, tag and other term archives, author pages: the queried object is a
  `WP_Post_Type`, `WP_Term` or `WP_User`;
- search results and the blog index: the queried object can be `null`, or a page with no blocks.

This check also misses ACF blocks that arrive another way: from **reusable blocks/patterns** (`wp:block`), from
**template parts**, from widgets, or from a `do_blocks()` call in a theme template.

In those cases, **the blocks render without CSS or JS, and no warning is shown.** Force the assets on:

```php
add_filter('cb_enqueue_assets', function ($enqueue) {
    return $enqueue || is_archive() || is_search();
});
```

## Name collisions between plugin and theme blocks

Blocks are keyed by folder name across all sources. If the plugin, the parent theme and the child theme have a
folder with the same name, **the last one wins** (plugin < parent < child < folders that you add with
`cb_blocks_dirs`). The others are ignored completely: their `index.php`, their `acf/` JSON, their CSS and their JS.

You can use this to override a block. But nothing logs it, so a collision you did not mean to make looks as if a
block changed by itself. Check `cb_get_blocks()` to see which folder won.

All blocks share the `acf/` namespace with every other ACF block on the site. If another plugin or theme already
registers `acf/<name>`, ACF refuses the second registration. The plugin then writes
`Custom Blocks: could not register the block in …` to the error log.

## The fields must be in a group named `block`

The wrapper reads `get_field('block')`. If a block's field group has no top-level Group field named exactly `block`,
`$fields` is `null`. A template that reads `$fields['title']` without `?? ''` then raises warnings. Always use
`$fields['key'] ?? ''`.

This is new in v4 (v3 used `fields`). See the migration notes in [../CHANGELOG.md](../CHANGELOG.md).

## No `render.php` means no wrapper

Without `render.php`, or if it does not return a callable, `template.php` is printed on its own: no `<section>`,
no `cb-<name>` class, no id, and no spacing. The editor's margin and padding controls then do nothing. Keep the
`cb_render_block_wrapper($block)` one-liner unless you really want raw output.

## A bare number in `style:<property>` gets `px`

`block-settings` values that are numeric get `px` added: `style:opacity` = `0.5` becomes `opacity: 0.5px`, which is
invalid. For properties without a unit (`opacity`, `z-index`, `line-height`, `flex-grow`, …), store a non-numeric value,
or set a CSS variable and do the math in CSS (`style:--opacity-percent` → `opacity: calc(var(--opacity-percent) / 100)`).

## The SCSS is not read at runtime

The plugin prints `style.css`. It never reads `style.scss`. After you change SCSS, run `npm run prod`, and
**commit the compiled `style.css`**. Otherwise the change does not reach the site. The npm scripts only compile the
plugin's `blocks/`. Theme blocks need the theme's own build.

## Block numbers are per request, not per post

The counter behind `id="cb-<index>"` starts at `CB_INITIAL_INDEX` once per PHP request, and goes up for every `acf/*`
block rendered through `render_block`. If the content is rendered twice in one request (for example, an SEO plugin
building an excerpt, or a second loop on the page), the second pass continues the count. Then the ids differ from a
page that renders the content once. Editor previews always use `CB_INITIAL_INDEX`. Do not hard-code links to `#cb-3`.
For a stable link target, put your own `id` on an element in `template.php`, for example from an ACF text field.

## `cb_blocks_dirs` must be added early

`cb_get_blocks()` reads the block folders once, at `after_setup_theme` (priority 0), and caches them. Add your
`cb_blocks_dirs` filter before that: at the top level of the theme's `functions.php`, or in a plugin. If you add it
inside an `after_setup_theme`, `init` or later hook, it has no effect.

The same goes for the overridable constants (`CB_INITIAL_INDEX`, `CB_TEMPLATE_POST_TYPES`, `BLOCK_GENERAL_SETTINGS`).
Define them in `functions.php`, outside any hook.

## Field names with a colon

`block-settings` works from field **names** such as `class:theme` and `style:--inner-max-width`. Type the name
yourself in the ACF field editor, because ACF does not generate names like these from the label. If you rename a
field, the values saved under the old name are no longer read.

## The `acf` folder name is reserved

A folder named `acf` directly inside a `blocks/` directory is a general ACF JSON folder, not a block. You cannot have
a block named `acf`.
