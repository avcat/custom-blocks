<?php

namespace CustomBlocks;

/**
 * Builds the wrapper of one block: class names, inline style, id and extra
 * attributes. Created by templates/block-wrapper.php and passed to the block's
 * template.php as `$controller`.
 *
 * Sources, in the order they are applied:
 * - `cb-block cb-<name>` and the editor's "Additional CSS class(es)";
 * - `$fields['alignment']` -> class `alignment-<value>`;
 * - the `block-settings` ACF group: keys `class:<name>` and `style:<property>`;
 * - default spacing set in render.php: `$block['default']['spacing']`;
 * - the editor's spacing controls (margin/padding), with theme.json presets resolved.
 */
class BlockController {
    private array $block;
    private array $fields;
    private array $block_settings;
    private string $class_names;
    private string $style = '';
    private array $defaults = [];
    private string $block_id = '';
    private array $custom_attributes;

    private static ?array $spacing_presets = null;

    /**
     * @param array       $block          The ACF block array.
     * @param array|mixed $fields         The `block` ACF group: get_field('block').
     * @param array|mixed $block_settings The `block-settings` ACF group: get_field('block-settings').
     */
    public function __construct($block, $fields = [], $block_settings = []) {
        $this->block = is_array($block) ? $block : [];
        $this->fields = is_array($fields) ? $fields : [];
        $this->block_settings = is_array($block_settings) ? $block_settings : [];
        $this->class_names = $this->block['cb_block_classname'] ?? 'cb-block cb-' . $this->get_block_slug();
        $this->custom_attributes = is_array($this->block['custom_attributes'] ?? null) ? $this->block['custom_attributes'] : [];

        $this->init();
    }

    private function init() {
        $this->class_name_block_itself();
        $this->class_name_alignment();
        $this->style_or_class_name();
        $this->style_from_default_block();
        $this->style_from_editor_spacing();
        $this->add_block_id();
    }

    private function add_class_name($class_name) {
        $this->class_names .= ' ' . $class_name;
    }

    private function add_style_property($property, $value) {
        $this->style .= "$property: $value; ";
    }

    // "Additional CSS class(es)" from the editor sidebar.
    private function class_name_block_itself() {
        if (empty($this->block['className'])) {
            return;
        }

        $this->add_class_name($this->block['className']);
    }

    private function class_name_alignment() {
        if (empty($this->fields['alignment']) || !is_scalar($this->fields['alignment'])) {
            return;
        }

        $this->add_class_name('alignment-' . $this->fields['alignment']);
    }

    /**
     * `block-settings` keys:
     * - `class:<name>` => value: adds the class `<name>-<value>` (`<name>` alone when the value is true);
     * - `style:<property>` => value: adds `<property>: <value>;` (a bare number gets `px`).
     * Empty values and keys without a colon are ignored.
     */
    private function style_or_class_name() {
        foreach ($this->block_settings as $name => $value) {
            if (!is_string($name) || !str_contains($name, ':')) {
                continue;
            }

            if (!is_scalar($value) || $value === '' || $value === false || $value === null) {
                continue;
            }

            [$type, $property] = explode(':', $name, 2);

            if ($type === 'class') {
                $this->add_class_name($value === true ? $property : "$property-$value");
                continue;
            }

            if ($type === 'style') {
                if (is_numeric($value)) {
                    $value .= 'px';
                }

                $this->add_style_property($property, $value);
            }
        }
    }

    /**
     * Default spacing set in render.php before the wrapper is rendered:
     * `$block['default']['spacing']['padding']['top'] = '<preset slug>';`
     */
    private function style_from_default_block() {
        $spacing = $this->block['default']['spacing'] ?? null;

        if (!is_array($spacing)) {
            return;
        }

        foreach (['padding', 'margin'] as $type) {
            if (empty($spacing[$type]) || !is_array($spacing[$type])) {
                continue;
            }

            foreach ($spacing[$type] as $side => $slug) {
                $this->defaults["$type-$side"] = self::resolve_spacing_preset_value($slug);
            }
        }
    }

