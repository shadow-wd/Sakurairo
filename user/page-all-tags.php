<?php
/*
  Template Name: 全部标签模板
  Template Post Type: page
*/

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/blog-custom/tags-page/render.php';

blog_custom_tags_page_prepare();

get_header();
blog_custom_tags_page_finish_cover();
blog_custom_tags_page_render();
get_footer();
