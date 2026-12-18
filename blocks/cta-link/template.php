<?php
    /**
     * CTA with Link: a title and one link button.
     *
     * In scope: $block (the ACF block array), $fields (the `block` group), $controller.
     *
     * @var string|null $title
     * @var array{title: string, url: string, target: string}|string $link ACF returns '' when empty
     */

    defined('ABSPATH') || exit;

    $title = $fields['title'] ?? '';
    $link = $fields['link'] ?? '';
?>

<div class="inner">
    <?php if ($title) { ?>
        <h2 class="title">
            <?= esc_html($title) ?>
        </h2>
    <?php } ?>

    <?php if (!empty($link['url'])) { ?>
        <a
            class="link"
            href="<?= esc_url($link['url']) ?>"
            <?php if (!empty($link['target'])) { ?>
                target="<?= esc_attr($link['target']) ?>"
                rel="noopener"
            <?php } ?>
        >
            <?= esc_html($link['title'] ?: $link['url']) ?>
        </a>
    <?php } ?>
</div>
