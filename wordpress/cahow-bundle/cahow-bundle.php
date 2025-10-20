<?php
/*
Plugin Name: CAHOW Bundle Installer
Description: One-zip installer that deploys the CAHOW Theme + Plugin, creates pages/menus, and sets up the homepage.
Version: 0.1.0
Author: CAHOW
*/

if (!defined('ABSPATH')) { exit; }

register_activation_hook(__FILE__, function() {
  require_once ABSPATH . 'wp-admin/includes/file.php';
  require_once ABSPATH . 'wp-admin/includes/plugin.php';
  require_once ABSPATH . 'wp-admin/includes/theme.php';
  require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

  $plugin_dir = plugin_dir_path(__FILE__);
  $payload_dir = $plugin_dir . 'payload/';
  $wp_plugins_dir = WP_PLUGIN_DIR;
  $wp_themes_dir = get_theme_root();

  $bundle = [
    'plugin_zip' => $payload_dir . 'cahow-wp-plugin.zip',
    'theme_zip' => $payload_dir . 'cahow-theme.zip',
    'pages_xml' => $payload_dir . 'pages.xml',
  ];

  // Helper unzip with fallback
  $unzip = function($zipFile, $destDir) {
    if (!file_exists($zipFile)) return new WP_Error('missing_zip', 'Missing payload: ' . basename($zipFile));
    WP_Filesystem();
    $result = unzip_file($zipFile, $destDir);
    if (is_wp_error($result)) {
      // Fallback to ZipArchive
      if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($zipFile) === true) {
          $zip->extractTo($destDir);
          $zip->close();
          return true;
        }
      }
      return $result;
    }
    return true;
  };

  // 1) Install CAHOW plugin (features)
  $plugin_main = $wp_plugins_dir . '/cahow-wp/cahow-wp.php';
  if (!file_exists($plugin_main)) {
    $res = $unzip($bundle['plugin_zip'], $wp_plugins_dir);
    if (is_wp_error($res)) {
      set_transient('cahow_bundle_notice', 'Failed to install plugin: ' . $res->get_error_message(), 60);
      return;
    }
  }
  if (file_exists($plugin_main) && !is_plugin_active('cahow-wp/cahow-wp.php')) {
    activate_plugin('cahow-wp/cahow-wp.php');
  }

  // 2) Install CAHOW theme (styling)
  $theme_dir = trailingslashit($wp_themes_dir) . 'cahow-theme';
  if (!is_dir($theme_dir)) {
    $res = $unzip($bundle['theme_zip'], $wp_themes_dir);
    if (is_wp_error($res)) {
      set_transient('cahow_bundle_notice', 'Failed to install theme: ' . $res->get_error_message(), 60);
      return;
    }
  }
  if (function_exists('switch_theme')) {
    switch_theme('cahow-theme');
  }

  // 3) Create pages, set homepage, permalinks, and primary menu
  if (function_exists('cahow_create_default_pages')) {
    cahow_create_default_pages();
  } else {
    // Minimal fallback: create Home and set as front page
    $home_id = wp_insert_post([
      'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '[cahow_home]'
    ], true);
    if (!is_wp_error($home_id)) {
      update_option('show_on_front', 'page');
      update_option('page_on_front', $home_id);
      update_option('permalink_structure', '/%postname%/');
    }
  }

  // 4) Seed categories and demo content (idempotent)
  if (function_exists('cahow_seed_demo_content')) {
    cahow_seed_demo_content();
  }

  set_transient('cahow_bundle_notice', 'CAHOW bundle installed. Theme + Plugin activated, pages and menus created.', 60);
});

add_action('admin_notices', function() {
  $msg = get_transient('cahow_bundle_notice');
  if ($msg) {
    delete_transient('cahow_bundle_notice');
    echo '<div class="notice notice-success"><p>' . esc_html($msg) . '</p></div>';
  }
});

