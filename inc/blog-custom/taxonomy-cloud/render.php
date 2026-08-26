<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_taxonomy_cloud_config(string $taxonomy): array
{
    $configs = array(
        'post_tag' => array(
            'label' => '标签',
            'empty' => '暂时还没有标签',
            'modifier' => 'tag',
            'minimum_size' => 12,
            'maximum_size' => 30,
            'equal_size' => 21,
        ),
        'category' => array(
            'label' => '分类',
            'empty' => '暂时还没有分类',
            'modifier' => 'category',
            'minimum_size' => 16,
            'maximum_size' => 30,
            'equal_size' => 23,
        ),
    );

    return $configs[$taxonomy] ?? $configs['post_tag'];
}

function blog_custom_taxonomy_cloud_prepare(string $taxonomy): void
{
    if (!in_array($taxonomy, array('post_tag', 'category'), true)) {
        $taxonomy = 'post_tag';
    }

    $GLOBALS['blog_custom_taxonomy_cloud_taxonomy'] = $taxonomy;
    add_filter('body_class', 'blog_custom_taxonomy_cloud_body_class');
    add_filter('post_thumbnail_id', 'blog_custom_taxonomy_cloud_cover_thumbnail_id', 10, 2);
    add_filter('image_downsize', 'blog_custom_taxonomy_cloud_cover_image', 10, 3);
}

function blog_custom_taxonomy_cloud_body_class(array $classes): array
{
    $taxonomy = $GLOBALS['blog_custom_taxonomy_cloud_taxonomy'] ?? 'post_tag';
    $config = blog_custom_taxonomy_cloud_config($taxonomy);
    $classes[] = 'blog-custom-taxonomy-cloud-page';
    $classes[] = 'blog-custom-taxonomy-cloud-page--' . $config['modifier'];

    return $classes;
}

function blog_custom_taxonomy_cloud_finish_cover(): void
{
    remove_filter('post_thumbnail_id', 'blog_custom_taxonomy_cloud_cover_thumbnail_id', 10);
    remove_filter('image_downsize', 'blog_custom_taxonomy_cloud_cover_image', 10);
}

function blog_custom_taxonomy_cloud_cover_thumbnail_id($thumbnail_id, $post): int
{
    if ($thumbnail_id || !($post instanceof WP_Post) || $post->ID !== get_queried_object_id()) {
        return (int) $thumbnail_id;
    }

    return -20260826;
}

function blog_custom_taxonomy_cloud_cover_image($downsize, int $attachment_id, $size)
{
    if ($attachment_id !== -20260826 || $size !== 'full') {
        return $downsize;
    }

    static $fallback_url = null;
    if ($fallback_url === null) {
        $fallback_url = function_exists('get_random_bg_url') ? get_random_bg_url() : '';
        if (!$fallback_url) {
            $fallback_url = get_template_directory_uri() . '/inc/blog-custom/taxonomy-cloud/placeholder.svg';
        }
    }

    return array($fallback_url, 1920, 1080, false);
}

function blog_custom_taxonomy_cloud_get_terms(string $taxonomy): array
{
    $args = array(
        'taxonomy' => $taxonomy,
        'hide_empty' => true,
        'orderby' => 'count',
        'order' => 'DESC',
    );

    if ($taxonomy === 'category') {
        $default_category = absint(get_option('default_category'));
        $args['pad_counts'] = true;
        if ($default_category) {
            $args['exclude'] = array($default_category);
        }
    }

    $terms = get_terms($args);
    if (is_wp_error($terms)) {
        return array();
    }

    return array_values(array_filter($terms, static function ($term) {
        return $term instanceof WP_Term && (int) $term->count > 0;
    }));
}

function blog_custom_taxonomy_cloud_scale(int $count, int $minimum, int $maximum, array $config): array
{
    if ($minimum === $maximum) {
        return array(
            'size' => number_format((float) $config['equal_size'], 1, '.', '') . 'px',
            'weight' => '500',
        );
    }

    $denominator = log($maximum + 1) - log($minimum + 1);
    $ratio = $denominator > 0 ? (log($count + 1) - log($minimum + 1)) / $denominator : 0.5;
    $size = $config['minimum_size'] + ($config['maximum_size'] - $config['minimum_size']) * $ratio;

    return array(
        'size' => number_format($size, 1, '.', '') . 'px',
        'weight' => (string) (400 + round(2 * $ratio) * 100),
    );
}

function blog_custom_taxonomy_cloud_get_items(string $taxonomy): array
{
    $terms = blog_custom_taxonomy_cloud_get_terms($taxonomy);
    if (!$terms) {
        return array();
    }

    $config = blog_custom_taxonomy_cloud_config($taxonomy);
    $counts = array_map(static function ($term) {
        return (int) $term->count;
    }, $terms);
    $minimum = min($counts);
    $maximum = max($counts);
    $items = array();

    foreach ($terms as $term) {
        $term_url = get_term_link($term, $taxonomy);
        if (is_wp_error($term_url)) {
            continue;
        }

        $scale = blog_custom_taxonomy_cloud_scale((int) $term->count, $minimum, $maximum, $config);
        $items[] = array(
            'term_id' => (int) $term->term_id,
            'parent' => (int) $term->parent,
            'name' => $term->name,
            'url' => $term_url,
            'count' => (int) $term->count,
            'size' => $scale['size'],
            'weight' => $scale['weight'],
            'color_index' => abs((int) $term->term_id) % 7,
        );
    }

    return $items;
}

function blog_custom_taxonomy_cloud_render(string $taxonomy): void
{
    $config = blog_custom_taxonomy_cloud_config($taxonomy);
    $items = blog_custom_taxonomy_cloud_get_items($taxonomy);
    $title_id = 'blog-custom-taxonomy-cloud-title-' . $config['modifier'];
    ?>
    <div id="primary" class="blog-custom-taxonomy-cloud-content content-area">
        <main id="main" class="blog-custom-taxonomy-cloud-main site-main" role="main">
            <section class="blog-custom-taxonomy-cloud blog-custom-taxonomy-cloud--<?php echo esc_attr($config['modifier']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <h1 id="<?php echo esc_attr($title_id); ?>" class="blog-custom-taxonomy-cloud-title">
                    <?php echo esc_html(sprintf('%1$s - %2$s', $config['label'], number_format_i18n(count($items)))); ?>
                </h1>
                <?php if ($items) : ?>
                    <div class="blog-custom-taxonomy-cloud-list">
                        <?php foreach ($items as $item) : ?>
                            <?php $description = sprintf('%1$s，共 %2$s 篇文章', $item['name'], number_format_i18n($item['count'])); ?>
                            <a
                                class="blog-custom-taxonomy-cloud-item blog-custom-taxonomy-cloud-color-<?php echo esc_attr((string) $item['color_index']); ?>"
                                href="<?php echo esc_url($item['url']); ?>"
                                title="<?php echo esc_attr($description); ?>"
                                aria-label="<?php echo esc_attr($description); ?>"
                                data-term-id="<?php echo esc_attr((string) $item['term_id']); ?>"
                                data-parent="<?php echo esc_attr((string) $item['parent']); ?>"
                                style="--blog-custom-taxonomy-cloud-size: <?php echo esc_attr($item['size']); ?>; --blog-custom-taxonomy-cloud-weight: <?php echo esc_attr($item['weight']); ?>;"
                            ><?php echo esc_html($item['name']); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="blog-custom-taxonomy-cloud-empty"><?php echo esc_html($config['empty']); ?></p>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php
}
