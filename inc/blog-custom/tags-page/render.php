<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/blog-custom/taxonomy-cloud/render.php';

function blog_custom_tags_page_prepare(): void
{
    blog_custom_taxonomy_cloud_prepare('post_tag');
}

function blog_custom_tags_page_finish_cover(): void
{
    blog_custom_taxonomy_cloud_finish_cover();
}

function blog_custom_tags_page_render(): void
{
    blog_custom_taxonomy_cloud_render('post_tag');
}
