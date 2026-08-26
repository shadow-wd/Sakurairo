<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_tags_page_prepare(): void
{
    add_filter('body_class', 'blog_custom_tags_page_body_class');
    add_filter('post_thumbnail_id', 'blog_custom_tags_page_cover_thumbnail_id', 10, 2);
    add_filter('image_downsize', 'blog_custom_tags_page_cover_image', 10, 3);

    $style_path = get_template_directory() . '/inc/blog-custom/tags-page/style.css';
    wp_enqueue_style(
        'blog-custom-tags-page',
        get_template_directory_uri() . '/inc/blog-custom/tags-page/style.css',
        array(),
        file_exists($style_path) ? (string) filemtime($style_path) : null
    );
}

function blog_custom_tags_page_body_class(array $classes): array
{
    $classes[] = 'blog-custom-tags-page';
    return $classes;
}

function blog_custom_tags_page_finish_cover(): void
{
    remove_filter('post_thumbnail_id', 'blog_custom_tags_page_cover_thumbnail_id', 10);
    remove_filter('image_downsize', 'blog_custom_tags_page_cover_image', 10);
}

function blog_custom_tags_page_cover_thumbnail_id($thumbnail_id, $post): int
{
    if ($thumbnail_id || !($post instanceof WP_Post) || $post->ID !== get_queried_object_id()) {
        return (int) $thumbnail_id;
    }

    return -20260826;
}

function blog_custom_tags_page_cover_image($downsize, int $attachment_id, $size)
{
    if ($attachment_id !== -20260826 || $size !== 'full') {
        return $downsize;
    }

    static $fallback_url = null;
    if ($fallback_url === null) {
        $fallback_url = function_exists('get_random_bg_url') ? get_random_bg_url() : '';
        if (!$fallback_url) {
            $fallback_url = get_template_directory_uri() . '/inc/blog-custom/tags-page/placeholder.svg';
        }
    }

    return array($fallback_url, 1920, 1080, false);
}

function blog_custom_tags_page_get_tags(): array
{
    $tags = get_terms(array(
        'taxonomy' => 'post_tag',
        'hide_empty' => true,
        'orderby' => 'count',
        'order' => 'DESC',
    ));

    if (is_wp_error($tags)) {
        return array();
    }

    return array_values(array_filter($tags, static function ($tag) {
        return $tag instanceof WP_Term && (int) $tag->count > 0;
    }));
}

function blog_custom_tags_page_scale(int $count, int $minimum, int $maximum): array
{
    if ($minimum === $maximum) {
        return array('size' => '21px', 'weight' => '500');
    }

    $ratio = (log($count + 1) - log($minimum + 1)) / (log($maximum + 1) - log($minimum + 1));

    return array(
        'size' => number_format(12 + 18 * $ratio, 1, '.', '') . 'px',
        'weight' => (string) (400 + round(2 * $ratio) * 100),
    );
}

function blog_custom_tags_page_color_index(WP_Term $tag): int
{
    return abs((int) $tag->term_id) % 7;
}

function blog_custom_tags_page_render(): void
{
    $tags = blog_custom_tags_page_get_tags();
    $items = array();

    if (!empty($tags)) {
        $counts = array_map(static function ($tag) {
            return (int) $tag->count;
        }, $tags);
        $minimum = min($counts);
        $maximum = max($counts);

        foreach ($tags as $tag) {
            $tag_url = get_term_link($tag);
            if (is_wp_error($tag_url)) {
                continue;
            }

            $scale = blog_custom_tags_page_scale((int) $tag->count, $minimum, $maximum);
            $items[] = array(
                'name' => $tag->name,
                'url' => $tag_url,
                'count' => (int) $tag->count,
                'size' => $scale['size'],
                'weight' => $scale['weight'],
                'color_index' => blog_custom_tags_page_color_index($tag),
            );
        }
    }
    ?>
    <div id="primary" class="blog-custom-tags-page-content content-area">
        <main id="main" class="blog-custom-tags-page-main site-main" role="main">
            <section class="blog-custom-tags-page-card" aria-labelledby="blog-custom-tags-page-title">
                <h1 id="blog-custom-tags-page-title" class="blog-custom-tags-page-title">
                    <?php echo esc_html(sprintf('标签 - %s', number_format_i18n(count($items)))); ?>
                </h1>
                <?php if (!empty($items)) : ?>
                    <div class="blog-custom-tags-page-cloud">
                        <?php foreach ($items as $item) : ?>
                            <?php $description = sprintf('%1$s，共 %2$s 篇文章', $item['name'], number_format_i18n($item['count'])); ?>
                            <a
                                class="blog-custom-tags-page-tag blog-custom-tags-page-color-<?php echo esc_attr((string) $item['color_index']); ?>"
                                href="<?php echo esc_url($item['url']); ?>"
                                title="<?php echo esc_attr($description); ?>"
                                aria-label="<?php echo esc_attr($description); ?>"
                                style="--blog-custom-tags-page-size: <?php echo esc_attr($item['size']); ?>; --blog-custom-tags-page-weight: <?php echo esc_attr($item['weight']); ?>;"
                            ><?php echo esc_html($item['name']); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="blog-custom-tags-page-empty"><?php esc_html_e('暂时还没有标签', 'sakurairo'); ?></p>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php
}
