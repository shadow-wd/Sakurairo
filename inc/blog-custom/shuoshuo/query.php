<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_shuoshuo_mark_archive_query(WP_Query $query): void
{
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('shuoshuo')) {
        return;
    }

    $query->set('blog_custom_shuoshuo_archive', true);
}
add_action('pre_get_posts', 'blog_custom_shuoshuo_mark_archive_query', 9);

function blog_custom_shuoshuo_archive_query(WP_Query $query): void
{
    if (is_admin() || !$query->is_main_query() || !$query->get('blog_custom_shuoshuo_archive')) {
        return;
    }

    $query->set('post_type', 'shuoshuo');
    $query->set('post_status', 'publish');
    $query->set('orderby', 'date');
    $query->set('order', 'DESC');
}
add_action('pre_get_posts', 'blog_custom_shuoshuo_archive_query', 20);

function blog_custom_shuoshuo_default_comment_status(string $status, string $post_type): string
{
    return $post_type === 'shuoshuo' ? 'closed' : $status;
}
add_filter('get_default_comment_status', 'blog_custom_shuoshuo_default_comment_status', 10, 2);

function blog_custom_shuoshuo_comments_open(bool $open, int $post_id): bool
{
    return !is_admin() && get_post_type($post_id) === 'shuoshuo' ? false : $open;
}
add_filter('comments_open', 'blog_custom_shuoshuo_comments_open', 10, 2);

function blog_custom_shuoshuo_archive_pattern_image_url($url)
{
    if (!is_post_type_archive('shuoshuo')) {
        return $url;
    }

    $cover_url = function_exists('get_random_bg_url') ? get_random_bg_url() : '';
    return $cover_url ?: $url;
}
add_filter('sakurairo_archive_pattern_image_url', 'blog_custom_shuoshuo_archive_pattern_image_url');

function blog_custom_shuoshuo_archive_pattern_description(string $description): string
{
    return is_post_type_archive('shuoshuo') ? '' : $description;
}
add_filter('sakurairo_archive_pattern_description', 'blog_custom_shuoshuo_archive_pattern_description');

function blog_custom_shuoshuo_archive_pattern_title($title): string
{
    return is_post_type_archive('shuoshuo') ? __('说说', 'sakurairo') : (string) $title;
}
add_filter('sakurairo_archive_pattern_title', 'blog_custom_shuoshuo_archive_pattern_title');
