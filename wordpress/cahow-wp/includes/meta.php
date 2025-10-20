<?php
if (!defined('ABSPATH')) { exit; }

function cahow_sanitize_bool($value) { return (bool) $value; }
function cahow_sanitize_text($value) { return sanitize_text_field((string)$value); }
function cahow_sanitize_amount($value) { return max(0, intval($value)); }

function cahow_register_post_meta() {
  // Job meta
  $job_meta = [
    'budget' => ['type' => 'integer', 'sanitize_callback' => 'cahow_sanitize_amount'],
    'budget_type' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'], // fixed|hourly
    'duration' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'],
    'experience_level' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'], // entry|intermediate|expert
    'location' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'],
    'remote' => ['type' => 'boolean', 'sanitize_callback' => 'cahow_sanitize_bool'],
    'urgent' => ['type' => 'boolean', 'sanitize_callback' => 'cahow_sanitize_bool'],
    'status' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'], // open|in_progress|completed|cancelled
    'attachments' => ['type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field'], // JSON array of URLs
  ];
  foreach ($job_meta as $key => $args) {
    register_post_meta('cahow_job', $key, array_merge([
      'single' => true,
      'show_in_rest' => true,
      'auth_callback' => function($allowed, $meta_key, $post_id, $user_id, $cap, $caps) {
        return current_user_can('edit_post', $post_id);
      },
    ], $args));
  }

  // Bid meta
  $bid_meta = [
    'job_id' => ['type' => 'integer', 'sanitize_callback' => 'absint'],
    'amount' => ['type' => 'integer', 'sanitize_callback' => 'cahow_sanitize_amount'],
    'cover_letter' => ['type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field'],
    'status' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'], // pending|accepted|rejected|withdrawn
  ];
  foreach ($bid_meta as $key => $args) {
    register_post_meta('cahow_bid', $key, array_merge([
      'single' => true,
      'show_in_rest' => false,
      'auth_callback' => '__return_true',
    ], $args));
  }

  // Service meta
  $service_meta = [
    'price' => ['type' => 'integer', 'sanitize_callback' => 'cahow_sanitize_amount'],
    'price_type' => ['type' => 'string', 'sanitize_callback' => 'cahow_sanitize_text'], // fixed|hourly
    'delivery_time' => ['type' => 'integer', 'sanitize_callback' => 'absint'], // days
    'revisions' => ['type' => 'integer', 'sanitize_callback' => 'absint'],
    'images' => ['type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field'], // JSON array URLs
    'active' => ['type' => 'boolean', 'sanitize_callback' => 'cahow_sanitize_bool'],
    'featured' => ['type' => 'boolean', 'sanitize_callback' => 'cahow_sanitize_bool'],
  ];
  foreach ($service_meta as $key => $args) {
    register_post_meta('cahow_service', $key, array_merge([
      'single' => true,
      'show_in_rest' => true,
      'auth_callback' => function($allowed, $meta_key, $post_id, $user_id, $cap, $caps) {
        return current_user_can('edit_post', $post_id);
      },
    ], $args));
  }

  // User profile meta
  $user_meta = [
    'cahow_title' => 'text',
    'cahow_bio' => 'textarea',
    'cahow_location' => 'text',
    'cahow_hourly_rate' => 'int', // dollars/hour
    'cahow_verified' => 'int',
    'cahow_featured' => 'int',
    'cahow_rating' => 'int', // rating x10 (e.g., 45 = 4.5)
    'cahow_review_count' => 'int',
  ];
  foreach ($user_meta as $key => $type) {
    register_meta('user', $key, [
      'type' => $type === 'int' ? 'integer' : 'string',
      'single' => true,
      'show_in_rest' => true,
      'sanitize_callback' => $type === 'int' ? 'cahow_sanitize_amount' : ($type === 'textarea' ? 'sanitize_textarea_field' : 'cahow_sanitize_text'),
      'auth_callback' => function() { return is_user_logged_in(); },
    ]);
  }
}
