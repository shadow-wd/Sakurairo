<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_about_print_style(): void
{
    blog_custom_about_register_style();
    if (!wp_style_is('blog-custom-about', 'registered')) {
        return;
    }

    wp_enqueue_style('blog-custom-about');
    wp_print_styles(array('blog-custom-about'));
}

function blog_custom_about_render(): void
{
    while (have_posts()) {
        the_post();
        blog_custom_about_print_style();
        ?>
        <div id="primary" class="blog-custom-about-page content-area">
            <main id="main" class="blog-custom-about-main site-main" role="main">
                <article id="post-<?php echo esc_attr((string) get_the_ID()); ?>" <?php post_class('blog-custom-about-shell'); ?>>
                    <div class="blog-custom-about-editor">
                        <?php
                        the_content('', true);
                        wp_link_pages(array(
                            'before' => '<nav class="blog-custom-about-page-links" aria-label="' . esc_attr__('页面', 'sakurairo') . '">',
                            'after' => '</nav>',
                        ));
                        ?>
                    </div>
                </article>
            </main>
        </div>
        <?php
    }
}
