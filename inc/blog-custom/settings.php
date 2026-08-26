<?php

if (!defined('ABSPATH')) {
    exit;
}

function sakurairo_bc_sanitize_date($value): string
{
    $value = sanitize_text_field((string) $value);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());

    return $date && $date->format('Y-m-d') === $value ? $value : '';
}

if (class_exists('Sakurairo_CSF')) {
    Sakurairo_CSF::createSection('iro_options', array(
        'parent' => 'homepage',
        'title' => __('首页右侧栏', 'sakurairo_csf'),
        'icon' => 'fa fa-columns',
        'fields' => array(
            array(
                'id' => 'sakurairo_bc_enabled',
                'type' => 'switcher',
                'title' => __('启用首页右侧栏', 'sakurairo_csf'),
                'default' => false,
            ),
            array(
                'id' => 'sakurairo_bc_profile_background',
                'type' => 'upload',
                'title' => __('个人卡背景图', 'sakurairo_csf'),
                'library' => 'image',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_avatar_source',
                'type' => 'select',
                'title' => __('头像来源', 'sakurairo_csf'),
                'options' => array(
                    'theme' => __('主题个人头像', 'sakurairo_csf'),
                    'site_icon' => __('WordPress 站点图标', 'sakurairo_csf'),
                    'administrator' => __('管理员 WordPress 头像', 'sakurairo_csf'),
                ),
                'default' => 'theme',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_profile_intro',
                'type' => 'textarea',
                'title' => __('个人介绍', 'sakurairo_csf'),
                'desc' => __('留空时使用 WordPress 站点描述。', 'sakurairo_csf'),
                'sanitize' => 'sanitize_textarea_field',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_primary_button_text',
                'type' => 'text',
                'title' => __('主按钮文字', 'sakurairo_csf'),
                'default' => 'GitHub',
                'sanitize' => 'sanitize_text_field',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_primary_button_url',
                'type' => 'text',
                'title' => __('主按钮链接', 'sakurairo_csf'),
                'desc' => __('留空时使用主题已有的 GitHub 链接。', 'sakurairo_csf'),
                'sanitize' => 'esc_url_raw',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_announcement',
                'type' => 'wp_editor',
                'title' => __('公告内容', 'sakurairo_csf'),
                'sanitize' => 'wp_kses_post',
                'media_buttons' => false,
                'height' => '160px',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_start_date',
                'type' => 'date',
                'title' => __('建站日期', 'sakurairo_csf'),
                'settings' => array('dateFormat' => 'yy-mm-dd'),
                'sanitize' => 'sakurairo_bc_sanitize_date',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_sticky',
                'type' => 'switcher',
                'title' => __('粘性侧边栏', 'sakurairo_csf'),
                'default' => true,
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
            array(
                'id' => 'sakurairo_bc_tag_limit',
                'type' => 'number',
                'title' => __('标签最大显示数量', 'sakurairo_csf'),
                'default' => 24,
                'min' => 1,
                'max' => 60,
                'sanitize' => 'absint',
                'dependency' => array('sakurairo_bc_enabled', '==', 'true'),
            ),
        ),
    ));
}
