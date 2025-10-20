<?php
/*
Plugin Name: CAHOW Marketplace
Description: Lightweight jobs + freelancers marketplace (jobs, bids, profiles) optimized for shared hosting. Ideal for Bluehost/WordPress installs.
Version: 0.1.0
Author: CAHOW
License: MIT
*/

if (!defined('ABSPATH')) { exit; }

define('CAHOW_WP_VERSION', '0.1.0');
define('CAHOW_WP_DIR', plugin_dir_path(__FILE__));
define('CAHOW_WP_URL', plugin_dir_url(__FILE__));

require_once CAHOW_WP_DIR . 'includes/cpt.php';
require_once CAHOW_WP_DIR . 'includes/meta.php';
require_once CAHOW_WP_DIR . 'includes/shortcodes.php';
require_once CAHOW_WP_DIR . 'includes/roles.php';
require_once CAHOW_WP_DIR . 'includes/pages.php';
require_once CAHOW_WP_DIR . 'includes/reviews.php';
require_once CAHOW_WP_DIR . 'includes/admin.php';
require_once CAHOW_WP_DIR . 'includes/taxonomy.php';
require_once CAHOW_WP_DIR . 'includes/favorites.php';
require_once CAHOW_WP_DIR . 'includes/messages.php';
require_once CAHOW_WP_DIR . 'includes/notify.php';
require_once CAHOW_WP_DIR . 'includes/reports.php';
require_once CAHOW_WP_DIR . 'includes/elementor.php';
require_once CAHOW_WP_DIR . 'includes/demo.php';
require_once CAHOW_WP_DIR . 'includes/ocdi.php';

add_action('init', 'cahow_register_cpt_and_tax');
add_action('init', 'cahow_register_post_meta');
add_action('init', 'cahow_register_shortcodes');

// Frontend assets
add_action('wp_enqueue_scripts', function() {
  wp_register_style('cahow-wp-style', CAHOW_WP_URL . 'assets/style.css', [], CAHOW_WP_VERSION);
  // Load on all pages; tiny stylesheet. Could be narrowed if desired
  wp_enqueue_style('cahow-wp-style');
  wp_register_script('cahow-wp', CAHOW_WP_URL . 'assets/cahow-wp.js', [], CAHOW_WP_VERSION, true);
  wp_enqueue_script('cahow-wp');
  wp_localize_script('cahow-wp', 'CAHOW_FAV', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
  ]);
});

// Render custom single template content for jobs
add_filter('the_content', function($content) {
  if (!in_the_loop() || !is_main_query()) { return $content; }
  if (is_singular('cahow_job')) {
    return cahow_render_job_detail(get_the_ID());
  }
  if (is_singular('cahow_service')) {
    return cahow_render_service_detail(get_the_ID());
  }
  return $content;
});

register_activation_hook(__FILE__, function() {
  cahow_register_cpt_and_tax();
  cahow_register_post_meta();
  cahow_add_roles_and_caps();
  cahow_create_default_pages();
  flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function() {
  flush_rewrite_rules();
});
