<?php
if (!defined('ABSPATH')) { exit; }

function cahow_create_page_if_missing($title, $slug, $content) {
  $existing = get_page_by_path($slug);
  if ($existing) { return $existing->ID; }
  $page_id = wp_insert_post([
    'post_title' => $title,
    'post_name' => $slug,
    'post_content' => $content,
    'post_status' => 'publish',
    'post_type' => 'page',
  ]);
  return $page_id;
}

function cahow_create_default_pages() {
  $home_id = cahow_create_page_if_missing('Home', 'home', '[cahow_home]');
  $pages = [
    cahow_create_page_if_missing('Jobs', 'jobs', '[cahow_jobs]'),
    cahow_create_page_if_missing('Post a Job', 'post-a-job', '[cahow_post_job]'),
    cahow_create_page_if_missing('Freelancers', 'freelancers', '[cahow_freelancers]'),
    cahow_create_page_if_missing('My Profile', 'profile', '[cahow_profile]'),
    cahow_create_page_if_missing('My Jobs', 'my-jobs', '[cahow_my_jobs]'),
    cahow_create_page_if_missing('My Bids', 'my-bids', '[cahow_my_bids]'),
    cahow_create_page_if_missing('Services', 'services', '[cahow_services]'),
    cahow_create_page_if_missing('List a Service', 'list-a-service', '[cahow_post_service]'),
    cahow_create_page_if_missing('Messages', 'messages', '[cahow_messages]'),
    cahow_create_page_if_missing('Favorites', 'favorites', '[cahow_my_favorites]'),
    cahow_create_page_if_missing('My Services', 'my-services', '[cahow_my_services]'),
  ];

  // Set Home as front page automatically
  if ($home_id) {
    update_option('show_on_front', 'page');
    update_option('page_on_front', $home_id);
  }

  // Ensure pretty permalinks
  if (get_option('permalink_structure') !== '/%postname%/') {
    update_option('permalink_structure', '/%postname%/');
  }

  // Create and assign Primary menu if missing
  $menu_name = 'Primary';
  $menu = wp_get_nav_menu_object($menu_name);
  if (!$menu) {
    $menu_id = wp_create_nav_menu($menu_name);
    // Add key pages to menu
    $to_add = array_filter(array_merge([$home_id], $pages));
    foreach ($to_add as $pid) {
      wp_update_nav_menu_item($menu_id, 0, [
        'menu-item-object-id' => $pid,
        'menu-item-object' => 'page',
        'menu-item-type' => 'post_type',
        'menu-item-status' => 'publish',
      ]);
    }
    // Assign to theme location if exists
    $locations = get_theme_mod('nav_menu_locations');
    if (!is_array($locations)) { $locations = []; }
    $locations['primary'] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
  }
}
