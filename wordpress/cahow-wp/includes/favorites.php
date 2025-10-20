<?php
if (!defined('ABSPATH')) { exit; }

function cahow_fav_key($type) {
  if ($type === 'job') return 'cahow_fav_jobs';
  if ($type === 'service') return 'cahow_fav_services';
  if ($type === 'user') return 'cahow_fav_users';
  return '';
}

function cahow_is_favorited($user_id, $type, $id) {
  $key = cahow_fav_key($type); if (!$key) return false;
  $arr = (array) get_user_meta($user_id, $key, true);
  return in_array(intval($id), array_map('intval', $arr), true);
}

function cahow_toggle_favorite() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
  if (!isset($_POST['cahow_fav_nonce']) || !wp_verify_nonce($_POST['cahow_fav_nonce'], 'cahow_fav')) { return; }
  if (!is_user_logged_in()) { return; }
  $type = sanitize_text_field($_POST['type'] ?? '');
  $id = absint($_POST['id'] ?? 0);
  $uid = get_current_user_id();
  $key = cahow_fav_key($type); if (!$key || !$id) return;
  $arr = (array) get_user_meta($uid, $key, true);
  $arr = array_map('intval', $arr);
  if (in_array($id, $arr, true)) {
    $arr = array_values(array_diff($arr, [$id]));
  } else {
    $arr[] = $id;
  }
  update_user_meta($uid, $key, $arr);
}
add_action('init', 'cahow_toggle_favorite');

// AJAX toggle favorite
function cahow_ajax_toggle_favorite() {
  if (!is_user_logged_in()) {
    wp_send_json_error(['message' => 'Not logged in'], 401);
  }
  check_ajax_referer('cahow_fav_ajax','nonce');
  $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
  $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
  if (!$type || !$id) {
    wp_send_json_error(['message' => 'Invalid request'], 400);
  }
  $uid = get_current_user_id();
  $key = cahow_fav_key($type);
  $arr = (array) get_user_meta($uid, $key, true);
  $arr = array_map('intval', $arr);
  $favorited = false;
  if (in_array($id, $arr, true)) {
    $arr = array_values(array_diff($arr, [$id]));
    $favorited = false;
  } else {
    $arr[] = $id; $favorited = true;
  }
  update_user_meta($uid, $key, $arr);
  wp_send_json_success(['favorited' => $favorited]);
}
add_action('wp_ajax_cahow_toggle_favorite', 'cahow_ajax_toggle_favorite');

function cahow_shortcode_favorite_button($atts = []) {
  $atts = shortcode_atts(['type'=>'job','id'=>0,'label_add'=>'Save','label_remove'=>'Saved'], $atts);
  $type = in_array($atts['type'], ['job','service','user'], true) ? $atts['type'] : 'job';
  $id = intval($atts['id']); if (!$id) { $id = get_the_ID() ?: 0; }
  if (!$id) return '';
  $is = is_user_logged_in() && cahow_is_favorited(get_current_user_id(), $type, $id);
  $nonce = wp_create_nonce('cahow_fav_ajax');
  $classes = 'cahow-btn cahow-fav-btn'.($is ? ' cahow-btn-outline' : '');
  $label = $is ? $atts['label_remove'] : $atts['label_add'];
  ob_start(); ?>
  <button class="<?php echo esc_attr($classes); ?>" type="button"
    data-type="<?php echo esc_attr($type); ?>" data-id="<?php echo esc_attr($id); ?>" data-saved="<?php echo $is ? '1' : '0'; ?>"
    data-label-add="<?php echo esc_attr($atts['label_add']); ?>" data-label-remove="<?php echo esc_attr($atts['label_remove']); ?>"
    data-nonce="<?php echo esc_attr($nonce); ?>" <?php if(!is_user_logged_in()): ?>disabled title="Sign in to save"<?php endif; ?>>
    <?php echo esc_html($label); ?>
  </button>
  <noscript>
    <form method="post" style="display:inline-block">
      <?php wp_nonce_field('cahow_fav','cahow_fav_nonce'); ?>
      <input type="hidden" name="type" value="<?php echo esc_attr($type); ?>" />
      <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>" />
      <button class="cahow-btn" type="submit">Save</button>
    </form>
  </noscript>
  <?php return ob_get_clean();
}
add_shortcode('cahow_favorite_button', 'cahow_shortcode_favorite_button');

function cahow_shortcode_my_favorites() {
  if (!is_user_logged_in()) return '<p>Please sign in to view favorites.</p>';
  $uid = get_current_user_id();
  $jobs = (array) get_user_meta($uid, 'cahow_fav_jobs', true); $jobs = array_map('intval',$jobs);
  $services = (array) get_user_meta($uid, 'cahow_fav_services', true); $services = array_map('intval',$services);
  $users = (array) get_user_meta($uid, 'cahow_fav_users', true); $users = array_map('intval',$users);
  ob_start(); ?>
  <div class="cahow-list">
    <h2>Saved Jobs</h2>
    <div class="cahow-cards">
      <?php foreach ($jobs as $jid): $p = get_post($jid); if (!$p) continue; ?>
        <a class="cahow-card" href="<?php echo esc_url(get_permalink($p)); ?>">
          <h3><?php echo esc_html(get_the_title($p)); ?></h3>
          <p class="cahow-muted"><?php echo esc_html(wp_trim_words(wp_strip_all_tags($p->post_content), 20)); ?></p>
        </a>
      <?php endforeach; if (!$jobs) echo '<p>No favorites yet.</p>'; ?>
    </div>

    <h2 style="margin-top:2rem">Saved Services</h2>
    <div class="cahow-cards">
      <?php foreach ($services as $sid): $p = get_post($sid); if (!$p) continue; ?>
        <a class="cahow-card" href="<?php echo esc_url(get_permalink($p)); ?>">
          <h3><?php echo esc_html(get_the_title($p)); ?></h3>
          <p class="cahow-muted"><?php echo esc_html(wp_trim_words(wp_strip_all_tags($p->post_content), 20)); ?></p>
        </a>
      <?php endforeach; if (!$services) echo '<p>No favorites yet.</p>'; ?>
    </div>

    <h2 style="margin-top:2rem">Saved Experts</h2>
    <div class="cahow-cards">
      <?php foreach ($users as $uid2): $u = get_userdata($uid2); if (!$u) continue; $title = get_user_meta($uid2, 'cahow_title', true); ?>
        <div class="cahow-card">
          <h3><?php echo esc_html($u->display_name); ?></h3>
          <p class="cahow-muted"><?php echo esc_html($title ?: 'Professional'); ?></p>
        </div>
      <?php endforeach; if (!$users) echo '<p>No favorites yet.</p>'; ?>
    </div>
  </div>
  <?php return ob_get_clean();
}
add_shortcode('cahow_my_favorites', 'cahow_shortcode_my_favorites');
