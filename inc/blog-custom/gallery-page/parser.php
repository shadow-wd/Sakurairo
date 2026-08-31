<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Read a plain-text album description from the photo_album editor content.
 */
function blog_custom_gallery_page_album_description(WP_Post $album): string
{
    $content = strip_shortcodes((string) $album->post_content);
    return trim(wp_strip_all_tags($content, true));
}

/**
 * Return image attachments owned by one album in their saved order.
 */
function blog_custom_gallery_page_photo_ids(int $album_id): array
{
    if ($album_id <= 0 || get_post_type($album_id) !== 'photo_album') {
        return array();
    }

    return array_map('intval', get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_parent' => $album_id,
        'post_mime_type' => 'image',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => array('menu_order' => 'ASC', 'ID' => 'ASC'),
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    )));
}

function blog_custom_gallery_page_owned_photo(int $album_id, int $attachment_id): bool
{
    $attachment = get_post($attachment_id);
    return $attachment instanceof WP_Post
        && $attachment->post_type === 'attachment'
        && $attachment->post_status === 'inherit'
        && (int) $attachment->post_parent === $album_id
        && wp_attachment_is_image($attachment_id)
        && (bool) wp_get_attachment_url($attachment_id);
}

/**
 * Use the saved cover only when it belongs to the album, otherwise use its
 * first ordered photo.
 */
function blog_custom_gallery_page_cover_id(int $album_id, array $photo_ids): int
{
    $cover_id = absint(get_post_meta($album_id, '_thumbnail_id', true));
    if ($cover_id > 0 && blog_custom_gallery_page_owned_photo($album_id, $cover_id)) {
        return $cover_id;
    }

    return $photo_ids ? (int) $photo_ids[0] : 0;
}

function blog_custom_gallery_page_album_data(WP_Post $album): array
{
    $photo_ids = blog_custom_gallery_page_photo_ids((int) $album->ID);
    return array(
        'id' => (int) $album->ID,
        'title' => get_the_title($album),
        'description' => blog_custom_gallery_page_album_description($album),
        'image_ids' => $photo_ids,
        'cover_id' => blog_custom_gallery_page_cover_id((int) $album->ID, $photo_ids),
        'count' => count($photo_ids),
        'slug' => (string) $album->post_name,
    );
}

/**
 * Query every published album for the /gallery/ index.
 */
function blog_custom_gallery_page_albums(): array
{
    $posts = get_posts(array(
        'post_type' => 'photo_album',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => array('menu_order' => 'ASC', 'date' => 'DESC'),
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ));

    return array_map('blog_custom_gallery_page_album_data', $posts);
}

function blog_custom_gallery_page_requested_slug(): string
{
    if (!isset($_GET['album']) || !is_string($_GET['album'])) {
        return '';
    }

    $slug = sanitize_title(wp_unslash($_GET['album']));
    if ($slug === '' || strlen($slug) > 200) {
        return '';
    }

    return $slug;
}

/**
 * Query one public album by slug. Draft, private and trashed albums never
 * reach the front end.
 */
function blog_custom_gallery_page_find_album(string $slug): ?array
{
    if ($slug === '') {
        return null;
    }

    $posts = get_posts(array(
        'post_type' => 'photo_album',
        'post_status' => 'publish',
        'name' => $slug,
        'posts_per_page' => 1,
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ));

    return $posts ? blog_custom_gallery_page_album_data($posts[0]) : null;
}
