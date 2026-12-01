<?php

define('THEME_NAME', 'starter');
define('THEME_DIR', get_template_directory());
define('THEME_URL', get_stylesheet_directory_uri());
define('SITE_URL', get_site_url());

add_action('after_setup_theme', function(){
  load_theme_textdomain('starter', get_template_directory().'/languages');
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
  add_theme_support('responsive-embeds');
  add_theme_support('automatic-feed-links');
  add_theme_support('html5', ['search-form']);

  register_nav_menus(['main-menu' => esc_html__('Main Menu', 'starter')]);
});

add_action('wp_enqueue_scripts', function(){
  wp_enqueue_style('app', THEME_URL.'/assets/css/app.css');
  wp_enqueue_script('app', THEME_URL.'/assets/js/app.js', [], '1.0', 'in_footer');
});

add_filter('document_title_separator', function(){
  return '|';
});

add_filter('nav_menu_link_attributes', function($atts){
  $atts['itemprop'] = 'url';
  return $atts;
}, 10);

add_filter('the_content_more_link', function($more){
  if (!is_admin()) {
    return ' <a href="'.esc_url(get_permalink()).'" class="more-link"><span class="screen-reader-text"> '.esc_html(get_the_title()).'...</span></a>';
  }
  return $more;
});

add_filter('big_image_size_threshold', '__return_false');

add_filter('intermediate_image_sizes_advanced', function($sizes){
  unset($sizes['medium_large']);
  unset($sizes['1536x1536']);
  unset($sizes['2048x2048']);
  return $sizes;
});

add_action('widgets_init', function(){
  register_sidebar([
    'name' => esc_html__('Sidebar Widget Area', 'starter'),
    'id' => 'primary-widget-area',
    'before_widget' => '<li id="%1$s" class="widget-container %2$s">',
    'after_widget' => '</li>',
    'before_title' => '<h3 class="widget-title">',
    'after_title' => '</h3>',
  ]);
});

add_action('wp_head', function(){
  if (is_singular() && pings_open()) {
    printf('<link rel="pingback" href="%s" />'."\n", esc_url(get_bloginfo('pingback_url')));
  }
});

add_action('comment_form_before', function(){
  if (get_option('thread_comments')) {
    wp_enqueue_script('comment-reply');
  }
});

add_filter('get_comments_number', function($count){
  if ( is_admin()) {
    global $id;
    $get_comments = get_comments('status=approve&post_id='.$id);
    $comments_by_type = separate_comments($get_comments);
    return count($comments_by_type['comment']);
  } else {
    return $count;
  }
}, 0);

add_filter('excerpt_more', function($more){
  return ' ';
});

add_action('wp_mail_failed', function (\WP_Error $error) {
  error_log('Zippio: wp_mail_failed: ' . $error->get_error_message());
});
