<?php
    /*
     * Template Name: Custom Blocks
     *
     * Optional page template: the header, the post content and the footer.
     * Override it with `custom-blocks/template-custom-blocks.php` in the (child) theme.
     */

    defined('ABSPATH') || exit;

    get_header();
?>

<main class="cb-main">
    <?php
        while (have_posts()) {
            the_post();
            the_content();
        }
    ?>
</main>

<?php get_footer(); ?>
