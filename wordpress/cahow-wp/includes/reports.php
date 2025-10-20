<?php
if (!defined('ABSPATH')) { exit; }

function cahow_register_report_cpt() {
  register_post_type('cahow_report', [
    'labels' => [ 'name'=>__('Reports','cahow'), 'singular_name'=>__('Report','cahow') ],
    'public' => false, 'show_ui' => true, 'show_in_rest' => false,
    'supports' => ['author','editor','custom-fields'], 'menu_icon' => 'dashicons-flag'
  ]);
  foreach (['target_type','target_id','reason'] as $key) {
    register_post_meta('cahow_report', $key, [ 'type'=>'string','single'=>true,'show_in_rest'=>false ]);
  }
}
add_action('init','cahow_register_report_cpt');

function cahow_handle_report_submit() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
  if (!isset($_POST['cahow_report_nonce']) || !wp_verify_nonce($_POST['cahow_report_nonce'], 'cahow_report')) return;
  $type = sanitize_text_field($_POST['target_type'] ?? '');
  $id = absint($_POST['target_id'] ?? 0);
  $reason = sanitize_text_field($_POST['reason'] ?? '');
  $message = sanitize_textarea_field($_POST['message'] ?? '');
  $hp = trim($_POST['url'] ?? ''); // honeypot
  if ($hp) return; // likely spam
  if (!$type || !$id || !$reason) return;
  $rid = wp_insert_post([ 'post_type'=>'cahow_report', 'post_status'=>'publish', 'post_title'=>sprintf('Report: %s #%d', $type, $id), 'post_content'=>$message, 'post_author'=>get_current_user_id() ?: 0 ], true);
  if (!is_wp_error($rid)) {
    update_post_meta($rid,'target_type',$type);
    update_post_meta($rid,'target_id',$id);
    update_post_meta($rid,'reason',$reason);
    // Email admin
    $admin = get_option('admin_email');
    if ($admin) {
      $subj = sprintf('[%s] Reported %s #%d', get_bloginfo('name'), $type, $id);
      $body = sprintf("Reason: %s\n\nMessage:\n%s\n\nView in admin: %s",
        $reason,
        $message,
        admin_url('post.php?post='.$rid.'&action=edit')
      );
      wp_mail($admin, $subj, $body);
    }
  }
}
add_action('init','cahow_handle_report_submit');

function cahow_shortcode_report_form($atts=[]) {
  $atts = shortcode_atts(['type'=>'job','id'=>0], $atts);
  $type = in_array($atts['type'], ['job','service'], true) ? $atts['type'] : 'job';
  $id = intval($atts['id']) ?: (get_the_ID() ?: 0);
  if (!$id) return '';
  ob_start(); ?>
  <form method="post" class="cahow-form" style="margin-top:.75rem;">
    <?php wp_nonce_field('cahow_report','cahow_report_nonce'); ?>
    <input type="hidden" name="target_type" value="<?php echo esc_attr($type); ?>" />
    <input type="hidden" name="target_id" value="<?php echo esc_attr($id); ?>" />
    <input type="text" name="url" value="" style="display:none" aria-hidden="true" tabindex="-1" />
    <label>Reason
      <select name="reason" required>
        <option value="spam">Spam</option>
        <option value="inappropriate">Inappropriate Content</option>
        <option value="fraud">Fraud / Scam</option>
        <option value="other">Other</option>
      </select>
    </label>
    <label>Details<textarea name="message" rows="4" placeholder="Optional details..."></textarea></label>
    <button class="cahow-btn cahow-btn-outline" type="submit">Report Listing</button>
  </form>
  <?php return ob_get_clean();
}
add_shortcode('cahow_report_form','cahow_shortcode_report_form');

