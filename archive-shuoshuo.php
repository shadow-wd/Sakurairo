<?php

if (!defined('ABSPATH')) {
    exit;
}

get_header();

global $wp_query;
if ($wp_query instanceof WP_Query) {
    blog_custom_shuoshuo_prime_archive_images($wp_query->posts);
}
?>

<div id="primary" class="blog-custom-shuoshuo-page-content content-area">
    <main id="main" class="blog-custom-shuoshuo-main site-main" role="main">
        <section class="entry-content blog-custom-shuoshuo-stream" aria-label="<?php esc_attr_e('说说', 'sakurairo'); ?>">
            <?php if (have_posts()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <?php blog_custom_shuoshuo_render_item(); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p class="blog-custom-shuoshuo-empty"><?php esc_html_e('暂时还没有说说', 'sakurairo'); ?></p>
            <?php endif; ?>
        </section>
        <?php blog_custom_shuoshuo_render_pagination(); ?>
    </main>
</div>

<?php
get_footer();
