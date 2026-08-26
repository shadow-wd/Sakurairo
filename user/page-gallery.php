<?php
/*
  Template Name: 相册模板
  Template Post Type: page
*/

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/blog-custom/gallery-page/parser.php';
require_once get_template_directory() . '/inc/blog-custom/gallery-page/render.php';

$blog_custom_gallery_page_id = get_queried_object_id();
$blog_custom_gallery_albums = blog_custom_gallery_page_parse((string) get_post_field('post_content', $blog_custom_gallery_page_id));
$blog_custom_gallery_requested = blog_custom_gallery_page_requested_slug();
$blog_custom_gallery_album = $blog_custom_gallery_requested !== ''
    ? blog_custom_gallery_page_find_album($blog_custom_gallery_albums, $blog_custom_gallery_requested)
    : null;

blog_custom_gallery_page_prepare($blog_custom_gallery_album);

get_header();
blog_custom_gallery_page_finish_cover();
blog_custom_gallery_page_render($blog_custom_gallery_albums, $blog_custom_gallery_album, $blog_custom_gallery_requested);
get_footer();
