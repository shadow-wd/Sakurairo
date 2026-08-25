<?php

if (!defined('ABSPATH')) {
    exit;
}

$counts = sakurairo_bc_get_content_counts();
$stats = sakurairo_bc_get_home_stats();
$tags = sakurairo_bc_get_tags();
$blog_days = sakurairo_bc_get_blog_days();
$site_name = get_bloginfo('name');
$intro = trim((string) iro_opt('sakurairo_bc_profile_intro', ''));
$intro = $intro !== '' ? $intro : get_bloginfo('description');
$announcement = (string) iro_opt('sakurairo_bc_announcement', '');
$button_text = (string) iro_opt('sakurairo_bc_primary_button_text', 'GitHub');
$button_url = (string) iro_opt('sakurairo_bc_primary_button_url', '');
$button_url = $button_url !== '' ? $button_url : (string) iro_opt('github', '');
$background = sakurairo_bc_get_profile_background();
$background_style = $background !== '' ? sprintf('background-image: url("%s");', esc_url_raw($background)) : '';
$social_links = sakurairo_bc_get_social_links();
$count_links = sakurairo_bc_get_profile_count_links();
$is_sticky = (bool) iro_opt('sakurairo_bc_sticky', true);
$tag_cloud = array();
foreach ($tags as $tag) {
    $tag_url = get_term_link($tag);
    if (is_wp_error($tag_url)) {
        continue;
    }
    $tag_scale = sakurairo_bc_get_tag_scale($tag, $tags);
    $tag_cloud[] = array(
        'name' => $tag->name,
        'url' => $tag_url,
        'font_size' => $tag_scale['font_size'],
        'font_weight' => $tag_scale['font_weight'],
        'color_index' => sakurairo_bc_get_tag_color_index($tag),
    );
}
?>
<aside class="sakurairo-bc-sidebar<?php echo $is_sticky ? ' sakurairo-bc-sidebar--sticky' : ''; ?>" role="complementary" aria-label="<?php esc_attr_e('首页右侧栏', 'sakurairo'); ?>">
    <div class="sakurairo-bc-sidebar__inner">
        <section class="sakurairo-bc-card sakurairo-bc-profile">
            <div class="sakurairo-bc-profile__cover"<?php if ($background_style !== '') : ?> style="<?php echo esc_attr($background_style); ?>"<?php endif; ?>></div>
            <div class="sakurairo-bc-profile__body">
                <img class="sakurairo-bc-profile__avatar" src="<?php echo esc_url(sakurairo_bc_get_avatar_url()); ?>" alt="<?php echo esc_attr($site_name); ?>" width="80" height="80">
                <h2><?php echo esc_html($site_name); ?></h2>
                <?php if ($intro !== '') : ?>
                    <p class="sakurairo-bc-profile__intro"><?php echo nl2br(esc_html($intro)); ?></p>
                <?php endif; ?>
                <div class="sakurairo-bc-profile__counts">
                    <a href="<?php echo esc_url($count_links['posts']); ?>" aria-label="<?php esc_attr_e('浏览文章', 'sakurairo'); ?>"><strong><?php echo esc_html(number_format_i18n($counts['posts'])); ?></strong><?php esc_html_e('文章', 'sakurairo'); ?></a>
                    <a href="<?php echo esc_url($count_links['categories']); ?>" aria-label="<?php esc_attr_e('浏览分类', 'sakurairo'); ?>"><strong><?php echo esc_html(number_format_i18n($counts['categories'])); ?></strong><?php esc_html_e('分类', 'sakurairo'); ?></a>
                    <a href="<?php echo esc_url($count_links['tags']); ?>" aria-label="<?php esc_attr_e('浏览标签', 'sakurairo'); ?>"><strong><?php echo esc_html(number_format_i18n($counts['tags'])); ?></strong><?php esc_html_e('标签', 'sakurairo'); ?></a>
                </div>
                <?php if ($button_url !== '') : ?>
                    <a class="sakurairo-bc-profile__button" href="<?php echo esc_url($button_url); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo esc_html($button_text !== '' ? $button_text : __('访问主页', 'sakurairo')); ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($social_links)) : ?>
                    <div class="sakurairo-bc-profile__socials">
                        <?php foreach ($social_links as $social_link) : ?>
                            <a href="<?php echo esc_url($social_link['url']); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($social_link['title']); ?>" aria-label="<?php echo esc_attr($social_link['title']); ?>">
                                <?php if ($social_link['image'] !== '') : ?>
                                    <img src="<?php echo esc_url($social_link['image']); ?>" alt="" width="20" height="20">
                                <?php else : ?>
                                    <i class="<?php echo esc_attr($social_link['icon']); ?>" aria-hidden="true"></i>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="sakurairo-bc-card sakurairo-bc-section">
            <h2><i class="fa-regular fa-bell" aria-hidden="true"></i><?php esc_html_e('公告', 'sakurairo'); ?></h2>
            <div class="sakurairo-bc-announcement">
                <?php echo $announcement !== '' ? wp_kses_post(wpautop($announcement)) : esc_html__('暂无公告', 'sakurairo'); ?>
            </div>
        </section>

        <?php if (!empty($tag_cloud)) : ?>
            <section class="sakurairo-bc-card sakurairo-bc-section sakurairo-bc-tag-card">
                <h2><i class="fa-regular fa-bookmark" aria-hidden="true"></i><?php esc_html_e('标签', 'sakurairo'); ?></h2>
                <div class="sakurairo-bc-tags">
                    <?php foreach ($tag_cloud as $tag_item) : ?>
                        <a class="sakurairo-bc-tag-color-<?php echo esc_attr((string) $tag_item['color_index']); ?>" href="<?php echo esc_url($tag_item['url']); ?>" style="font-size: <?php echo esc_attr($tag_item['font_size']); ?>; font-weight: <?php echo esc_attr($tag_item['font_weight']); ?>;">
                            <?php echo esc_html($tag_item['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="sakurairo-bc-card sakurairo-bc-section">
            <h2><i class="fa-solid fa-chart-line" aria-hidden="true"></i><?php esc_html_e('网站资讯', 'sakurairo'); ?></h2>
            <dl class="sakurairo-bc-stats">
                <div><dt><?php esc_html_e('运行时间', 'sakurairo'); ?></dt><dd><?php echo $blog_days === null ? esc_html__('未设置', 'sakurairo') : esc_html(number_format_i18n($blog_days) . ' ' . __('天', 'sakurairo')); ?></dd></div>
                <div><dt><?php esc_html_e('累计字数', 'sakurairo'); ?></dt><dd><?php echo esc_html(sakurairo_bc_format_number((int) $stats['words'])); ?></dd></div>
                <div><dt><?php esc_html_e('总浏览量', 'sakurairo'); ?></dt><dd><?php echo esc_html(sakurairo_bc_format_number((int) $stats['views'])); ?></dd></div>
                <div><dt><?php esc_html_e('最后更新', 'sakurairo'); ?></dt><dd><?php echo esc_html(sakurairo_bc_format_relative_time((int) $stats['latest_modified'])); ?></dd></div>
            </dl>
        </section>
    </div>
</aside>
