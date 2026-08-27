<?php

if (!defined('ABSPATH')) {
    exit;
}

function blog_custom_shuoshuo_collect_block_image_ids(array $blocks, array &$image_ids): void
{
    foreach ($blocks as $block) {
        if (!is_array($block)) {
            continue;
        }

        $name = $block['blockName'] ?? '';
        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : array();

        if ($name === 'core/image' && !empty($attrs['id'])) {
            $image_ids[] = absint($attrs['id']);
        } elseif ($name === 'core/gallery' && !empty($attrs['ids']) && is_array($attrs['ids'])) {
            $image_ids = array_merge($image_ids, array_map('absint', $attrs['ids']));
        } elseif ($name === 'core/cover' && !empty($attrs['id'])) {
            $image_ids[] = absint($attrs['id']);
        } elseif ($name === 'core/media-text' && ($attrs['mediaType'] ?? '') === 'image' && !empty($attrs['mediaId'])) {
            $image_ids[] = absint($attrs['mediaId']);
        }

        if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
            blog_custom_shuoshuo_collect_block_image_ids($block['innerBlocks'], $image_ids);
        }
    }
}

function blog_custom_shuoshuo_collect_html_image_ids(string $content, array &$image_ids): void
{
    if (!class_exists('WP_HTML_Tag_Processor')) {
        if (preg_match_all('/wp-image-([0-9]+)/', $content, $matches)) {
            $image_ids = array_merge($image_ids, array_map('absint', $matches[1]));
        }
        return;
    }

    $processor = new WP_HTML_Tag_Processor($content);
    while ($processor->next_tag('IMG')) {
        $class = (string) $processor->get_attribute('class');
        if ($class !== '' && preg_match('/(?:^|\s)wp-image-([0-9]+)(?:\s|$)/', $class, $match)) {
            $image_ids[] = absint($match[1]);
            continue;
        }

        $attachment_id = absint($processor->get_attribute('data-id'));
        if ($attachment_id) {
            $image_ids[] = $attachment_id;
        }
    }
}

function blog_custom_shuoshuo_collect_post_image_ids(int $post_id): array
{
    $image_ids = array();
    $thumbnail_id = get_post_thumbnail_id($post_id);
    if ($thumbnail_id) {
        $image_ids[] = (int) $thumbnail_id;
    }

    $post = get_post($post_id);
    if ($post instanceof WP_Post) {
        $blocks = parse_blocks($post->post_content);
        blog_custom_shuoshuo_collect_block_image_ids($blocks, $image_ids);
        blog_custom_shuoshuo_collect_html_image_ids($post->post_content, $image_ids);

        foreach (get_post_galleries($post, false) as $gallery) {
            if (!empty($gallery['ids'])) {
                $image_ids = array_merge($image_ids, array_map('absint', explode(',', $gallery['ids'])));
            }
        }
    }

    $image_ids = apply_filters('blog_custom_shuoshuo_image_ids', $image_ids, $post_id);
    if (!is_array($image_ids)) {
        return array();
    }

    return array_values(array_unique(array_filter(array_map('absint', $image_ids))));
}

function blog_custom_shuoshuo_image_cache(?array $new_cache = null): array
{
    static $cache = array();
    if ($new_cache !== null) {
        $cache = $new_cache;
    }

    return $cache;
}

function blog_custom_shuoshuo_get_valid_image_ids(array $image_ids): array
{
    if (!$image_ids) {
        return array();
    }

    $attachments = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_mime_type' => 'image',
        'post__in' => $image_ids,
        'posts_per_page' => -1,
        'orderby' => 'post__in',
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ));
    $valid_lookup = array();
    foreach ($attachments as $attachment) {
        if ($attachment instanceof WP_Post) {
            $valid_lookup[$attachment->ID] = true;
        }
    }

    return array_values(array_filter($image_ids, static function ($attachment_id) use ($valid_lookup) {
        return isset($valid_lookup[$attachment_id]);
    }));
}