    /**
     * Margin/padding from the editor's spacing controls. Overrides the defaults per side.
     */
    private function style_from_editor_spacing() {
        $spacing_styles = $this->defaults;
        $spacing = $this->block['style']['spacing'] ?? null;

        if (is_array($spacing)) {
            foreach (['padding', 'margin'] as $type) {
                if (empty($spacing[$type]) || !is_array($spacing[$type])) {
                    continue;
                }

                foreach ($spacing[$type] as $side => $value) {
                    if ($value === 0 || $value === '0') {
                        $spacing_styles["$type-$side"] = '0px';
                        continue;
                    }

                    $value = str_replace('var:preset|spacing|', '', (string) $value);
                    $spacing_styles["$type-$side"] = self::resolve_spacing_preset_value($value);
                }
            }
        }

        foreach ($spacing_styles as $property => $value) {
            if (isset($value) && $value !== '') {
                $this->add_style_property($property, $value);
            }
        }
    }

    private function add_block_id() {
        $this->block_id = $this->get_block_slug() . ':' . $this->get_block('index');
    }

    /**
     * A theme.json spacing preset slug -> its size. Anything else is returned unchanged.
     */
    public static function resolve_spacing_preset_value($preset_slug) {
        if (self::$spacing_presets === null) {
            self::$spacing_presets = [];

            $sizes = function_exists('wp_get_global_settings')
                ? wp_get_global_settings(['spacing', 'spacingSizes'])
                : [];

            foreach (['default', 'theme', 'custom'] as $origin) {
                foreach ((array) ($sizes[$origin] ?? []) as $preset) {
                    if (isset($preset['slug'], $preset['size'])) {
                        self::$spacing_presets[(string) $preset['slug']] = $preset['size'];
                    }
                }
            }
        }

        return self::$spacing_presets[(string) $preset_slug] ?? $preset_slug;
    }

    /**
     * The block array, or one of its keys when it is set.
     */
    public function get_block($property = null) {
        if ($property !== null) {
            return $this->block[$property] ?? null;
        }

        return $this->block;
    }

    /**
     * The `block-settings` group, or one of its keys when it is set.
     */
    public function get_block_settings($property = null) {
        if ($property !== null) {
            return $this->block_settings[$property] ?? null;
        }

        return $this->block_settings;
    }

    public function get_fields() {
        return $this->fields;
    }

    public function get_class_names() {
        return $this->class_names;
    }

    public function get_style() {
        return rtrim($this->style);
    }

    /**
     * `<name>:<index>`, e.g. `cta-link:3`.
     */
    public function get_block_id() {
        return $this->block_id;
    }

    /**
     * `$block['custom_attributes']` (set in render.php) as escaped HTML attributes.
     */
    public function get_attributes() {
        $html = [];

        foreach ($this->custom_attributes as $name => $value) {
            $name = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $name);

            if ($name === '' || !is_scalar($value)) {
                continue;
            }

            $html[] = sprintf('%s="%s"', $name, esc_attr($value));
        }

        return implode(' ', $html);
    }

    /**
     * `acf/cta-link` -> `cta-link`.
     */
    public function get_block_slug() {
        $name = $this->block['name'] ?? '';
        $slash_index = strpos($name, '/');

        return $slash_index === false ? $name : substr($name, $slash_index + 1);
    }

    /**
     * The src URL of an embed's <iframe> HTML (e.g. an ACF oEmbed field), or ''.
     */
    public static function get_iframe_url($iframe) {
        if (!is_string($iframe) || !preg_match('/src="([^"]+)"/', $iframe, $matches)) {
            return '';
        }

        return $matches[1];
    }

    /**
     * An <img> tag from an ACF image array, or '' when there is no image.
     * Width and height are skipped when unknown (e.g. SVG).
     */
    public static function output_image($image_array) {
        if (!is_array($image_array) || empty($image_array['url'])) {
            return '';
        }

        $attributes = [
            'src="' . esc_url($image_array['url']) . '"',
            'alt="' . esc_attr($image_array['alt'] ?? '') . '"',
        ];

        if (!empty($image_array['width'])) {
            $attributes[] = 'width="' . esc_attr($image_array['width']) . '"';
        }

        if (!empty($image_array['height'])) {
            $attributes[] = 'height="' . esc_attr($image_array['height']) . '"';
        }

        return '<img ' . implode(' ', $attributes) . '>';
    }

    /**
     * True when the post (default: the queried object) contains `wp:acf/` blocks.
     * False for anything without post content: archives, terms, authors, search.
     */
    public static function does_page_contain_acf_blocks($post = null) {
        if (!$post) {
            $post = get_queried_object();
        }

        if (is_numeric($post)) {
            $post = get_post((int) $post);
        }

        if (!is_object($post) || empty($post->post_content) || !is_string($post->post_content)) {
            return false;
        }

        return str_contains($post->post_content, 'wp:acf/');
    }
}
