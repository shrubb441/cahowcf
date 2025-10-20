<?php
if (!defined('ABSPATH')) { exit; }

add_action('after_setup_theme', function() {
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
  add_theme_support('custom-logo', [ 'height' => 64, 'width' => 200, 'flex-width' => true ]);
  register_nav_menus([
    'primary' => __('Primary Menu', 'cahow-theme'),
  ]);
});

add_action('wp_enqueue_scripts', function() {
  wp_enqueue_style('cahow-theme', get_stylesheet_uri(), [], '0.1.0');
  // The CAHOW plugin also enqueues its UI CSS; if not active, fall back to minimal tweaks here.
});