function blog_custom_shuoshuo_prime_archive_images(array $posts): void
{
    $cache = array();
    $all_image_ids = array();

    foreach ($posts as $post) {
        if (!($post instanceof WP_Post) || $post->post_type !== 'shuoshuo') {
            continue;
        }

        $cache[$post->ID] = blog_custom_shuoshuo_collect_post_image_ids($post->ID);
        $all_image_ids = array_merge($all_image_ids, $cache[$post->ID]);
    }

    $valid_ids = blog_custom_shuoshuo_get_valid_image_ids(array_values(array_unique($all_image_ids)));
    $valid_lookup = array_flip($valid_ids);
    foreach ($cache as $post_id => $image_ids) {
        $cache[$post_id] = array_values(array_filter($image_ids, static function ($attachment_id) use ($valid_lookup) {
            return isset($valid_lookup[$attachment_id]);
        }));
    }

    blog_custom_shuoshuo_image_cache($cache);
}

function blog_custom_shuoshuo_get_image_ids(int $post_id): array
{
    $cache = blog_custom_shuoshuo_image_cache();
    if (array_key_exists($post_id, $cache)) {
        return $cache[$post_id];
    }

    return blog_custom_shuoshuo_get_valid_image_ids(blog_custom_shuoshuo_collect_post_image_ids($post_id));
}

function blog_custom_shuoshuo_render_block_without_images(array $block): string
{
    $name = $block['blockName'] ?? '';
    if (in_array($name, array('core/image', 'core/gallery'), true)) {
        return '';
    }

    if (in_array($name, array('core/cover', 'core/media-text'), true)) {
        return blog_custom_shuoshuo_render_blocks_without_images($block['innerBlocks'] ?? array());
    }

    if (empty($block['innerBlocks']) || empty($block['innerContent'])) {
        return render_block($block);
    }

    $inner_html = '';
    $inner_index = 0;
    foreach ($block['innerContent'] as $chunk) {
        if ($chunk === null) {
            if (isset($block['innerBlocks'][$inner_index])) {
                $inner_html .= blog_custom_shuoshuo_render_block_without_images($block['innerBlocks'][$inner_index]);
            }
            $inner_index++;
        } else {
            $inner_html .= $chunk;
        }
    }

    $block['innerBlocks'] = array();
    $block['innerHTML'] = $inner_html;
    $block['innerContent'] = array($inner_html);

    return render_block($block);
}

function blog_custom_shuoshuo_render_blocks_without_images(array $blocks): string
{
    $html = '';
    foreach ($blocks as $block) {
        if (is_array($block)) {
            $html .= blog_custom_shuoshuo_render_block_without_images($block);
        }
    }

    return $html;
}

function blog_custom_shuoshuo_get_content(int $post_id): string
{
    $content = (string) get_post_field('post_content', $post_id);
    if (shortcode_exists('gallery')) {
        $content = preg_replace_callback('/' . get_shortcode_regex(array('gallery')) . '/s', 'strip_shortcode_tag', $content);
    }
    $html = blog_custom_shuoshuo_render_blocks_without_images(parse_blocks($content));
    $html = do_shortcode($html);
    $allowed_html = wp_kses_allowed_html('post');
    unset($allowed_html['img'], $allowed_html['picture'], $allowed_html['source']);

    return trim(wp_kses($html, $allowed_html));
}

function blog_custom_shuoshuo_avatar_url(int $author_id): string
{
    if (function_exists('get_avatar_profile_url')) {
        return (string) get_avatar_profile_url();
    }

    return (string) get_avatar_url($author_id, array('size' => 96));
}

function blog_custom_shuoshuo_emotion(): array
{
    $emotion = trim((string) get_post_meta(get_the_ID(), 'emotion', true));
    if (!preg_match('/^\\\\?([0-9a-f]{3,6})$/i', $emotion, $match)) {
        return array();
    }

    $raw_color = trim((string) get_post_meta(get_the_ID(), 'emotion_color', true));
    $color = '';
    if (preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $raw_color)) {
        $color = $raw_color;
    } elseif (preg_match('/^rgba?\(\s*(?:[0-9]{1,3}\s*,\s*){2}[0-9]{1,3}(?:\s*,\s*(?:0|1|0?\.[0-9]+))?\s*\)$/i', $raw_color)) {
        $color = $raw_color;
    }

    return array(
        'entity' => '&#x' . strtolower($match[1]) . ';',
        'color' => $color,
    );
}

