<?php
/*
  Template Name: 文章时间轴模板
  Template Post Type: page
*/

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/blog-custom/timeline/query.php';
require_once get_template_directory() . '/inc/blog-custom/timeline/render.php';

blog_custom_timeline_prepare();

get_header();
blog_custom_timeline_finish_cover();
blog_custom_timeline_render();
get_footer();
