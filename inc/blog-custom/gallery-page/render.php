<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_gallery_page_prepare(?array $album): void
{
    $GLOBALS['blog_custom_gallery_page_header_title'] = $album ? sprintf('图库 - %s', $album['title']) : '';

    add_filter('body_class', 'blog_custom_gallery_page_body_class');
    add_filter('the_title', 'blog_custom_gallery_page_header_title', 10, 2);
    add_filter('post_thumbnail_id', 'blog_custom_gallery_page_cover_thumbnail_id', 10, 2);
    add_filter('image_downsize', 'blog_custom_gallery_page_cover_image', 10, 3);
    add_filter('comments_open', '__return_false');
    add_filter('pings_open', '__return_false');
}

function blog_custom_gallery_page_body_class(array $classes): array
{
    $classes[] = 'blog-custom-gallery-page';
    $classes[] = 'sakurairo-gallery-page';
    return $classes;
}

/**
 * Print gallery assets inside the gallery response. This preserves Sakurairo's
 * PJAX navigation while ensuring other pages never load these files.
 */
function blog_custom_gallery_page_print_assets(): void
{
    $assets = array(
        'style' => '/inc/blog-custom/gallery-page/style.css',
        'script' => '/inc/blog-custom/gallery-page/gallery.js',
    );

    $style_path = get_template_directory() . $assets['style'];
    if (is_readable($style_path)) {
        wp_register_style(
            'blog-custom-gallery-page',
            get_template_directory_uri() . $assets['style'],
            array(),
            (string) filemtime($style_path)
        );
        wp_enqueue_style('blog-custom-gallery-page');
        wp_print_styles(array('blog-custom-gallery-page'));
    }

    $script_path = get_template_directory() . $assets['script'];
    if (is_readable($script_path)) {
        wp_register_script(
            'blog-custom-gallery-page',
            get_template_directory_uri() . $assets['script'],
            array(),
            (string) filemtime($script_path),
            false
        );
        wp_enqueue_script('blog-custom-gallery-page');
        wp_print_scripts(array('blog-custom-gallery-page'));
    }
}

function blog_custom_gallery_page_header_title(string $title, int $post_id): string
{
    if ($post_id === get_queried_object_id() && !empty($GLOBALS['blog_custom_gallery_page_header_title'])) {
        return $GLOBALS['blog_custom_gallery_page_header_title'];
    }

    return $title;
}

function blog_custom_gallery_page_finish_cover(): void
{
    remove_filter('the_title', 'blog_custom_gallery_page_header_title', 10);
    remove_filter('post_thumbnail_id', 'blog_custom_gallery_page_cover_thumbnail_id', 10);
    remove_filter('image_downsize', 'blog_custom_gallery_page_cover_image', 10);
}

function blog_custom_gallery_page_cover_thumbnail_id($thumbnail_id, $post): int
{
    if ($thumbnail_id || !($post instanceof WP_Post) || $post->ID !== get_queried_object_id()) {
        return (int) $thumbnail_id;
    }

    return -20260827;
}

function blog_custom_gallery_page_cover_image($downsize, int $attachment_id, $size)
{
    if ($attachment_id !== -20260827 || $size !== 'full') {
        return $downsize;
    }

    static $fallback_url = null;
    if ($fallback_url === null) {
        $fallback_url = function_exists('get_random_bg_url') ? get_random_bg_url() : '';
        if (!$fallback_url) {
            $fallback_url = get_template_directory_uri() . '/inc/blog-custom/gallery-page/placeholder.svg';
        }
    }

    return array($fallback_url, 1920, 1080, false);
}

function blog_custom_gallery_page_lightbox_mode(): string
{
    $mode = (string) iro_opt('lightbox', 'off');
    return in_array($mode, array('baguetteBox', 'fancybox', 'lightgallery'), true) ? $mode : 'fallback';
}