function blog_custom_shuoshuo_lightbox_mode(): string
{
    $mode = (string) iro_opt('lightbox', 'off');
    return in_array($mode, array('baguetteBox', 'fancybox'), true) ? $mode : 'fallback';
}

function blog_custom_shuoshuo_render_image(int $attachment_id, string $mode, int $hidden_count, string $group): void
{
    $full_url = wp_get_attachment_image_url($attachment_id, 'full');
    if (!$full_url) {
        return;
    }

    $alt = trim((string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true));
    $alt = $alt !== '' ? $alt : (string) get_the_title($attachment_id);
    $caption = trim((string) wp_get_attachment_caption($attachment_id));
    $image = wp_get_attachment_image($attachment_id, 'medium_large', false, array(
        'class' => 'blog-custom-shuoshuo-image',
        'alt' => $mode === 'baguetteBox' ? $caption : $alt,
        'loading' => 'lazy',
        'decoding' => 'async',
    ));
    ?>
    <figure class="blog-custom-shuoshuo-photo">
        <a
            class="blog-custom-shuoshuo-photo-link<?php echo $mode === 'fancybox' ? ' fancybox' : ''; ?>"
            href="<?php echo esc_url($full_url); ?>"
            data-no-pjax
            data-caption="<?php echo esc_attr($caption); ?>"
            <?php if ($mode === 'fancybox') : ?>data-fancybox="<?php echo esc_attr($group); ?>"<?php endif; ?>
            <?php if ($mode === 'fallback') : ?>data-blog-custom-gallery-fallback aria-haspopup="dialog"<?php endif; ?>
            aria-label="<?php echo esc_attr($alt); ?>"
        >
            <?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </a>
        <?php if ($hidden_count > 0) : ?>
            <span class="blog-custom-shuoshuo-photo-more" data-count="<?php echo esc_attr(number_format_i18n($hidden_count)); ?>" aria-hidden="true"></span>
        <?php endif; ?>
    </figure>
    <?php
}

