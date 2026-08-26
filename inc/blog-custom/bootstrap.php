<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/shuoshuo/bootstrap.php';

function sakurairo_bc_is_enabled(): bool
{
    return is_home() && (bool) iro_opt('sakurairo_bc_enabled', false);
}

function sakurairo_bc_body_class(array $classes): array
{
    if (sakurairo_bc_is_enabled()) {
        $classes[] = 'sakurairo-bc-enabled';
    }

    return $classes;
}
add_filter('body_class', 'sakurairo_bc_body_class');

function sakurairo_bc_style_assets(): array
{
    return array(
        'sakurairo-bc-home-sidebar' => '/inc/blog-custom/assets/home-sidebar.css',
        'blog-custom-taxonomy-cloud' => '/inc/blog-custom/taxonomy-cloud/style.css',
        'blog-custom-timeline' => '/inc/blog-custom/timeline/style.css',
        'blog-custom-gallery-page' => '/inc/blog-custom/gallery-page/style.css',
        'blog-custom-shuoshuo' => '/inc/blog-custom/shuoshuo/style.css',
    );
}

function sakurairo_bc_register_assets(): void
{
    foreach (sakurairo_bc_style_assets() as $handle => $relative_path) {
        $file_path = get_template_directory() . $relative_path;
        if (!file_exists($file_path)) {
            continue;
        }

        wp_register_style(
            $handle,
            get_template_directory_uri() . $relative_path,
            array(),
            (string) filemtime($file_path)
        );
    }

    $gallery_script = '/inc/blog-custom/gallery-page/gallery.js';
    $gallery_script_path = get_template_directory() . $gallery_script;
    $lightbox = (string) iro_opt('lightbox', 'off');
    if (file_exists($gallery_script_path) && !in_array($lightbox, array('baguetteBox', 'fancybox', 'lightgallery'), true)) {
        wp_enqueue_script(
            'blog-custom-gallery-page',
            get_template_directory_uri() . $gallery_script,
            array(),
            (string) filemtime($gallery_script_path),
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'sakurairo_bc_register_assets', 20);

function sakurairo_bc_print_styles(): void
{
    $handles = array();

    foreach (array_keys(sakurairo_bc_style_assets()) as $handle) {
        if (wp_style_is($handle, 'registered')) {
            wp_enqueue_style($handle);
            $handles[] = $handle;
        }
    }

    if ($handles) {
        wp_print_styles($handles);
    }
}
add_action('wp_head', 'sakurairo_bc_print_styles', 10);

function sakurairo_bc_render_home_sidebar(): void
{
    if (!sakurairo_bc_is_enabled()) {
        return;
    }

    require __DIR__ . '/home-sidebar.php';
}
add_action('sakurairo_bc_home_sidebar', 'sakurairo_bc_render_home_sidebar');

function sakurairo_bc_get_avatar_url(): string
{
    $source = iro_opt('sakurairo_bc_avatar_source', 'theme');

    if ($source === 'site_icon') {
        $site_icon = (string) get_site_icon_url(160);
        if ($site_icon !== '') {
            return $site_icon;
        }
    }

    if ($source === 'administrator') {
        $users = get_users(array(
            'role' => 'administrator',
            'number' => 1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ids',
        ));
        if (!empty($users)) {
            return (string) get_avatar_url((int) $users[0], array('size' => 160));
        }
    }

    $avatar = (string) iro_opt('personal_avatar', '');
    if ($avatar !== '') {
        return $avatar;
    }

    $site_icon = (string) get_site_icon_url(160);
    if ($site_icon !== '') {
        return $site_icon;
    }

    return (string) iro_opt('vision_resource_basepath', 'https://s.nmxc.ltd/sakurairo_vision/@3.0/') . 'series/avatar.webp';
}

function sakurairo_bc_get_profile_background(): string
{
    $background = (string) iro_opt('sakurairo_bc_profile_background', '');
    if ($background !== '') {
        return $background;
    }

    $reception_background = iro_opt('reception_background', array());
    if (is_array($reception_background) && !empty($reception_background['img1'])) {
        return (string) $reception_background['img1'];
    }

    if (iro_opt('random_graphs_options') === 'external_api') {
        return (string) iro_opt('random_graphs_link', '');
    }

    return '';
}

function sakurairo_bc_get_profile_count_links(): array
{
    return array(
        'posts' => home_url('/timeline/'),
        'categories' => home_url('/category/'),
        'tags' => home_url('/tag/'),
    );
}

function sakurairo_bc_get_social_links(): array
{
    $definitions = array(
        'bili' => array('Bilibili', 'fa-brands fa-bilibili'),
        'wangyiyun' => array('NetEase Music', 'fa-solid fa-music'),
        'sina' => array('Weibo', 'fa-brands fa-weibo'),
        'github' => array('GitHub', 'fa-brands fa-github'),
        'telegram' => array('Telegram', 'fa-brands fa-telegram'),
        'steam' => array('Steam', 'fa-brands fa-steam'),
        'youtube' => array('YouTube', 'fa-brands fa-youtube'),
        'instagram' => array('Instagram', 'fa-brands fa-instagram'),
        'douyin' => array('TikTok', 'fa-brands fa-tiktok'),
        'xiaohongshu' => array('小红书', 'fa-solid fa-book-open'),
        'discord' => array('Discord', 'fa-brands fa-discord'),
        'zhihu' => array('知乎', 'fa-brands fa-zhihu'),
        'linkedin' => array('LinkedIn', 'fa-brands fa-linkedin'),
        'twitter' => array('Twitter', 'fa-brands fa-x-twitter'),
        'facebook' => array('Facebook', 'fa-brands fa-facebook'),
    );
    $links = array();

    foreach ($definitions as $option => $definition) {
        $url = esc_url_raw((string) iro_opt($option, ''));
        if ($url !== '') {
            $links[] = array(
                'title' => $definition[0],
                'url' => $url,
                'icon' => $definition[1],
                'image' => '',
            );
        }
    }

    $custom_links = iro_opt('diysocialicons', array());
    if (is_array($custom_links)) {
        foreach ($custom_links as $item) {
            if (!is_array($item) || empty($item['link'])) {
                continue;
            }
            $url = esc_url_raw((string) $item['link']);
            if ($url === '') {
                continue;
            }
            $links[] = array(
                'title' => isset($item['title']) ? (string) $item['title'] : __('Social link', 'sakurairo'),
                'url' => $url,
                'icon' => 'fa-solid fa-link',
                'image' => isset($item['img']) ? (string) $item['img'] : '',
            );
        }
    }

    return $links;
}
