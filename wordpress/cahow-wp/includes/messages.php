<?php
if (!defined('ABSPATH')) { exit; }

function cahow_register_message_cpt() {
  register_post_type('cahow_message', [
    'labels' => [ 'name' => __('Messages','cahow'), 'singular_name' => __('Message','cahow') ],
    'public' => false, 'show_ui' => true, 'show_in_rest' => false,
    'supports' => ['author','editor'], 'menu_icon' => 'dashicons-email-alt'
  ]);
  $meta = [
    'from_user_id' => 'absint',
    'to_user_id' => 'absint',
    'job_id' => 'absint',
    'service_id' => 'absint',
    'read' => function($v){ return (bool)$v; },
  ];
  foreach ($meta as $key => $sanitize) {
    register_post_meta('cahow_message', $key, [ 'type'=>'integer','single'=>true,'show_in_rest'=>false, 'sanitize_callback'=>$sanitize ]);
  }
}
add_action('init', 'cahow_register_message_cpt');

// Email helper now in notify.php via cahow_send_email_to_user()

function cahow_handle_send_message() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
  if (!isset($_POST['cahow_msg_nonce']) || !wp_verify_nonce($_POST['cahow_msg_nonce'], 'cahow_send_message')) return;
  if (!is_user_logged_in()) return;
  $type = sanitize_text_field($_POST['type'] ?? 'job');
  $target_id = absint($_POST['id'] ?? 0);
  $content = sanitize_textarea_field($_POST['content'] ?? '');
  $from = get_current_user_id();
  $to = 0;
  if ($type === 'job') { $p = get_post($target_id); $to = $p ? intval($p->post_author) : 0; }
  if ($type === 'service') { $p = get_post($target_id); $to = $p ? intval($p->post_author) : 0; }
  if (!$to || !$content) return;
  $mid = wp_insert_post(['post_type'=>'cahow_message','post_status'=>'publish','post_title'=>'Message','post_content'=>$content,'post_author'=>$from], true);
  if (!is_wp_error($mid)) {
    update_post_meta($mid, 'from_user_id', $from);
    update_post_meta($mid, 'to_user_id', $to);
    if ($type==='job') update_post_meta($mid, 'job_id', $target_id);
    if ($type==='service') update_post_meta($mid, 'service_id', $target_id);
    update_post_meta($mid, 'read', 0);
    if (function_exists('cahow_user_mail_enabled') ? cahow_user_mail_enabled($to, 'notify_new_message') : cahow_mail_enabled('notify_new_message')) {
      $subj = sprintf('New message from %s', wp_get_current_user()->display_name);
      $body = wpautop(esc_html($content)) . '<p><a href="' . esc_url(site_url('/messages')) . '">View messages</a></p>';
      cahow_send_email_to_user($to, $subj, $body);
    }
  }
}
add_action('init', 'cahow_handle_send_message');

function cahow_shortcode_contact_owner($atts=[]) {
  $atts = shortcode_atts(['type'=>'job','id'=>0], $atts);
  $type = in_array($atts['type'], ['job','service'], true) ? $atts['type'] : 'job';
  $id = intval($atts['id']); if (!$id) { $id = get_the_ID() ?: 0; }
  if (!$id) return '';
  if (!is_user_logged_in()) { return '<p>Please <a href="'.esc_url(wp_login_url(get_permalink())).'">sign in</a> to send a message.</p>'; }
  ob_start(); ?>
  <form method="post" class="cahow-form" style="margin-top:.75rem;">
    <?php wp_nonce_field('cahow_send_message','cahow_msg_nonce'); ?>
    <input type="hidden" name="type" value="<?php echo esc_attr($type); ?>" />
    <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>" />
    <label>Message<textarea name="content" rows="4" placeholder="Write a message to the owner..." required></textarea></label>
    <button class="cahow-btn" type="submit">Send Message</button>
  </form>
  <?php return ob_get_clean();
}
add_shortcode('cahow_contact_owner', 'cahow_shortcode_contact_owner');

function cahow_shortcode_messages($atts=[]) {
  if (!is_user_logged_in()) return '<p>Please sign in to view messages.</p>';
  $uid = get_current_user_id();
  $with = isset($_GET['with']) ? absint($_GET['with']) : 0;
  $args = [ 'post_type'=>'cahow_message', 'post_status'=>'publish', 'numberposts'=>100, 'orderby'=>'date', 'order'=>'DESC',
    'meta_query' => [ 'relation'=>'OR', [ 'key'=>'from_user_id','value'=>$uid,'compare'=>'=' ], [ 'key'=>'to_user_id','value'=>$uid,'compare'=>'=' ] ]
  ];
  $msgs = get_posts($args);
  ob_start(); ?>
  <div class="cahow-list">
    <h2>My Messages</h2>
    <div class="cahow-cards">
      <?php if ($msgs): foreach($msgs as $m):
        $from = intval(get_post_meta($m->ID,'from_user_id',true));
        $to = intval(get_post_meta($m->ID,'to_user_id',true));
        $other = $from === $uid ? $to : $from;
        if ($with && $other !== $with) continue;
        $otherU = get_userdata($other);
        $job_id = intval(get_post_meta($m->ID,'job_id',true));
        $service_id = intval(get_post_meta($m->ID,'service_id',true));
      ?>
      <div class="cahow-card">
        <div class="cahow-meta">With: <?php echo esc_html($otherU ? $otherU->display_name : 'User'); ?>
          <?php if ($job_id): ?> • Job: <a href="<?php echo esc_url(get_permalink($job_id)); ?>">view</a><?php endif; ?>
          <?php if ($service_id): ?> • Service: <a href="<?php echo esc_url(get_permalink($service_id)); ?>">view</a><?php endif; ?>
        </div>
        <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags($m->post_content), 40)); ?></p>
      </div>
      <?php endforeach; else: ?><p>No messages yet.</p><?php endif; ?>
    </div>
  </div>
  <?php return ob_get_clean();
}
add_shortcode('cahow_messages', 'cahow_shortcode_messages');
