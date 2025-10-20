<?php
if (!defined('ABSPATH')) { exit; }

function cahow_admin_menu() {
  add_menu_page('CAHOW', 'CAHOW', 'manage_options', 'cahow', 'cahow_admin_root', 'dashicons-admin-site', 59);
  add_submenu_page('cahow', 'Import Categories', 'Import Categories', 'manage_options', 'cahow-import-categories', 'cahow_admin_import_categories');
  add_submenu_page('cahow', 'Settings', 'Settings', 'manage_options', 'cahow-settings', 'cahow_admin_settings');
}
add_action('admin_menu', 'cahow_admin_menu');

function cahow_admin_root() {
  echo '<div class="wrap"><h1>CAHOW</h1><p>Welcome to CAHOW settings.</p></div>';
}

function cahow_default_categories() {
  return [
    ['name'=>'Landscaping','icon'=>'🌳'],
    ['name'=>'Masonry','icon'=>'🧱'],
    ['name'=>'Carpentry','icon'=>'🔨'],
    ['name'=>'Plumbing','icon'=>'🔧'],
    ['name'=>'Electrical','icon'=>'⚡'],
    ['name'=>'Painting & Decorating','icon'=>'🎨'],
    ['name'=>'Roofing','icon'=>'🏠'],
    ['name'=>'HVAC','icon'=>'❄️'],
    ['name'=>'Pool Services','icon'=>'🏊'],
    ['name'=>'Cleaning Services','icon'=>'🧹'],
    ['name'=>'Interior Design','icon'=>'🛋️'],
    ['name'=>'Home Renovation','icon'=>'🏗️'],
    ['name'=>'Moving Services','icon'=>'📦'],
    ['name'=>'Pest Control','icon'=>'🐜'],
    ['name'=>'Security Systems','icon'=>'🔒'],
    ['name'=>'Graphic Design','icon'=>'🎨'],
    ['name'=>'Web Design','icon'=>'💻'],
    ['name'=>'Photography','icon'=>'📸'],
    ['name'=>'Videography','icon'=>'🎥'],
    ['name'=>'Drone Services','icon'=>'🚁'],
    ['name'=>'Animation','icon'=>'🎬'],
    ['name'=>'Illustration','icon'=>'🖌️'],
    ['name'=>'Social Media Marketing','icon'=>'📱'],
    ['name'=>'SEO Services','icon'=>'📈'],
    ['name'=>'Content Marketing','icon'=>'✍️'],
    ['name'=>'Email Marketing','icon'=>'📧'],
    ['name'=>'PPC Advertising','icon'=>'💰'],
    ['name'=>'Web Development','icon'=>'💻'],
    ['name'=>'Mobile App Development','icon'=>'📱'],
    ['name'=>'IT Support','icon'=>'🖥️'],
    ['name'=>'Network Setup','icon'=>'🌐'],
    ['name'=>'Software Development','icon'=>'⚙️'],
    ['name'=>'Database Management','icon'=>'🗄️'],
    ['name'=>'Accounting','icon'=>'💼'],
    ['name'=>'Legal Services','icon'=>'⚖️'],
    ['name'=>'Business Consulting','icon'=>'📊'],
    ['name'=>'Virtual Assistant','icon'=>'📋'],
    ['name'=>'Translation','icon'=>'🌍'],
    ['name'=>'Transcription','icon'=>'🎙️'],
    ['name'=>'Event Planning','icon'=>'🎉'],
    ['name'=>'Catering','icon'=>'🍽️'],
    ['name'=>'DJ Services','icon'=>'🎧'],
    ['name'=>'Live Music','icon'=>'🎸'],
    ['name'=>'Entertainment','icon'=>'🎭'],
    ['name'=>'Auto Repair','icon'=>'🔧'],
    ['name'=>'Auto Detailing','icon'=>'🚗'],
    ['name'=>'Motorcycle Services','icon'=>'🏍️'],
    ['name'=>'Personal Training','icon'=>'💪'],
    ['name'=>'Tutoring','icon'=>'📚'],
    ['name'=>'Life Coaching','icon'=>'🌟'],
    ['name'=>'Beauty Services','icon'=>'💅'],
    ['name'=>'Pet Services','icon'=>'🐕'],
    ['name'=>'Boat Maintenance','icon'=>'⛵'],
    ['name'=>'Marine Electronics','icon'=>'📡'],
    ['name'=>'Diving Services','icon'=>'🤿'],
  ];
}

function cahow_admin_import_categories() {
  if (isset($_POST['cahow_import_nonce']) && wp_verify_nonce($_POST['cahow_import_nonce'], 'cahow_import_categories')) {
    $cats = cahow_default_categories();
    $created = 0;
    foreach ($cats as $row) {
      $name = $row['name']; $icon = $row['icon'];
      $term = term_exists($name, 'cahow_category');
      if (!$term) { $term = wp_insert_term($name, 'cahow_category'); $created++; }
      $term_id = is_array($term) ? intval($term['term_id']) : (is_object($term) ? intval($term->term_id) : 0);
      if ($term_id) { update_term_meta($term_id, 'cahow_icon', $icon); }
    }
    echo '<div class="notice notice-success"><p>Imported ' . intval($created) . ' categories.</p></div>';
  }
  echo '<div class="wrap"><h1>Import Categories</h1><form method="post">';
  wp_nonce_field('cahow_import_categories', 'cahow_import_nonce');
  echo '<p>This will import a default set of marketplace categories.</p><p><button class="button button-primary" type="submit">Import</button></p></form></div>';
}