function blog_custom_gallery_page_image_alt(int $attachment_id, string $album_title): string
{
    $alt = trim((string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true));
    if ($alt === '') {
        $alt = trim((string) get_the_title($attachment_id));
    }

    return $alt ?: $album_title;
}

function blog_custom_gallery_page_image(int $attachment_id, string $album_title, array $attributes = array()): string
{
    $attributes = array_merge(array(
        'alt' => blog_custom_gallery_page_image_alt($attachment_id, $album_title),
        'loading' => 'lazy',
        'decoding' => 'async',
    ), $attributes);

    return (string) wp_get_attachment_image($attachment_id, 'medium_large', false, $attributes);
}

function blog_custom_gallery_page_attachment_description(int $attachment_id): string
{
    $attachment = get_post($attachment_id);
    if ($attachment instanceof WP_Post) {
        $description = trim(wp_strip_all_tags((string) $attachment->post_content, true));
        if ($description !== '') {
            return $description;
        }
    }

    return trim((string) wp_get_attachment_caption($attachment_id));
}

function blog_custom_gallery_page_render_album_cover(array $album): void
{
    if ($album['cover_id'] > 0) {
        echo blog_custom_gallery_page_image($album['cover_id'], $album['title'], array(
            'class' => 'blog-custom-gallery-album-image',
            'title' => $album['title'],
        )); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        return;
    }

    $placeholder = get_template_directory_uri() . '/inc/blog-custom/gallery-page/placeholder.svg';
    printf(
        '<img class="blog-custom-gallery-album-image" src="%s" alt="%s" loading="lazy" decoding="async">',
        esc_url($placeholder),
        esc_attr($album['title'])
    );
}

function blog_custom_gallery_page_render(array $albums, ?array $album): void
{
    blog_custom_gallery_page_print_assets();
    ?>
    <div id="primary" class="sakurairo-gallery-page blog-custom-gallery-content content-area">
        <main id="main" class="blog-custom-gallery-main site-main" role="main">
            <section class="blog-custom-gallery-card" aria-label="<?php echo esc_attr($album ? $album['title'] : get_the_title(get_queried_object_id())); ?>">
                <?php if ($album) : ?>
                    <?php blog_custom_gallery_page_render_detail($album); ?>
                <?php else : ?>
                    <?php blog_custom_gallery_page_render_index($albums); ?>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php
}

function blog_custom_gallery_page_render_index(array $albums): void
{
    if (!$albums) {
        echo '<p class="blog-custom-gallery-empty">' . esc_html__('暂时还没有相册', 'sakurairo') . '</p>';
        return;
    }
    ?>
    <div class="blog-custom-gallery-albums" role="list">
        <?php foreach ($albums as $album) : ?>
            <?php $album_url = add_query_arg('album', $album['slug'], get_permalink(get_queried_object_id())); ?>
            <article class="blog-custom-gallery-album" role="listitem">
                <a class="blog-custom-gallery-album-link" href="<?php echo esc_url($album_url); ?>" aria-label="<?php echo esc_attr($album['title']); ?>">
                    <?php blog_custom_gallery_page_render_album_cover($album); ?>
                    <span class="blog-custom-gallery-album-overlay" aria-hidden="true"></span>
                    <span class="blog-custom-gallery-album-info">
                        <strong class="blog-custom-gallery-album-title"><?php echo esc_html($album['title']); ?></strong>
                        <?php if ($album['description'] !== '') : ?>
                            <span class="blog-custom-gallery-album-description"><?php echo esc_html($album['description']); ?></span>
                        <?php endif; ?>
                        <span class="blog-custom-gallery-album-count"><?php echo esc_html(sprintf('%s 张', number_format_i18n($album['count']))); ?></span>
                    </span>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
}