function blog_custom_shuoshuo_render_item(): void
{
    $post_id = get_the_ID();
    $author_id = (int) get_post_field('post_author', $post_id);
    $author_name = get_the_author_meta('display_name', $author_id);
    $author_url = get_author_posts_url($author_id);
    $image_ids = blog_custom_shuoshuo_get_image_ids($post_id);
    $visible_image_ids = array_slice($image_ids, 0, 9);
    $hidden_count = max(0, count($image_ids) - count($visible_image_ids));
    $image_count = count($visible_image_ids);
    $emotion = blog_custom_shuoshuo_emotion();
    $mode = blog_custom_shuoshuo_lightbox_mode();
    $group = 'blog-custom-shuoshuo-' . $post_id;
    ?>
    <article id="post-<?php echo esc_attr((string) $post_id); ?>" <?php post_class('blog-custom-shuoshuo-item'); ?>>
        <a class="blog-custom-shuoshuo-avatar" href="<?php echo esc_url($author_url); ?>" aria-label="<?php echo esc_attr($author_name); ?>">
            <img src="<?php echo esc_url(blog_custom_shuoshuo_avatar_url($author_id)); ?>" alt="<?php echo esc_attr($author_name); ?>" width="52" height="52" loading="lazy" decoding="async">
        </a>
        <div class="blog-custom-shuoshuo-body">
            <header class="blog-custom-shuoshuo-item-header">
                <a class="blog-custom-shuoshuo-author" href="<?php echo esc_url($author_url); ?>"><?php echo esc_html($author_name); ?></a>
                <?php if (get_the_title() !== '') : ?>
                    <h2 class="blog-custom-shuoshuo-item-title"><?php echo esc_html(get_the_title()); ?></h2>
                <?php endif; ?>
            </header>

            <?php if (post_password_required($post_id)) : ?>
                <div class="blog-custom-shuoshuo-content"><?php echo get_the_password_form($post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            <?php else : ?>
                <?php $content = blog_custom_shuoshuo_get_content($post_id); ?>
                <?php if ($content !== '') : ?>
                    <div class="blog-custom-shuoshuo-content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                <?php endif; ?>

                <?php if ($visible_image_ids) : ?>
                    <div class="blog-custom-shuoshuo-images blog-custom-shuoshuo-images--count-<?php echo esc_attr((string) $image_count); ?><?php echo $mode === 'baguetteBox' ? ' entry-content' : ''; ?>" data-blog-custom-shuoshuo-lightbox="<?php echo esc_attr($mode); ?>"<?php if ($mode === 'fallback') : ?> data-blog-custom-gallery-lightbox="fallback"<?php endif; ?>>
                        <?php foreach ($visible_image_ids as $index => $attachment_id) : ?>
                            <?php blog_custom_shuoshuo_render_image($attachment_id, $mode, $index === 8 ? $hidden_count : 0, $group); ?>
                        <?php endforeach; ?>
                        <?php if ($hidden_count > 0) : ?>
                            <span class="screen-reader-text"><?php echo esc_html(sprintf('另有 %s 张图片未显示', number_format_i18n($hidden_count))); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($mode === 'fallback') : ?>
                        <div class="blog-custom-gallery-lightbox" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(sprintf('%s的说说图片', $author_name)); ?>" hidden>
                            <button class="blog-custom-gallery-lightbox-close" type="button" aria-label="<?php esc_attr_e('关闭', 'sakurairo'); ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            <button class="blog-custom-gallery-lightbox-prev" type="button" aria-label="<?php esc_attr_e('上一张', 'sakurairo'); ?>"><i class="fa-solid fa-angle-left" aria-hidden="true"></i></button>
                            <figure class="blog-custom-gallery-lightbox-figure">
                                <img src="" alt="">
                                <figcaption></figcaption>
                            </figure>
                            <button class="blog-custom-gallery-lightbox-next" type="button" aria-label="<?php esc_attr_e('下一张', 'sakurairo'); ?>"><i class="fa-solid fa-angle-right" aria-hidden="true"></i></button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>

            <footer class="blog-custom-shuoshuo-meta">
                <time datetime="<?php echo esc_attr(get_post_time(DATE_W3C, false, $post_id)); ?>">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <?php echo esc_html(get_post_time('Y-m-d H:i', false, $post_id, true)); ?>
                </time>
                <?php if ($emotion) : ?>
                    <span class="blog-custom-shuoshuo-emotion" title="<?php esc_attr_e('心情', 'sakurairo'); ?>"<?php if ($emotion['color'] !== '') : ?> style="color: <?php echo esc_attr($emotion['color']); ?>"<?php endif; ?>>
                        <?php echo $emotion['entity']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                <?php endif; ?>
            </footer>
            <?php do_action('blog_custom_shuoshuo_interactions', $post_id); ?>
        </div>
    </article>
    <?php
}

function blog_custom_shuoshuo_render_pagination(): void
{
    global $wp_query;

    if (!($wp_query instanceof WP_Query) || $wp_query->max_num_pages <= 1) {
        return;
    }

    $links = paginate_links(array(
        'base' => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
        'current' => max(1, get_query_var('paged')),
        'total' => (int) $wp_query->max_num_pages,
        'mid_size' => 2,
        'end_size' => 1,
        'prev_text' => '<i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__('上一页', 'sakurairo') . '</span>',
        'next_text' => '<span class="screen-reader-text">' . esc_html__('下一页', 'sakurairo') . '</span><i class="fa-solid fa-angle-right" aria-hidden="true"></i>',
        'type' => 'list',
    ));

    if ($links) {
        echo '<nav class="blog-custom-shuoshuo-pagination" aria-label="' . esc_attr__('说说分页', 'sakurairo') . '">' . wp_kses_post($links) . '</nav>';
    }
}
