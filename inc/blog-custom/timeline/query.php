<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_timeline_prepare(): void
{
    add_filter('body_class', 'blog_custom_timeline_body_class');
    add_filter('post_thumbnail_id', 'blog_custom_timeline_cover_thumbnail_id', 10, 2);
    add_filter('image_downsize', 'blog_custom_timeline_cover_image', 10, 3);

    $style_path = get_template_directory() . '/inc/blog-custom/timeline/style.css';
    wp_enqueue_style(
        'blog-custom-timeline',
        get_template_directory_uri() . '/inc/blog-custom/timeline/style.css',
        array(),
        file_exists($style_path) ? (string) filemtime($style_path) : null
    );
}

function blog_custom_timeline_body_class(array $classes): array
{
    $classes[] = 'blog-custom-timeline-page';
    return $classes;
}

function blog_custom_timeline_finish_cover(): void
{
    remove_filter('post_thumbnail_id', 'blog_custom_timeline_cover_thumbnail_id', 10);
    remove_filter('image_downsize', 'blog_custom_timeline_cover_image', 10);
}

function blog_custom_timeline_cover_thumbnail_id($thumbnail_id, $post): int
{
    if ($thumbnail_id || !($post instanceof WP_Post) || $post->ID !== get_queried_object_id()) {
        return (int) $thumbnail_id;
    }

    return -20260825;
}

function blog_custom_timeline_cover_image($downsize, int $attachment_id, $size)
{
    if ($attachment_id !== -20260825 || $size !== 'full') {
        return $downsize;
    }

    static $fallback_url = null;
    if ($fallback_url === null) {
        $fallback_url = function_exists('get_random_bg_url') ? get_random_bg_url() : '';
        if (!$fallback_url) {
            $fallback_url = get_template_directory_uri() . '/inc/blog-custom/timeline/placeholder.svg';
        }
    }

    return array($fallback_url, 1920, 1080, false);
}

function blog_custom_timeline_current_page(): int
{
    return max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
}

function blog_custom_timeline_query(): WP_Query
{
    $query = new WP_Query(array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'has_password' => false,
        'orderby' => 'date',
        'order' => 'DESC',
        'posts_per_page' => max(1, (int) get_option('posts_per_page', 10)),
        'paged' => blog_custom_timeline_current_page(),
        'ignore_sticky_posts' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
        'no_found_rows' => false,
    ));

    if ($query->have_posts()) {
        update_post_thumbnail_cache($query);
    }

    return $query;
}

function blog_custom_timeline_thumbnail_url(int $post_id): string
{
    $thumbnail_url = get_the_post_thumbnail_url($post_id, 'thumbnail');
    if ($thumbnail_url) {
        return $thumbnail_url;
    }

    static $fallback_url = null;
    if ($fallback_url === null) {
        $fallback_url = function_exists('DEFAULT_FEATURE_IMAGE') ? DEFAULT_FEATURE_IMAGE() : '';
        if (!$fallback_url) {
            $fallback_url = get_template_directory_uri() . '/inc/blog-custom/timeline/placeholder.svg';
        }
    }

    return $fallback_url;
}
