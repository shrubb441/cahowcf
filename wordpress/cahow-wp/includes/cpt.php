<?php
if (!defined('ABSPATH')) { exit; }

function cahow_register_cpt_and_tax() {
  // Categories taxonomy
  register_taxonomy('cahow_category', ['cahow_job', 'cahow_service'], [
    'labels' => [
      'name' => __('Categories', 'cahow'),
      'singular_name' => __('Category', 'cahow'),
    ],
    'public' => true,
    'hierarchical' => true,
    'show_ui' => true,
    'show_in_rest' => true,
    'rewrite' => ['slug' => 'categories'],
  ]);

  // Capabilities
  $job_caps = [
    'edit_post'          => 'edit_cahow_job',
    'read_post'          => 'read_cahow_job',
    'delete_post'        => 'delete_cahow_job',
    'edit_posts'         => 'edit_cahow_jobs',
    'edit_others_posts'  => 'edit_others_cahow_jobs',
    'publish_posts'      => 'publish_cahow_jobs',
    'read_private_posts' => 'read_private_cahow_jobs',
  ];

  register_post_type('cahow_job', [
    'labels' => [
      'name' => __('Jobs', 'cahow'),
      'singular_name' => __('Job', 'cahow'),
      'add_new_item' => __('Add New Job', 'cahow'),
      'edit_item' => __('Edit Job', 'cahow'),
    ],
    'public' => true,
    'has_archive' => true,
    'show_in_rest' => true,
    'menu_icon' => 'dashicons-portfolio',
    'supports' => ['title', 'editor', 'author', 'thumbnail', 'custom-fields'],
    'taxonomies' => ['cahow_category'],
    'rewrite' => ['slug' => 'jobs'],
    'map_meta_cap' => true,
    'capability_type' => ['cahow_job', 'cahow_jobs'],
    'capabilities' => $job_caps,
  ]);

  // Services
  $service_caps = [
    'edit_post'          => 'edit_cahow_service',
    'read_post'          => 'read_cahow_service',
    'delete_post'        => 'delete_cahow_service',
    'edit_posts'         => 'edit_cahow_services',
    'edit_others_posts'  => 'edit_others_cahow_services',
    'publish_posts'      => 'publish_cahow_services',
    'read_private_posts' => 'read_private_cahow_services',
  ];

  register_post_type('cahow_service', [
    'labels' => [
      'name' => __('Services', 'cahow'),
      'singular_name' => __('Service', 'cahow'),
    ],
    'public' => true,
    'has_archive' => true,
    'show_in_rest' => true,
    'menu_icon' => 'dashicons-admin-tools',
    'supports' => ['title', 'editor', 'author', 'thumbnail', 'custom-fields'],
    'taxonomies' => ['cahow_category'],
    'rewrite' => ['slug' => 'services'],
    'map_meta_cap' => true,
    'capability_type' => ['cahow_service', 'cahow_services'],
    'capabilities' => $service_caps,
  ]);

  // Bids (private)
  $bid_caps = [
    'edit_post'          => 'edit_cahow_bid',
    'read_post'          => 'read_cahow_bid',
    'delete_post'        => 'delete_cahow_bid',
    'edit_posts'         => 'edit_cahow_bids',
    'edit_others_posts'  => 'edit_others_cahow_bids',
    'publish_posts'      => 'publish_cahow_bids',
    'read_private_posts' => 'read_private_cahow_bids',
  ];

  register_post_type('cahow_bid', [
    'labels' => [
      'name' => __('Bids', 'cahow'),
      'singular_name' => __('Bid', 'cahow'),
    ],
    'public' => false,
    'show_ui' => true,
    'show_in_rest' => false,
    'menu_icon' => 'dashicons-money',
    'supports' => ['title', 'editor', 'author', 'custom-fields'],
    'map_meta_cap' => true,
    'capability_type' => ['cahow_bid', 'cahow_bids'],
    'capabilities' => $bid_caps,
  ]);
}

