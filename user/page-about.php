<?php
/*
  Template Name: 关于我模板
  Template Post Type: page
*/

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/blog-custom/about/bootstrap.php';

get_header();
blog_custom_about_render();
get_footer();
