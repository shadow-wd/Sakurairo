<?php

if (!defined('ABSPATH')) {
    exit;
}

const SAKURAIRO_BC_STATS_CACHE_KEY = 'sakurairo_bc_home_stats_v1';

function sakurairo_bc_flush_stats_cache(): void
{
    delete_transient(SAKURAIRO_BC_STATS_CACHE_KEY);
}
add_action('save_post_post', 'sakurairo_bc_flush_stats_cache', 30);
add_action('before_delete_post', 'sakurairo_bc_flush_stats_cache');
add_action('trashed_post', 'sakurairo_bc_flush_stats_cache');
add_action('untrashed_post', 'sakurairo_bc_flush_stats_cache');
add_action('csf_iro_options_saved', 'sakurairo_bc_flush_stats_cache');

function sakurairo_bc_get_content_counts(): array
{
    $post_counts = wp_count_posts('post');
    $category_count = wp_count_terms(array('taxonomy' => 'category', 'hide_empty' => true));
    $tag_count = wp_count_terms(array('taxonomy' => 'post_tag', 'hide_empty' => true));

    return array(
        'posts' => isset($post_counts->publish) ? (int) $post_counts->publish : 0,
        'categories' => is_wp_error($category_count) ? 0 : (int) $category_count,
        'tags' => is_wp_error($tag_count) ? 0 : (int) $tag_count,
    );
}

function sakurairo_bc_fill_missing_word_counts(): void
{
    global $wpdb;

    $sql = $wpdb->prepare(
        "SELECT p.ID
        FROM {$wpdb->posts} p
        WHERE p.post_type = %s
          AND p.post_status = %s
          AND NOT EXISTS (
              SELECT 1 FROM {$wpdb->postmeta} pm
              WHERE pm.post_id = p.ID AND pm.meta_key = %s
          )",
        'post',
        'publish',
        'post_words_count'
    );
    $post_ids = $wpdb->get_col($sql);

    if (!function_exists('count_post_words')) {
        return;
    }

    foreach ($post_ids as $post_id) {
        count_post_words((int) $post_id);
    }
}

function sakurairo_bc_sum_post_meta(string $meta_key): int
{
    global $wpdb;

    $sql = $wpdb->prepare(
        "SELECT COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)), 0)
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
        WHERE p.post_type = %s AND p.post_status = %s AND pm.meta_key = %s",
        'post',
        'publish',
        $meta_key
    );

    return (int) $wpdb->get_var($sql);
}

function sakurairo_bc_get_total_views(): int
{
    if (iro_opt('statistics_api') === 'wp_statistics' && function_exists('wp_statistics_pages')) {
        $post_ids = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'suppress_filters' => false,
        ));
        $views = 0;
        foreach ($post_ids as $post_id) {
            $views += (int) wp_statistics_pages('total', 'uri', $post_id);
        }
        return $views;
    }

    return sakurairo_bc_sum_post_meta('views');
}

function sakurairo_bc_get_latest_modified_timestamp(): int
{
    global $wpdb;

    $sql = $wpdb->prepare(
        "SELECT MAX(post_modified_gmt)
        FROM {$wpdb->posts}
        WHERE post_type = %s AND post_status = %s",
        'post',
        'publish'
    );
    $modified_gmt = (string) $wpdb->get_var($sql);

    if ($modified_gmt === '' || $modified_gmt === '0000-00-00 00:00:00') {
        return 0;
    }

    return (int) strtotime($modified_gmt . ' UTC');
}

function sakurairo_bc_get_home_stats(): array
{
    $stats = get_transient(SAKURAIRO_BC_STATS_CACHE_KEY);
    if (is_array($stats)) {
        return $stats;
    }

    sakurairo_bc_fill_missing_word_counts();
    $stats = array(
        'words' => sakurairo_bc_sum_post_meta('post_words_count'),
        'views' => sakurairo_bc_get_total_views(),
        'latest_modified' => sakurairo_bc_get_latest_modified_timestamp(),
    );
    set_transient(SAKURAIRO_BC_STATS_CACHE_KEY, $stats, HOUR_IN_SECONDS);

    return $stats;
}

function sakurairo_bc_get_blog_days()
{
    $start_date = (string) iro_opt('sakurairo_bc_start_date', '');
    if ($start_date === '') {
        return null;
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $start_date, wp_timezone());
    if (!$start) {
        return null;
    }

    $today = new DateTimeImmutable('today', wp_timezone());
    return $start > $today ? 0 : (int) $start->diff($today)->days;
}

function sakurairo_bc_format_number(int $number): string
{
    if ($number >= 1000000) {
        return number_format_i18n($number / 1000000, 1) . 'M';
    }
    if ($number >= 1000) {
        return number_format_i18n($number / 1000, 1) . 'K';
    }

    return number_format_i18n($number);
}

function sakurairo_bc_format_relative_time(int $timestamp): string
{
    if ($timestamp <= 0) {
        return __('暂无文章', 'sakurairo');
    }

    $minutes = max(0, (int) floor((current_time('timestamp', true) - $timestamp) / MINUTE_IN_SECONDS));
    if (function_exists('format_time_diff')) {
        return format_time_diff($minutes);
    }

    return human_time_diff($timestamp, current_time('timestamp', true));
}

function sakurairo_bc_get_tags(): array
{
    $limit = max(1, min(60, (int) iro_opt('sakurairo_bc_tag_limit', 24)));
    $tags = get_terms(array(
        'taxonomy' => 'post_tag',
        'hide_empty' => true,
        'orderby' => 'count',
        'order' => 'DESC',
        'number' => $limit,
    ));

    return is_wp_error($tags) ? array() : $tags;
}

function sakurairo_bc_get_tag_scale(WP_Term $tag, array $tags): array
{
    if (empty($tags)) {
        return array('font_size' => '15px', 'font_weight' => '500');
    }

    $counts = array_map(static function ($item) {
        return (int) $item->count;
    }, $tags);
    $minimum = min($counts);
    $maximum = max($counts);

    if ($minimum === $maximum) {
        return array('font_size' => '15px', 'font_weight' => '500');
    }

    $ratio = (log($tag->count + 1) - log($minimum + 1)) / (log($maximum + 1) - log($minimum + 1));
    $font_size = number_format(13 + 5 * $ratio, 1, '.', '') . 'px';
    $font_weight = (string) (400 + round(2 * $ratio) * 100);

    return array('font_size' => $font_size, 'font_weight' => $font_weight);
}

function sakurairo_bc_get_tag_color_index(WP_Term $tag): int
{
    return abs((int) $tag->term_id) % 7;
}
