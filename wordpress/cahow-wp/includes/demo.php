<?php
if (!defined('ABSPATH')) { exit; }

// Programmatic demo seeding used by OCDI importer or manual use.
function cahow_seed_demo_content() {
  if (!function_exists('cahow_create_default_pages')) return;
  cahow_create_default_pages();

  // Seed categories (with icons)
  if (function_exists('cahow_default_categories')) {
    foreach (cahow_default_categories() as $row) {
      $name = is_array($row) ? ($row['name'] ?? $row[0] ?? '') : (string)$row;
      $icon = is_array($row) ? ($row['icon'] ?? '') : '';
      if (!$name) continue;
      $term = term_exists($name, 'cahow_category');
      if (!$term) { $term = wp_insert_term($name, 'cahow_category'); }
      $term_id = is_array($term) ? intval($term['term_id']) : (is_object($term) ? intval($term->term_id) : 0);
      if ($term_id && $icon) { update_term_meta($term_id, 'cahow_icon', $icon); }
    }
  }

  // Seed demo jobs
  $job_data = [
    [
      'title' => 'Website Redesign for Local Restaurant',
      'content' => 'We need a modern, mobile-friendly site with online ordering. Menu, gallery, reservation system, 4–6 weeks.',
      'category' => 'Web Development',
      'budget' => 3500,
      'location' => 'Hamilton, Bermuda',
      'urgent' => false,
      'attachments' => [ 'https://images.unsplash.com/photo-1528605248644-14dd04022da1?q=80&w=1200&auto=format' ],
    ],
    [
      'title' => 'Logo Design for New Coffee Shop',
      'content' => 'Clean, modern logo for signage, cups, and digital media. Provide multiple concepts.',
      'category' => 'Graphic Design',
      'budget' => 800,
      'location' => "St. George's, Bermuda",
      'urgent' => true,
      'attachments' => [ 'https://images.unsplash.com/photo-1503602642458-232111445657?q=80&w=1200&auto=format' ],
    ],
  ];

  foreach ($job_data as $j) {
    $id = wp_insert_post([
      'post_type' => 'cahow_job', 'post_status' => 'publish', 'post_title' => $j['title'], 'post_content' => $j['content'], 'post_author' => get_current_user_id() ?: 1,
    ], true);
    if (is_wp_error($id)) continue;
    if (!empty($j['category'])) { $t = term_exists($j['category'], 'cahow_category'); if ($t) { wp_set_object_terms($id, [ is_array($t) ? $t['term_id'] : $t->term_id ], 'cahow_category'); } }
    update_post_meta($id, 'budget', intval($j['budget'] * 100));
    update_post_meta($id, 'budget_type', 'fixed');
    update_post_meta($id, 'location', $j['location']);
    update_post_meta($id, 'urgent', $j['urgent'] ? 1 : 0);
    update_post_meta($id, 'status', 'open');
    update_post_meta($id, 'attachments', wp_json_encode($j['attachments']));
  }

  // Seed demo services
  $service_data = [
    [
      'title' => 'Custom Website Development',
      'content' => 'Modern responsive websites. React/Next.js, SEO, and ongoing support.',
      'category' => 'Web Development',
      'price' => 3000,
      'type' => 'fixed',
      'images' => [ 'https://images.unsplash.com/photo-1523473827532-6c2ca2b3a31b?q=80&w=1200&auto=format' ],
    ],
    [
      'title' => 'Professional Logo Design',
      'content' => '3 initial concepts, unlimited revisions, final files (PNG, SVG, PDF).',
      'category' => 'Graphic Design',
      'price' => 750,
      'type' => 'fixed',
      'images' => [ 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?q=80&w=1200&auto=format' ],
    ],
  ];
  foreach ($service_data as $s) {
    $id = wp_insert_post([
      'post_type' => 'cahow_service', 'post_status' => 'publish', 'post_title' => $s['title'], 'post_content' => $s['content'], 'post_author' => get_current_user_id() ?: 1,
    ], true);
    if (is_wp_error($id)) continue;
    if (!empty($s['category'])) { $t = term_exists($s['category'], 'cahow_category'); if ($t) { wp_set_object_terms($id, [ is_array($t) ? $t['term_id'] : $t->term_id ], 'cahow_category'); } }
    update_post_meta($id, 'price', intval($s['price'] * 100));
    update_post_meta($id, 'price_type', $s['type']);
    update_post_meta($id, 'active', 1);
    update_post_meta($id, 'images', wp_json_encode($s['images']));
  }
}

