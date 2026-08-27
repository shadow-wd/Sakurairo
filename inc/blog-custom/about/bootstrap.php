<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/template.php';

function blog_custom_about_register_style(): void
{
    if (wp_style_is('blog-custom-about', 'registered')) {
        return;
    }

    $relative_path = '/inc/blog-custom/about/style.css';
    $file_path = get_template_directory() . $relative_path;
    if (!file_exists($file_path)) {
        return;
    }

    wp_register_style(
        'blog-custom-about',
        get_template_directory_uri() . $relative_path,
        array(),
        (string) filemtime($file_path)
    );
}
add_action('wp_enqueue_scripts', 'blog_custom_about_register_style', 20);

function blog_custom_about_avatar_shortcode(): string
{
    $post_id = get_the_ID() ?: get_queried_object_id();
    $author_id = absint(get_post_field('post_author', $post_id));
    $author_name = $author_id ? (string) get_the_author_meta('display_name', $author_id) : '';
    $avatar_url = trim((string) iro_opt('personal_avatar', ''));

    if ($avatar_url !== '') {
        $attachment_id = attachment_url_to_postid($avatar_url);
        $sized_avatar = $attachment_id ? wp_get_attachment_image_url($attachment_id, 'thumbnail') : false;
        if ($sized_avatar) {
            $avatar_url = $sized_avatar;
        }

        return sprintf(
            '<span class="blog-custom-about-avatar-wrap"><img class="blog-custom-about-avatar" src="%s" alt="%s" width="96" height="96" loading="eager" decoding="async"></span>',
            esc_url($avatar_url),
            esc_attr($author_name)
        );
    }

    if (!$author_id) {
        return '';
    }

    $avatar = get_avatar($author_id, 96, '', $author_name, array(
        'class' => 'blog-custom-about-avatar',
        'loading' => 'eager',
        'decoding' => 'async',
    ));

    return $avatar ? '<span class="blog-custom-about-avatar-wrap">' . $avatar . '</span>' : '';
}
add_shortcode('blog_custom_about_avatar', 'blog_custom_about_avatar_shortcode');

function blog_custom_about_register_pattern(): void
{
    if (!function_exists('register_block_pattern')) {
        return;
    }

    register_block_pattern('blog-custom/about-page', array(
        'title' => __('关于我页面布局', 'sakurairo'),
        'description' => __('个人介绍、四张信息卡片和底部结语。', 'sakurairo'),
        'categories' => array('featured'),
        'content' => blog_custom_about_pattern_content(),
    ));
}
add_action('init', 'blog_custom_about_register_pattern');

function blog_custom_about_pattern_content(): string
{
    return <<<'HTML'
<!-- wp:group {"className":"blog-custom-about-profile","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group blog-custom-about-profile"><!-- wp:shortcode -->
[blog_custom_about_avatar]
<!-- /wp:shortcode -->

<!-- wp:group {"className":"blog-custom-about-content","layout":{"type":"constrained"}} -->
<div class="wp-block-group blog-custom-about-content"><!-- wp:heading {"level":2,"className":"blog-custom-about-name"} -->
<h2 class="wp-block-heading blog-custom-about-name">可乐棒棒糖</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"blog-custom-about-intro"} -->
<p class="blog-custom-about-intro">一名嵌入式 Linux 工程师，也是一位喜欢折腾技术、记录生活的普通人。</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"blog-custom-about-tags"} -->
<ul class="blog-custom-about-tags"><!-- wp:list-item {"className":"blog-custom-about-tag"} -->
<li class="blog-custom-about-tag">Linux</li>
<!-- /wp:list-item -->

<!-- wp:list-item {"className":"blog-custom-about-tag"} -->
<li class="blog-custom-about-tag">Yocto</li>
<!-- /wp:list-item -->

<!-- wp:list-item {"className":"blog-custom-about-tag"} -->
<li class="blog-custom-about-tag">嵌入式开发</li>
<!-- /wp:list-item -->

<!-- wp:list-item {"className":"blog-custom-about-tag"} -->
<li class="blog-custom-about-tag">博客记录者</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"blog-custom-about-grid","layout":{"type":"grid","columnCount":2}} -->
<div class="wp-block-group blog-custom-about-grid"><!-- wp:group {"className":"blog-custom-about-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group blog-custom-about-card"><!-- wp:html -->
<span class="blog-custom-about-card-icon" aria-hidden="true"><i class="fa-solid fa-laptop-code"></i></span>
<!-- /wp:html -->

<!-- wp:heading {"level":3,"className":"blog-custom-about-card-title"} -->
<h3 class="wp-block-heading blog-custom-about-card-title">我在做什么</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"blog-custom-about-card-description"} -->
<p class="blog-custom-about-card-description">Yocto · 嵌入式 Linux · BSP 集成 · 中间件开发</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"blog-custom-about-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group blog-custom-about-card"><!-- wp:html -->
<span class="blog-custom-about-card-icon" aria-hidden="true"><i class="fa-regular fa-pen-to-square"></i></span>
<!-- /wp:html -->

<!-- wp:heading {"level":3,"className":"blog-custom-about-card-title"} -->
<h3 class="wp-block-heading blog-custom-about-card-title">关于这个博客</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"blog-custom-about-card-description"} -->
<p class="blog-custom-about-card-description">技术笔记 · 问题排查 · 学习记录</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"blog-custom-about-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group blog-custom-about-card"><!-- wp:html -->
<span class="blog-custom-about-card-icon" aria-hidden="true"><i class="fa-solid fa-gamepad"></i></span>
<!-- /wp:html -->

<!-- wp:heading {"level":3,"className":"blog-custom-about-card-title"} -->
<h3 class="wp-block-heading blog-custom-about-card-title">工作之外</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"blog-custom-about-card-description"} -->
<p class="blog-custom-about-card-description">动漫 · 游戏 · 美食 · 旅行 · 摄影</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"blog-custom-about-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group blog-custom-about-card"><!-- wp:html -->
<span class="blog-custom-about-card-icon" aria-hidden="true"><i class="fa-solid fa-seedling"></i></span>
<!-- /wp:html -->

<!-- wp:heading {"level":3,"className":"blog-custom-about-card-title"} -->
<h3 class="wp-block-heading blog-custom-about-card-title">最近在做</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"blog-custom-about-card-description"} -->
<p class="blog-custom-about-card-description">完善博客，整理技术经验，继续学习新东西</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"align":"center","className":"blog-custom-about-closing"} -->
<p class="has-text-align-center blog-custom-about-closing">这是一个仍在慢慢生长的个人空间。</p>
<!-- /wp:paragraph -->
HTML;
}
