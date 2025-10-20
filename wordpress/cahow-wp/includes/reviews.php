<?php
if (!defined('ABSPATH')) { exit; }

function cahow_register_review_cpt() {
  register_post_type('cahow_review', [
    'labels' => [
      'name' => __('Reviews', 'cahow'),
      'singular_name' => __('Review', 'cahow'),
    ],
    'public' => false,
    'show_ui' => true,
    'show_in_rest' => false,
    'supports' => ['author', 'editor'],
    'menu_icon' => 'dashicons-star-filled',
  ]);

  // Meta for reviews
  register_post_meta('cahow_review', 'to_user_id', [
    'type' => 'integer', 'single' => true, 'show_in_rest' => false,
    'sanitize_callback' => 'absint', 'auth_callback' => '__return_true',
  ]);
  register_post_meta('cahow_review', 'from_user_id', [
    'type' => 'integer', 'single' => true, 'show_in_rest' => false,
    'sanitize_callback' => 'absint', 'auth_callback' => '__return_true',
  ]);
  register_post_meta('cahow_review', 'rating', [
    'type' => 'integer', 'single' => true, 'show_in_rest' => false,
    'sanitize_callback' => function($v){ $v = intval($v); return max(1, min(5, $v)); }, 'auth_callback' => '__return_true',
  ]);
}
add_action('init', 'cahow_register_review_cpt');

function cahow_recalc_user_rating($user_id) {
  $reviews = get_posts([
    'post_type' => 'cahow_review',
    'post_status' => 'publish',
    'numberposts' => -1,
    'fields' => 'ids',
    'meta_query' => [[ 'key' => 'to_user_id', 'value' => $user_id, 'compare' => '=' ]],
  ]);
  if (!$reviews) { update_user_meta($user_id, 'cahow_rating', 0); update_user_meta($user_id, 'cahow_review_count', 0); return; }
  $sum = 0; $count = 0;
  foreach ($reviews as $rid) { $r = intval(get_post_meta($rid, 'rating', true)); if ($r){ $sum += $r; $count++; } }
  $avg = $count ? $sum / $count : 0;
  update_user_meta($user_id, 'cahow_rating', intval(round($avg * 10))); // x10
  update_user_meta($user_id, 'cahow_review_count', $count);
}

add_action('save_post_cahow_review', function($post_id) {
  $to = intval(get_post_meta($post_id, 'to_user_id', true));
  if ($to) { cahow_recalc_user_rating($to); }
});

function cahow_shortcode_review_form($atts = []){
  $atts = shortcode_atts([ 'to' => 0 ], $atts);
  $to = absint($atts['to']);
  if (!$to) { return ''; }
  $msg = '';$ok=false;
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cahow_review_nonce']) && wp_verify_nonce($_POST['cahow_review_nonce'], 'cahow_review_'.$to)) {
    if (!is_user_logged_in()) { $msg = 'Please sign in to review.'; }
    else {
      $rating = max(1, min(5, intval($_POST['rating'] ?? 0)));
      $comment = sanitize_textarea_field($_POST['comment'] ?? '');
      if (!$comment) { $msg = 'Please include a comment.'; }
      else {
        $rid = wp_insert_post([
          'post_type' => 'cahow_review', 'post_status' => 'publish', 'post_title' => 'Review for '.$to,
          'post_content' => $comment, 'post_author' => get_current_user_id()
        ], true);
        if (is_wp_error($rid)) { $msg = 'Failed to submit review.'; }
        else {
          update_post_meta($rid, 'to_user_id', $to);
          update_post_meta($rid, 'from_user_id', get_current_user_id());
          update_post_meta($rid, 'rating', $rating);
          cahow_recalc_user_rating($to);
          $ok = true; $msg = 'Review submitted!';
        }
      }
    }
  }
  ob_start(); ?>
  <div class="cahow-form">
    <?php if ($msg): ?><div class="cahow-alert <?php echo $ok ? 'ok' : 'err'; ?>"><?php echo esc_html($msg); ?></div><?php endif; ?>
    <?php if (!is_user_logged_in()): ?>
      <p>Please <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">sign in</a> to write a review.</p>
    <?php else: ?>
    <form method="post">
      <?php wp_nonce_field('cahow_review_'.$to, 'cahow_review_nonce'); ?>
      <label>Rating
        <select name="rating">
          <option value="5">5 - Excellent</option>
          <option value="4">4 - Good</option>
          <option value="3">3 - Average</option>
          <option value="2">2 - Poor</option>
          <option value="1">1 - Bad</option>
        </select>
      </label>
      <label>Comment<textarea name="comment" rows="4" placeholder="Share your experience..."></textarea></label>
      <button class="cahow-btn" type="submit">Submit Review</button>
    </form>
    <?php endif; ?>
  </div>
  <?php return ob_get_clean();
}
add_shortcode('cahow_review_form', 'cahow_shortcode_review_form');

function cahow_shortcode_user_reviews($atts = []){
  $atts = shortcode_atts([ 'user_id' => 0, 'limit' => 5 ], $atts);
  $uid = absint($atts['user_id']); if (!$uid) { return ''; }
  $limit = max(1, intval($atts['limit']));
  $reviews = get_posts([
    'post_type' => 'cahow_review', 'post_status' => 'publish', 'numberposts' => $limit,
    'meta_query' => [[ 'key' => 'to_user_id', 'value' => $uid, 'compare' => '=' ]],
    'orderby' => 'date', 'order' => 'DESC'
  ]);
  ob_start(); ?>
  <div class="cahow-cards">
    <?php if ($reviews): foreach ($reviews as $r): $rating = intval(get_post_meta($r->ID, 'rating', true)); $from = get_userdata($r->post_author); ?>
      <div class="cahow-card">
        <div class="cahow-meta">Rating: <?php echo str_repeat('★', $rating) . str_repeat('☆', 5-$rating); ?> • by <?php echo esc_html($from? $from->display_name : 'User'); ?> on <?php echo esc_html(get_the_date('', $r)); ?></div>
        <div><?php echo wpautop(esc_html($r->post_content)); ?></div>
      </div>
    <?php endforeach; else: ?><p>No reviews yet.</p><?php endif; ?>
  </div>
  <?php return ob_get_clean();
}
add_shortcode('cahow_user_reviews', 'cahow_shortcode_user_reviews');

