<?php
if (!defined('ABSPATH')) { exit; }

// Optional integration with One Click Demo Import plugin (pt-ocdi)
// This registers a single demo that triggers our programmatic seeding.

function cahow_ocdi_import_files( $files ) {
  $demo_xml = CAHOW_WP_DIR . 'demo/empty.xml';
  if (!file_exists($demo_xml)) {
    return $files;
  }
  $files[] = [
    'import_file_name' => 'CAHOW Starter',
    'local_import_file' => $demo_xml,
    'import_preview_image_url' => '',
    'import_notice' => 'This will create default CAHOW pages, categories with icons, and sample jobs and services.'
  ];
  return $files;
}

function cahow_ocdi_after_import( $selected_import ) {
  if (function_exists('cahow_seed_demo_content')) {
    cahow_seed_demo_content();
  }
}

add_filter( 'pt-ocdi/import_files', 'cahow_ocdi_import_files' );
add_action( 'pt-ocdi/after_import', 'cahow_ocdi_after_import' );

