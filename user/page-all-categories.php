<?php
/*
  Template Name: 全部分类模板
  Template Post Type: page
*/

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/blog-custom/taxonomy-cloud/render.php';

blog_custom_taxonomy_cloud_prepare('category');

get_header();
blog_custom_taxonomy_cloud_finish_cover();
blog_custom_taxonomy_cloud_render('category');
get_footer();