function cahow_admin_settings() {
  if (isset($_POST['cahow_settings_nonce']) && wp_verify_nonce($_POST['cahow_settings_nonce'], 'cahow_settings')) {
    $opts = cahow_get_settings();
    $opts['notify_new_message'] = isset($_POST['notify_new_message']) ? 1 : 0;
    $opts['notify_new_bid'] = isset($_POST['notify_new_bid']) ? 1 : 0;
    $opts['notify_bid_status'] = isset($_POST['notify_bid_status']) ? 1 : 0;
    $pp = intval($_POST['default_per_page'] ?? 12);
    $opts['default_per_page'] = in_array($pp, [6, 12, 24, 48], true) ? $pp : 12;
    cahow_save_settings($opts);
    echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
  }
  $s = cahow_get_settings();
  echo '<div class="wrap"><h1>CAHOW Settings</h1><form method="post">';
  wp_nonce_field('cahow_settings', 'cahow_settings_nonce');
  echo '<table class="form-table" role="presentation">';
  echo '<tr><th scope="row">Email: New message</th><td><label><input type="checkbox" name="notify_new_message" value="1" '.checked($s['notify_new_message'],1,false).'/> Send email to recipient on new message</label></td></tr>';
  echo '<tr><th scope="row">Email: New bid</th><td><label><input type="checkbox" name="notify_new_bid" value="1" '.checked($s['notify_new_bid'],1,false).'/> Send email to job owner when new bid is posted</label></td></tr>';
  echo '<tr><th scope="row">Email: Bid status</th><td><label><input type="checkbox" name="notify_bid_status" value="1" '.checked($s['notify_bid_status'],1,false).'/> Notify bidder when accepted/rejected</label></td></tr>';
  echo '<tr><th scope="row">Default per-page</th><td><select name="default_per_page">';
  foreach ([6,12,24,48] as $n) { echo '<option value="'.$n.'" '.selected($s['default_per_page'],$n,false).'>'.$n.'</option>'; }
  echo '</select></td></tr>';
  echo '</table><p><button class="button button-primary" type="submit">Save Changes</button></p></form></div>';
}

// User profile fields (verified/featured)
function cahow_user_profile_fields($user) {
  ?>
  <h2>CAHOW Profile</h2>
  <table class="form-table" role="presentation">
    <tr>
      <th><label for="cahow_verified">Verified</label></th>
      <td><input type="checkbox" name="cahow_verified" id="cahow_verified" value="1" <?php checked( (int) get_user_meta($user->ID,'cahow_verified',true), 1 ); ?> /> Mark as verified</td>
    </tr>
    <tr>
      <th><label for="cahow_featured">Featured</label></th>
      <td><input type="checkbox" name="cahow_featured" id="cahow_featured" value="1" <?php checked( (int) get_user_meta($user->ID,'cahow_featured',true), 1 ); ?> /> Show in featured lists</td>
    </tr>
  </table>
  <h2>CAHOW Email Preferences</h2>
  <table class="form-table" role="presentation">
    <tr>
      <th><label for="cahow_notify_new_message">New Message</label></th>
      <td><input type="checkbox" name="cahow_notify_new_message" id="cahow_notify_new_message" value="1" <?php checked( (int) get_user_meta($user->ID,'cahow_notify_new_message',true), 1 ); ?> /> Email me when I receive a new message</td>
    </tr>
    <tr>
      <th><label for="cahow_notify_new_bid">New Bid</label></th>
      <td><input type="checkbox" name="cahow_notify_new_bid" id="cahow_notify_new_bid" value="1" <?php checked( (int) get_user_meta($user->ID,'cahow_notify_new_bid',true), 1 ); ?> /> Email me when someone bids on my job</td>
    </tr>
    <tr>
      <th><label for="cahow_notify_bid_status">Bid Status</label></th>
      <td><input type="checkbox" name="cahow_notify_bid_status" id="cahow_notify_bid_status" value="1" <?php checked( (int) get_user_meta($user->ID,'cahow_notify_bid_status',true), 1 ); ?> /> Email me when my bid is accepted or rejected</td>
    </tr>
  </table>
  <?php
}
add_action('show_user_profile', 'cahow_user_profile_fields');
add_action('edit_user_profile', 'cahow_user_profile_fields');

function cahow_save_user_profile_fields($user_id) {
  if (!current_user_can('edit_user', $user_id)) { return; }
  update_user_meta($user_id, 'cahow_verified', isset($_POST['cahow_verified']) ? 1 : 0);
  update_user_meta($user_id, 'cahow_featured', isset($_POST['cahow_featured']) ? 1 : 0);
  update_user_meta($user_id, 'cahow_notify_new_message', isset($_POST['cahow_notify_new_message']) ? 1 : 0);
  update_user_meta($user_id, 'cahow_notify_new_bid', isset($_POST['cahow_notify_new_bid']) ? 1 : 0);
  update_user_meta($user_id, 'cahow_notify_bid_status', isset($_POST['cahow_notify_bid_status']) ? 1 : 0);
}
add_action('personal_options_update', 'cahow_save_user_profile_fields');
add_action('edit_user_profile_update', 'cahow_save_user_profile_fields');