function blog_custom_gallery_page_render_detail(array $album): void
{
    $mode = blog_custom_gallery_page_lightbox_mode();
    ?>
    <div class="blog-custom-gallery-detail-header">
        <a class="blog-custom-gallery-back" href="<?php echo esc_url(get_permalink(get_queried_object_id())); ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <?php esc_html_e('全部相册', 'sakurairo'); ?>
        </a>
        <div>
            <h2 class="blog-custom-gallery-detail-title"><?php echo esc_html($album['title']); ?></h2>
            <?php if ($album['description'] !== '') : ?>
                <p class="blog-custom-gallery-detail-description"><?php echo esc_html($album['description']); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="entry-content blog-custom-gallery-detail-grid" data-blog-custom-gallery-lightbox="<?php echo esc_attr($mode); ?>" role="list">
        <?php if ($album['image_ids']) : ?>
            <?php foreach ($album['image_ids'] as $attachment_id) : ?>
                <?php blog_custom_gallery_page_render_detail_item($attachment_id, $album, $mode); ?>
            <?php endforeach; ?>
        <?php else : ?>
            <p class="blog-custom-gallery-empty"><?php esc_html_e('当前相册还没有照片', 'sakurairo'); ?></p>
        <?php endif; ?>
    </div>
    <?php if ($mode === 'fallback') : ?>
        <div class="sakurairo-gallery-page blog-custom-gallery-lightbox" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($album['title']); ?>" hidden>
            <button class="blog-custom-gallery-lightbox-close" type="button" aria-label="<?php esc_attr_e('关闭', 'sakurairo'); ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <button class="blog-custom-gallery-lightbox-prev" type="button" aria-label="<?php esc_attr_e('上一张', 'sakurairo'); ?>"><i class="fa-solid fa-angle-left" aria-hidden="true"></i></button>
            <figure class="blog-custom-gallery-lightbox-figure">
                <img src="" alt="">
                <figcaption></figcaption>
            </figure>
            <button class="blog-custom-gallery-lightbox-next" type="button" aria-label="<?php esc_attr_e('下一张', 'sakurairo'); ?>"><i class="fa-solid fa-angle-right" aria-hidden="true"></i></button>
        </div>
    <?php endif; ?>
    <?php
}

function blog_custom_gallery_page_render_detail_item(int $attachment_id, array $album, string $mode): void
{
    $full_url = wp_get_attachment_image_url($attachment_id, 'full');
    if (!$full_url) {
        return;
    }

    $alt = blog_custom_gallery_page_image_alt($attachment_id, $album['title']);
    $title = trim((string) get_the_title($attachment_id));
    $caption = blog_custom_gallery_page_attachment_description($attachment_id);
    $label = $caption ?: ($title ?: $alt);
    ?>
    <figure class="blog-custom-gallery-photo" role="listitem">
        <?php if ($mode === 'lightgallery') : ?>
            <?php echo blog_custom_gallery_page_image($attachment_id, $album['title'], array(
                'class' => 'blog-custom-gallery-photo-image',
                'data-src' => $full_url,
                'data-sub-html' => $caption,
                'title' => $title,
                'role' => 'button',
                'tabindex' => '0',
            )); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php else : ?>
            <a
                class="blog-custom-gallery-photo-link<?php echo $mode === 'fancybox' ? ' fancybox' : ''; ?>"
                href="<?php echo esc_url($full_url); ?>"
                data-caption="<?php echo esc_attr($caption); ?>"
                <?php if ($mode === 'fancybox') : ?>data-fancybox="blog-custom-gallery-<?php echo esc_attr($album['slug']); ?>"<?php endif; ?>
                <?php if ($mode === 'fallback') : ?>data-blog-custom-gallery-fallback aria-haspopup="dialog"<?php endif; ?>
                aria-label="<?php echo esc_attr($label); ?>"
            >
                <?php echo blog_custom_gallery_page_image($attachment_id, $album['title'], array(
                    'class' => 'blog-custom-gallery-photo-image',
                    'alt' => $alt,
                    'title' => $title,
                )); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        <?php endif; ?>
    </figure>
    <?php
}
