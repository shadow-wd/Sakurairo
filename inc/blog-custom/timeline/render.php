<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_timeline_render(): void
{
    $timeline_query = blog_custom_timeline_query();
    $current_year = '';
    ?>
    <div id="primary" class="blog-custom-timeline-content content-area">
        <main id="main" class="blog-custom-timeline-main site-main" role="main">
            <section class="blog-custom-timeline-card" aria-label="<?php echo esc_attr(get_the_title(get_queried_object_id())); ?>">
                <?php if (!iro_opt('patternimg')) : ?>
                    <h1 class="blog-custom-timeline-page-title"><?php echo esc_html(get_the_title(get_queried_object_id())); ?></h1>
                <?php endif; ?>
                <?php if ($timeline_query->have_posts()) : ?>
                    <?php while ($timeline_query->have_posts()) : $timeline_query->the_post(); ?>
                        <?php
                        $post_year = get_the_date('Y');
                        if ($post_year !== $current_year) :
                            if ($current_year !== '') :
                                echo '</div></section>';
                            endif;
                            $current_year = $post_year;
                            ?>
                            <section class="blog-custom-timeline-year" aria-labelledby="blog-custom-timeline-year-<?php echo esc_attr($post_year); ?>">
                                <h2 id="blog-custom-timeline-year-<?php echo esc_attr($post_year); ?>" class="blog-custom-timeline-year-title"><?php echo esc_html($post_year); ?></h2>
                                <div class="blog-custom-timeline-list" role="list">
                        <?php endif; ?>
                        <?php
                        $post_id = get_the_ID();
                        $post_title = get_the_title();
                        $permalink = get_permalink();
                        $published = get_post_datetime($post_id);
                        $date_text = $published ? $published->setTimezone(wp_timezone())->format('Y-m-d H:i:s') : '';
                        ?>
                        <article class="blog-custom-timeline-item" role="listitem">
                            <span class="blog-custom-timeline-node" aria-hidden="true"></span>
                            <a class="blog-custom-timeline-thumbnail" href="<?php echo esc_url($permalink); ?>" aria-label="<?php echo esc_attr($post_title); ?>">
                                <img src="<?php echo esc_url(blog_custom_timeline_thumbnail_url($post_id)); ?>" alt="<?php echo esc_attr($post_title); ?>" width="100" height="100" loading="lazy" decoding="async">
                            </a>
                            <div class="blog-custom-timeline-entry-content">
                                <h3 class="blog-custom-timeline-post-title">
                                    <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($post_title); ?></a>
                                </h3>
                                <time class="blog-custom-timeline-date" datetime="<?php echo esc_attr($published ? $published->format(DATE_W3C) : ''); ?>"><?php echo esc_html($date_text); ?></time>
                            </div>
                        </article>
                    <?php endwhile; ?>
                    <?php echo '</div></section>'; ?>
                    <?php blog_custom_timeline_pagination($timeline_query); ?>
                <?php else : ?>
                    <p class="blog-custom-timeline-empty"><?php esc_html_e('No posts found.', 'sakurairo'); ?></p>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php
    wp_reset_postdata();
}

function blog_custom_timeline_pagination(WP_Query $timeline_query): void
{
    if ($timeline_query->max_num_pages < 2) {
        return;
    }

    $links = paginate_links(array(
        'base' => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
        'format' => '?paged=%#%',
        'current' => blog_custom_timeline_current_page(),
        'total' => (int) $timeline_query->max_num_pages,
        'type' => 'list',
        'end_size' => 1,
        'mid_size' => 1,
        'prev_text' => '<i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__('Previous page', 'sakurairo') . '</span>',
        'next_text' => '<span class="screen-reader-text">' . esc_html__('Next page', 'sakurairo') . '</span><i class="fa-solid fa-angle-right" aria-hidden="true"></i>',
    ));

    if ($links) {
        echo '<nav class="blog-custom-timeline-pagination" aria-label="' . esc_attr__('Posts navigation', 'sakurairo') . '">' . wp_kses_post($links) . '</nav>';
    }
}
