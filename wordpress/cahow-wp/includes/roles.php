<?php
if (!defined('ABSPATH')) { exit; }

function cahow_add_roles_and_caps() {
  // Roles
  add_role('cahow_client', 'CAHOW Client', [ 'read' => true ]);
  add_role('cahow_freelancer', 'CAHOW Freelancer', [ 'read' => true ]);

  // Grant capabilities to roles
  $roles = ['administrator', 'editor', 'author', 'cahow_client', 'cahow_freelancer'];
  $caps = [
    // Jobs
    'edit_cahow_job', 'read_cahow_job', 'delete_cahow_job',
    'edit_cahow_jobs', 'edit_others_cahow_jobs', 'publish_cahow_jobs', 'read_private_cahow_jobs',
    // Services (optional use)
    'edit_cahow_service', 'read_cahow_service', 'delete_cahow_service',
    'edit_cahow_services', 'edit_others_cahow_services', 'publish_cahow_services', 'read_private_cahow_services',
    // Bids
    'edit_cahow_bid', 'read_cahow_bid', 'delete_cahow_bid',
    'edit_cahow_bids', 'edit_others_cahow_bids', 'publish_cahow_bids', 'read_private_cahow_bids',
  ];
  foreach ($roles as $role_name) {
    $role = get_role($role_name);
    if (!$role) { continue; }
    foreach ($caps as $cap) { $role->add_cap($cap); }
  }
}

