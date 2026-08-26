<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_gallery_page_block_text(array $block): string
{
    $text = wp_strip_all_tags(render_block($block), true);
    return trim(wp_specialchars_decode($text, ENT_QUOTES));
}

function blog_custom_gallery_page_image_ids(array $block): array
{
    $ids = array();

    if (!empty($block['attrs']['ids']) && is_array($block['attrs']['ids'])) {
        $ids = array_map('absint', $block['attrs']['ids']);
    }

    $walk = static function (array $blocks) use (&$walk, &$ids): void {
        foreach ($blocks as $inner_block) {
            if (($inner_block['blockName'] ?? '') === 'core/image' && !empty($inner_block['attrs']['id'])) {
                $ids[] = absint($inner_block['attrs']['id']);
            }

            if (!empty($inner_block['innerBlocks']) && is_array($inner_block['innerBlocks'])) {
                $walk($inner_block['innerBlocks']);
            }
        }
    };

    $walk($block['innerBlocks'] ?? array());

    return array_values(array_unique(array_filter($ids)));
}

function blog_custom_gallery_page_is_public_image(int $attachment_id): bool
{
    $attachment = get_post($attachment_id);

    if (!($attachment instanceof WP_Post)
        || $attachment->post_type !== 'attachment'
        || !in_array($attachment->post_status, array('inherit', 'publish'), true)
        || !wp_attachment_is_image($attachment_id)
        || !wp_get_attachment_url($attachment_id)) {
        return false;
    }

    if ($attachment->post_parent > 0 && !current_user_can('read_post', $attachment->post_parent)) {
        return false;
    }

    return true;
}

function blog_custom_gallery_page_slug_base(string $title, string $anchor = ''): string
{
    $slug = sanitize_title($anchor ?: $title);

    if (!$slug || strpos($slug, '%') !== false) {
        $slug = 'album-' . substr(md5($anchor ?: $title), 0, 10);
    }

    return $slug;
}

function blog_custom_gallery_page_unique_slugs(array $albums): array
{
    $totals = array_count_values(array_column($albums, 'slug_base'));
    $used = array();

    foreach ($albums as &$album) {
        $slug = $album['slug_base'];
        if (($totals[$slug] ?? 0) > 1) {
            $slug .= '-' . substr(md5($album['title'] . '|' . $album['cover_id']), 0, 8);
        }

        $candidate = $slug;
        $suffix = 2;
        while (isset($used[$candidate])) {
            $candidate = $slug . '-' . $suffix;
            $suffix++;
        }

        $album['slug'] = $candidate;
        unset($album['slug_base']);
        $used[$candidate] = true;
    }
    unset($album);

    return $albums;
}

function blog_custom_gallery_page_parse(string $content): array
{
    $candidates = array();
    $pending_title = '';
    $pending_description = '';
    $pending_anchor = '';

    foreach (parse_blocks($content) as $block) {
        $block_name = $block['blockName'] ?? '';

        if ($block_name === 'core/heading') {
            $pending_title = blog_custom_gallery_page_block_text($block);
            $pending_description = '';
            $pending_anchor = isset($block['attrs']['anchor']) ? sanitize_title((string) $block['attrs']['anchor']) : '';
            continue;
        }

        if ($block_name === 'core/paragraph' && $pending_title !== '' && $pending_description === '') {
            $pending_description = blog_custom_gallery_page_block_text($block);
            continue;
        }

        if ($block_name !== 'core/gallery' || $pending_title === '') {
            continue;
        }

        $image_ids = blog_custom_gallery_page_image_ids($block);
        if ($image_ids) {
            $candidates[] = array(
                'title' => $pending_title,
                'description' => $pending_description,
                'image_ids' => $image_ids,
                'slug_base' => blog_custom_gallery_page_slug_base($pending_title, $pending_anchor),
            );
        }

        $pending_title = '';
        $pending_description = '';
        $pending_anchor = '';
    }

    if (!$candidates) {
        return array();
    }

    $all_ids = array_values(array_unique(array_merge(...array_column($candidates, 'image_ids'))));
    $attachments = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => array('inherit', 'publish'),
        'post_mime_type' => 'image',
        'post__in' => $all_ids,
        'posts_per_page' => count($all_ids),
        'orderby' => 'post__in',
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ));
    $public_ids = array();

    foreach ($attachments as $attachment) {
        if (blog_custom_gallery_page_is_public_image((int) $attachment->ID)) {
            $public_ids[(int) $attachment->ID] = true;
        }
    }

    $albums = array();
    foreach ($candidates as $candidate) {
        $image_ids = array_values(array_filter($candidate['image_ids'], static function ($attachment_id) use ($public_ids) {
            return isset($public_ids[$attachment_id]);
        }));

        if (!$image_ids) {
            continue;
        }

        $candidate['image_ids'] = $image_ids;
        $candidate['cover_id'] = $image_ids[0];
        $candidate['count'] = count($image_ids);
        $albums[] = $candidate;
    }

    return blog_custom_gallery_page_unique_slugs($albums);
}

function blog_custom_gallery_page_requested_slug(): string
{
    if (!isset($_GET['album']) || !is_string($_GET['album'])) {
        return '';
    }

    return substr(sanitize_title(wp_unslash($_GET['album'])), 0, 190);
}

function blog_custom_gallery_page_find_album(array $albums, string $slug): ?array
{
    foreach ($albums as $album) {
        if (hash_equals($album['slug'], $slug)) {
            return $album;
        }
    }

    return null;
}
