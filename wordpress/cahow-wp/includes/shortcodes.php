<?php
if (!defined('ABSPATH')) { exit; }

function cahow_register_shortcodes() {
  add_shortcode('cahow_home', 'cahow_shortcode_home');
  add_shortcode('cahow_jobs', 'cahow_shortcode_jobs');
  add_shortcode('cahow_post_job', 'cahow_shortcode_post_job');
  add_shortcode('cahow_freelancers', 'cahow_shortcode_freelancers');
  add_shortcode('cahow_profile', 'cahow_shortcode_profile');
  add_shortcode('cahow_my_jobs', 'cahow_shortcode_my_jobs');
  add_shortcode('cahow_my_bids', 'cahow_shortcode_my_bids');
  add_shortcode('cahow_services', 'cahow_shortcode_services');
  add_shortcode('cahow_post_service', 'cahow_shortcode_post_service');
}

function cahow_esc_select($value, $options) {
  return in_array($value, $options, true) ? $value : $options[0];
}

function cahow_current_page() {
  $pg = isset($_GET['pg']) ? intval($_GET['pg']) : 0;
  return max(1, $pg);
}

function cahow_render_pagination($current, $max) {
  if ($max <= 1) return '';
  $params = $_GET; unset($params['pg']);
  $base = add_query_arg($params, get_permalink());
  $start = max(1, $current - 2); $end = min($max, $current + 2);
  ob_start(); ?>
  <nav class="cahow-pagination" aria-label="Pagination">
    <?php if ($current > 1): ?>
      <a href="<?php echo esc_url(add_query_arg('pg', $current-1, $base)); ?>" rel="prev">Prev</a>
    <?php else: ?>
      <span class="disabled">Prev</span>
    <?php endif; ?>
    <?php for ($i=$start; $i <= $end; $i++): ?>
      <?php if ($i === $current): ?>
        <span class="current"><?php echo $i; ?></span>
      <?php else: ?>
        <a href="<?php echo esc_url(add_query_arg('pg', $i, $base)); ?>"><?php echo $i; ?></a>
      <?php endif; ?>
    <?php endfor; ?>
    <?php if ($current < $max): ?>
      <a href="<?php echo esc_url(add_query_arg('pg', $current+1, $base)); ?>" rel="next">Next</a>
    <?php else: ?>
      <span class="disabled">Next</span>
    <?php endif; ?>
  </nav>
  <?php return ob_get_clean();
}

function cahow_is_image_url($url) {
  return is_string($url) && preg_match('/\.(jpe?g|png|gif|webp|avif|svg)(\?.*)?$/i', $url);
}

function cahow_get_featured_thumb($post_id) {
  $thumb = get_the_post_thumbnail_url($post_id, 'large');
  return $thumb ?: '';
}

function cahow_get_job_thumb($post_id) {
  $thumb = cahow_get_featured_thumb($post_id);
  if ($thumb) return $thumb;
  $json = get_post_meta($post_id, 'attachments', true);
  if ($json) {
    $arr = json_decode($json, true);
    if (is_array($arr)) {
      foreach ($arr as $u) {
        if (cahow_is_image_url($u)) return $u;
      }
    }
  }
  return '';
}

function cahow_get_service_thumb($post_id) {
  $thumb = cahow_get_featured_thumb($post_id);
  if ($thumb) return $thumb;
  $json = get_post_meta($post_id, 'images', true);
  if ($json) {
    $arr = json_decode($json, true);
    if (is_array($arr) && !empty($arr)) {
      foreach ($arr as $u) {
        if (cahow_is_image_url($u)) return $u;
      }
    }
  }
  return '';
}

// Handle bid actions: accept, reject, withdraw
function cahow_handle_bid_actions() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
  if (!isset($_POST['cahow_bid_action']) || !isset($_POST['cahow_bid_action_nonce'])) { return; }
  if (!wp_verify_nonce($_POST['cahow_bid_action_nonce'], 'cahow_bid_action')) { return; }
  $action = sanitize_text_field($_POST['cahow_bid_action']);
  $bid_id = absint($_POST['bid_id'] ?? 0);
  $bid = get_post($bid_id);
  if (!$bid || $bid->post_type !== 'cahow_bid') { return; }
  $job_id = intval(get_post_meta($bid_id, 'job_id', true));
  if (!$job_id) { return; }
  $job = get_post($job_id);
  $user_id = get_current_user_id();
  if (!$user_id) { return; }

  switch ($action) {
    case 'accept':
    case 'reject':
      if ($job && intval($job->post_author) === $user_id) {
        $new = $action === 'accept' ? 'accepted' : 'rejected';
        update_post_meta($bid_id, 'status', $new);
        if ($new === 'accepted') { update_post_meta($job_id, 'status', 'in_progress'); }
        if (function_exists('cahow_send_email_to_user')) {
          $bidder_id = intval($bid->post_author);
          if (function_exists('cahow_user_mail_enabled') ? cahow_user_mail_enabled($bidder_id,'notify_bid_status') : cahow_mail_enabled('notify_bid_status')) {
            $subject = 'Your bid has been ' . $new;
            $body = '<p>Job: ' . esc_html(get_the_title($job)) . '</p><p><a href="' . esc_url(get_permalink($job)) . '">View job</a></p>';
            cahow_send_email_to_user($bidder_id, $subject, $body);
          }
        }
      }
      break;
    case 'withdraw':
      if (intval($bid->post_author) === $user_id) {
        update_post_meta($bid_id, 'status', 'withdrawn');
      }
      break;
  }
}
add_action('init', 'cahow_handle_bid_actions');

// Handle job actions from dashboard: mark complete/cancel/reopen
function cahow_handle_job_actions() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
  if (!isset($_POST['cahow_job_action']) || !isset($_POST['cahow_job_action_nonce'])) { return; }
  if (!wp_verify_nonce($_POST['cahow_job_action_nonce'], 'cahow_job_action')) { return; }
  $action = sanitize_text_field($_POST['cahow_job_action']);
  $job_id = absint($_POST['job_id'] ?? 0);
  $job = get_post($job_id);
  if (!$job || $job->post_type !== 'cahow_job') { return; }
  if (!is_user_logged_in() || get_current_user_id() !== intval($job->post_author)) { return; }
  $newStatus = null;
  if ($action === 'complete') { $newStatus = 'completed'; }
  if ($action === 'cancel') { $newStatus = 'cancelled'; }
  if ($action === 'reopen') { $newStatus = 'open'; }
  if ($newStatus) { update_post_meta($job_id, 'status', $newStatus); }
}
add_action('init', 'cahow_handle_job_actions');

function cahow_shortcode_my_jobs() {
  if (!is_user_logged_in()) { return '<p>Please sign in to view your jobs.</p>'; }
  $uid = get_current_user_id();
  $jobs = get_posts([
    'post_type' => 'cahow_job', 'post_status' => 'publish', 'numberposts' => 50, 'author' => $uid,
    'orderby' => 'date', 'order' => 'DESC'
  ]);
  ob_start(); ?>
  <div class="cahow-list">
    <h2>My Jobs</h2>
    <div class="cahow-cards">
      <?php if ($jobs): foreach($jobs as $j):
        $status = get_post_meta($j->ID, 'status', true) ?: 'open';
        $budget = intval(get_post_meta($j->ID, 'budget', true));
        $bid_ids = get_posts([
          'post_type' => 'cahow_bid', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => -1,
          'meta_query' => [[ 'key' => 'job_id', 'value' => $j->ID, 'compare' => '=' ]]
        ]);
      ?>
      <div class="cahow-card">
        <h3><a href="<?php echo esc_url(get_permalink($j)); ?>"><?php echo esc_html(get_the_title($j)); ?></a></h3>
        <div class="cahow-meta">Status: <?php echo esc_html(ucfirst(str_replace('_',' ', $status))); ?> • Bids: <?php echo intval(count($bid_ids)); ?> • Budget: <?php echo $budget ? '$'.number_format($budget) : 'TBD'; ?></div>
        <form method="post" style="margin-top:.5rem; display:flex; gap:.5rem; flex-wrap:wrap;">
          <?php wp_nonce_field('cahow_job_action', 'cahow_job_action_nonce'); ?>
          <input type="hidden" name="job_id" value="<?php echo esc_attr($j->ID); ?>" />
          <?php if ($status !== 'completed'): ?><button class="cahow-btn" name="cahow_job_action" value="complete" type="submit">Mark Completed</button><?php endif; ?>
          <?php if ($status !== 'cancelled'): ?><button class="cahow-btn cahow-btn-outline" name="cahow_job_action" value="cancel" type="submit">Cancel</button><?php endif; ?>
          <?php if ($status !== 'open'): ?><button class="cahow-btn" name="cahow_job_action" value="reopen" type="submit">Reopen</button><?php endif; ?>
        </form>
      </div>
      <?php endforeach; else: ?><p>No jobs yet. <a href="<?php echo esc_url(site_url('/post-a-job')); ?>">Post your first job</a>.</p><?php endif; ?>
    </div>
  </div>
  <?php return ob_get_clean();
}

function cahow_shortcode_my_bids() {
  if (!is_user_logged_in()) { return '<p>Please sign in to view your bids.</p>'; }
  $uid = get_current_user_id();
  $bids = get_posts([
    'post_type' => 'cahow_bid', 'post_status' => 'publish', 'numberposts' => 50, 'author' => $uid,
    'orderby' => 'date', 'order' => 'DESC'
  ]);
  ob_start(); ?>
  <div class="cahow-list">
    <h2>My Bids</h2>
    <div class="cahow-cards">
      <?php if ($bids): foreach($bids as $b):
        $job_id = intval(get_post_meta($b->ID, 'job_id', true));
        $job = $job_id ? get_post($job_id) : null;
        $amount = intval(get_post_meta($b->ID, 'amount', true));
        $status = get_post_meta($b->ID, 'status', true) ?: 'pending';
      ?>
      <div class="cahow-card">
        <h3><?php echo $job ? '<a href="'.esc_url(get_permalink($job)).'">'.esc_html(get_the_title($job)).'</a>' : 'Job'; ?></h3>
        <div class="cahow-meta">Your bid: $<?php echo number_format($amount); ?> • Status: <?php echo esc_html(ucfirst(str_replace('_',' ', $status))); ?></div>
        <?php if ($status === 'pending'): ?>
        <form method="post" style="margin-top:.5rem;">
          <?php wp_nonce_field('cahow_bid_action', 'cahow_bid_action_nonce'); ?>
          <input type="hidden" name="bid_id" value="<?php echo esc_attr($b->ID); ?>" />
          <button class="cahow-btn cahow-btn-outline" name="cahow_bid_action" value="withdraw" type="submit">Withdraw Bid</button>
        </form>
        <?php endif; ?>
      </div>
      <?php endforeach; else: ?><p>You haven’t placed any bids yet.</p><?php endif; ?>
    </div>
  </div>
  <?php return ob_get_clean();
}

function cahow_shortcode_home() {
  ob_start(); ?>
  <section class="cahow-hero">
    <div class="cahow-container">
      <h1>Turn How Into <span class="cahow-secondary">Now</span></h1>
      <p>Bermuda's best place to match jobs to experts.</p>
      <div class="cahow-actions">
        <a class="cahow-btn cahow-btn-secondary" href="<?php echo esc_url( site_url('/post-a-job') ); ?>">Post a Request</a>
        <a class="cahow-btn cahow-btn-outline" href="<?php echo esc_url( site_url('/jobs') ); ?>">Browse Jobs</a>
      </div>
    </div>
  </section>
  <section class="cahow-section">
    <div class="cahow-container">
      <h2 class="cahow-section-title">Latest Jobs</h2>
      <?php echo do_shortcode('[cahow_jobs limit="6" show_filter="0"]'); ?>
    </div>
  </section>
  <section class="cahow-section">
    <div class="cahow-container">
      <h2 class="cahow-section-title">Featured Experts</h2>
      <?php 
        $featured = get_users([
          'number' => 6,
          'meta_key' => 'cahow_featured',
          'meta_value' => 1,
          'meta_compare' => '=',
          'orderby' => 'meta_value_num',
          'meta_key' => 'cahow_rating',
          'order' => 'DESC'
        ]);
      ?>
      <div class="cahow-cards">
        <?php if ($featured): foreach($featured as $u):
          $title = get_user_meta($u->ID, 'cahow_title', true);
          $rating10 = intval(get_user_meta($u->ID, 'cahow_rating', true));
          $ratingStars = $rating10 ? $rating10/10.0 : 0;
          $reviewCount = intval(get_user_meta($u->ID, 'cahow_review_count', true));
        ?>
          <div class="cahow-card">
            <h3><?php echo esc_html($u->display_name); ?></h3>
            <div class="cahow-meta"><?php echo esc_html($title ?: 'Professional'); ?><?php if ($rating10): ?> • <?php echo number_format($ratingStars,1); ?> ★ (<?php echo $reviewCount; ?>)<?php endif; ?></div>
          </div>
        <?php endforeach; else: ?><p>No featured experts yet.</p><?php endif; ?>
      </div>
    </div>
  </section>
  <?php return ob_get_clean();
}

function cahow_shortcode_jobs($atts = []) {
  $atts = shortcode_atts([
    'limit' => 10,
    'show_filter' => 1,
  ], $atts);

  $s = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
  $cat = isset($_GET['cat']) ? absint($_GET['cat']) : 0;
  $price = isset($_GET['price']) ? sanitize_text_field($_GET['price']) : 'all'; // e.g., 0-100,100-500,10000-999999
  $time = isset($_GET['time']) ? sanitize_text_field($_GET['time']) : 'all'; // today|week|month|all
  $urgent = isset($_GET['urgent']) ? (int) $_GET['urgent'] : 0;

  $perPage = intval($atts['limit']);
  $page = cahow_current_page();
  $args = [
    'post_type' => 'cahow_job',
    'posts_per_page' => $perPage,
    'paged' => $page,
    's' => $s,
  ];
  if ($cat) {
    $args['tax_query'] = [[
      'taxonomy' => 'cahow_category',
      'field' => 'term_id',
      'terms' => $cat,
    ]];
  }
  // Price range
  $meta_query = [];
  if ($price && $price !== 'all' && preg_match('/^(\d+)-(\d+)$/', $price, $m)) {
    $min = intval($m[1]); $max = intval($m[2]);
    $meta_query[] = [ 'key' => 'budget', 'value' => [$min, $max], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ];
  }
  if ($urgent) {
    $meta_query[] = [ 'key' => 'urgent', 'value' => 1, 'compare' => '=' ];
  }
  if (!empty($meta_query)) { $args['meta_query'] = $meta_query; }

  // Timeframe
  if ($time && $time !== 'all') {
    $after = null;
    if ($time === 'today') { $after = '1 day ago'; }
    elseif ($time === 'week') { $after = '1 week ago'; }
    elseif ($time === 'month') { $after = '1 month ago'; }
    if ($after) { $args['date_query'] = [ [ 'after' => $after ] ]; }
  }

  // Sorting
  $sort = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'recent';
  if ($sort === 'budget-high') { $args['meta_key'] = 'budget'; $args['orderby'] = 'meta_value_num'; $args['order'] = 'DESC'; }
  elseif ($sort === 'budget-low') { $args['meta_key'] = 'budget'; $args['orderby'] = 'meta_value_num'; $args['order'] = 'ASC'; }
  elseif ($sort === 'urgent') { $args['meta_key'] = 'urgent'; $args['orderby'] = [ 'meta_value_num' => 'DESC', 'date' => 'DESC' ]; }
  else { $args['orderby'] = 'date'; $args['order'] = 'DESC'; }

  $q = new WP_Query($args);

  ob_start(); ?>
  <div class="cahow-list">
    <?php if (intval($atts['show_filter'])): ?>
    <form class="cahow-filter" method="get">
      <input type="text" name="q" value="<?php echo esc_attr($s); ?>" placeholder="Search jobs..." />
      <?php
        wp_dropdown_categories([
          'show_option_all' => __('All Categories', 'cahow'),
          'taxonomy' => 'cahow_category',
          'name' => 'cat',
          'orderby' => 'name',
          'selected' => $cat,
          'hierarchical' => true,
          'hide_empty' => false,
          'value_field' => 'term_id',
        ]);
      ?>
      <select name="price">
        <option value="all" <?php selected($price,'all'); ?>>Any Budget</option>
        <option value="0-100" <?php selected($price,'0-100'); ?>>Under $100</option>
        <option value="100-500" <?php selected($price,'100-500'); ?>>$100 - $500</option>
        <option value="500-1000" <?php selected($price,'500-1000'); ?>>$500 - $1,000</option>
        <option value="1000-2500" <?php selected($price,'1000-2500'); ?>>$1,000 - $2,500</option>
        <option value="2500-5000" <?php selected($price,'2500-5000'); ?>>$2,500 - $5,000</option>
        <option value="5000-10000" <?php selected($price,'5000-10000'); ?>>$5,000 - $10,000</option>
        <option value="10000-999999" <?php selected($price,'10000-999999'); ?>>$10,000+</option>
      </select>
      <select name="time">
        <option value="all" <?php selected($time,'all'); ?>>Any Time</option>
        <option value="today" <?php selected($time,'today'); ?>>Today</option>
        <option value="week" <?php selected($time,'week'); ?>>This Week</option>
        <option value="month" <?php selected($time,'month'); ?>>This Month</option>
      </select>
      <label class="cahow-checkbox"><input type="checkbox" name="urgent" value="1" <?php checked($urgent,1); ?> /> Urgent Only</label>
      <select name="pp">
        <?php foreach ([12,24,48] as $pp): ?>
          <option value="<?php echo $pp; ?>" <?php selected($perPage,$pp); ?>><?php echo $pp; ?>/page</option>
        <?php endforeach; ?>
      </select>
      <select name="sort">
        <option value="recent" <?php selected($sort,'recent'); ?>>Most Recent</option>
        <option value="budget-high" <?php selected($sort,'budget-high'); ?>>Budget: High to Low</option>
        <option value="budget-low" <?php selected($sort,'budget-low'); ?>>Budget: Low to High</option>
        <option value="urgent" <?php selected($sort,'urgent'); ?>>Urgent First</option>
      </select>
      <button class="cahow-btn" type="submit">Search</button>
    </form>
    <?php endif; ?>

    <div class="cahow-cards">
      <div class="cahow-meta" style="grid-column: 1 / -1; margin-bottom:.25rem;">Results: <?php echo intval($q->found_posts); ?></div>
      <?php if ($q->have_posts()): while($q->have_posts()): $q->the_post();
        $budget = intval(get_post_meta(get_the_ID(), 'budget', true));
        $location = get_post_meta(get_the_ID(), 'location', true);
      ?>
        <?php 
          $bid_count = get_posts([
            'post_type' => 'cahow_bid', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => -1,
            'meta_query' => [[ 'key' => 'job_id', 'value' => get_the_ID(), 'compare' => '=' ]]
          ]);
          $is_urgent = (bool) get_post_meta(get_the_ID(), 'urgent', true);
        ?>
        <?php $icon=''; $terms = get_the_terms(get_the_ID(), 'cahow_category'); if ($terms && !is_wp_error($terms)) { $icon = get_term_meta($terms[0]->term_id,'cahow_icon',true); } $isFav = is_user_logged_in() && function_exists('cahow_is_favorited') ? cahow_is_favorited(get_current_user_id(),'job', get_the_ID()) : false; $thumb = cahow_get_job_thumb(get_the_ID()); ?>
        <a class="cahow-card" href="<?php the_permalink(); ?>">
          <?php if ($thumb): ?><div class="cahow-card-thumb"><img src="<?php echo esc_url($thumb); ?>" alt="" /></div><?php endif; ?>
          <h3><?php echo $icon ? esc_html($icon).' ' : ''; the_title(); ?></h3>
          <p class="cahow-muted"><?php echo wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 24); ?></p>
          <div class="cahow-meta">
            <span>Budget: <?php echo $budget ? ('$' . number_format($budget)) : 'TBD'; ?></span>
            <?php if ($location): ?><span>• <?php echo esc_html($location); ?></span><?php endif; ?>
            <span>• <?php echo intval($bid_count) ? intval(count($bid_count)) : 0; ?> bids</span>
            <?php if ($is_urgent): ?><span class="cahow-badge-urgent">URGENT</span><?php endif; ?>
          </div>
          <div class="cahow-actions-row">
            <span class="cahow-chip primary">Job</span>
            <?php if ($isFav): ?><span class="cahow-chip success">Saved</span><?php endif; ?>
            <span><?php echo do_shortcode('[cahow_favorite_button type="job" id="'.get_the_ID().'" label_add="Save" label_remove="Saved"]'); ?></span>
          </div>
        </a>
      <?php endwhile; else: ?>
        <p>No jobs found.</p>
      <?php endif; wp_reset_postdata(); ?>
    </div>
    <?php echo cahow_render_pagination($page, intval($q->max_num_pages)); ?>
  </div>
  <?php return ob_get_clean();
}

function cahow_handle_post_job_submit() {
  if (!is_user_logged_in()) { return [false, 'Please sign in to post a job.']; }
  if (!isset($_POST['cahow_post_job_nonce']) || !wp_verify_nonce($_POST['cahow_post_job_nonce'], 'cahow_post_job')) {
    return [false, 'Invalid request.'];
  }

  $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
  $description = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));
  $category_id = absint($_POST['category_id'] ?? 0);
  $budget = max(0, intval($_POST['budget'] ?? 0));
  $budget_type = cahow_esc_select(sanitize_text_field($_POST['budget_type'] ?? 'fixed'), ['fixed','hourly']);
  $duration = sanitize_text_field($_POST['duration'] ?? '');
  $experience = cahow_esc_select(sanitize_text_field($_POST['experience_level'] ?? 'intermediate'), ['entry','intermediate','expert']);
  $location = sanitize_text_field($_POST['location'] ?? '');
  $remote = isset($_POST['remote']) ? 1 : 0;
  $urgent = isset($_POST['urgent']) ? 1 : 0;

  if (!$title || !$description) {
    return [false, 'Please fill in required fields.'];
  }

  $post_id = wp_insert_post([
    'post_type' => 'cahow_job',
    'post_status' => 'publish',
    'post_title' => $title,
    'post_content' => $description,
    'post_author' => get_current_user_id(),
  ], true);

  if (is_wp_error($post_id)) {
    return [false, 'Failed to create job.'];
  }

  if ($category_id) {
    wp_set_object_terms($post_id, [$category_id], 'cahow_category');
  }

  update_post_meta($post_id, 'budget', $budget);
  update_post_meta($post_id, 'budget_type', $budget_type);
  update_post_meta($post_id, 'duration', $duration);
  update_post_meta($post_id, 'experience_level', $experience);
  update_post_meta($post_id, 'location', $location);
  update_post_meta($post_id, 'remote', $remote);
  update_post_meta($post_id, 'urgent', $urgent);
  update_post_meta($post_id, 'status', 'open');

  // Handle file uploads (optional attachments)
  $uploaded_urls = [];
  if (!empty($_FILES['attachments']) && !empty($_FILES['attachments']['name']) && is_array($_FILES['attachments']['name'])) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $files = $_FILES['attachments'];
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
      if (!isset($files['name'][$i]) || $files['error'][$i] !== UPLOAD_ERR_OK) { continue; }
      $file = [
        'name' => $files['name'][$i],
        'type' => $files['type'][$i],
        'tmp_name' => $files['tmp_name'][$i],
        'error' => $files['error'][$i],
        'size' => $files['size'][$i],
      ];
      $overrides = [ 'test_form' => false ];
      $movefile = wp_handle_upload($file, $overrides);
      if ($movefile && !isset($movefile['error'])) {
        $uploaded_urls[] = $movefile['url'];
      }
    }
  }
  if (!empty($uploaded_urls)) {
    update_post_meta($post_id, 'attachments', wp_json_encode($uploaded_urls));
  }

  return [true, $post_id];
}

function cahow_shortcode_post_job() {
  $message = '';
  $success = false;
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cahow_post_job_nonce'])) {
    list($ok, $result) = cahow_handle_post_job_submit();
    $success = $ok;
    $message = is_string($result) ? $result : '';
    if ($ok && is_int($result)) {
      wp_safe_redirect(get_permalink($result));
      exit;
    }
  }

  ob_start(); ?>
  <div class="cahow-form">
    <?php if ($message): ?><div class="cahow-alert <?php echo $success ? 'ok' : 'err'; ?>"><?php echo esc_html($message); ?></div><?php endif; ?>
    <?php if (!is_user_logged_in()): ?>
      <p>Please <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">sign in</a> to post a job.</p>
    <?php else: ?>
    <form method="post" enctype="multipart/form-data">
      <?php wp_nonce_field('cahow_post_job', 'cahow_post_job_nonce'); ?>
      <label>Title *<input type="text" name="title" required /></label>
      <label>Description *<textarea name="description" rows="6" required></textarea></label>
      <label>Category
        <?php wp_dropdown_categories([
          'taxonomy' => 'cahow_category', 'name' => 'category_id', 'hide_empty' => false, 'show_option_none' => __('— Select —','cahow')
        ]); ?>
      </label>
      <div class="cahow-grid">
        <label>Budget ($)<input type="number" name="budget" min="0" step="1" /></label>
        <label>Type
          <select name="budget_type">
            <option value="fixed">Fixed</option>
            <option value="hourly">Hourly</option>
          </select>
        </label>
      </div>
      <div class="cahow-grid">
        <label>Duration<input type="text" name="duration" placeholder="e.g. 2-3 weeks" /></label>
        <label>Experience
          <select name="experience_level">
            <option value="entry">Entry</option>
            <option value="intermediate" selected>Intermediate</option>
            <option value="expert">Expert</option>
          </select>
        </label>
      </div>
      <div class="cahow-grid">
        <label>Location<input type="text" name="location" /></label>
        <label class="cahow-checkbox"><input type="checkbox" name="remote" value="1" checked /> Remote OK</label>
      </div>
      <label class="cahow-checkbox"><input type="checkbox" name="urgent" value="1" /> Mark as URGENT</label>
      <label>Attachments <input type="file" name="attachments[]" multiple /></label>
      <button class="cahow-btn cahow-btn-secondary" type="submit">Post Job</button>
    </form>
    <?php endif; ?>
  </div>
  <?php return ob_get_clean();
}

function cahow_render_job_detail($job_id) {
  $post = get_post($job_id);
  if (!$post || $post->post_type !== 'cahow_job') { return '<p>Job not found.</p>'; }

  $budget = intval(get_post_meta($job_id, 'budget', true));
  $budget_type = get_post_meta($job_id, 'budget_type', true) ?: 'fixed';
  $duration = get_post_meta($job_id, 'duration', true);
  $experience = get_post_meta($job_id, 'experience_level', true);
  $location = get_post_meta($job_id, 'location', true);
  $remote = (bool) get_post_meta($job_id, 'remote', true);
  $urgent = (bool) get_post_meta($job_id, 'urgent', true);
  $status = get_post_meta($job_id, 'status', true) ?: 'open';
  $attachments_json = get_post_meta($job_id, 'attachments', true);
  $attachments = $attachments_json ? json_decode($attachments_json, true) : [];
  $terms = get_the_terms($job_id, 'cahow_category');
  $catIcon = '';$catName='';
  if ($terms && !is_wp_error($terms)) { $catName = $terms[0]->name; $catIcon = get_term_meta($terms[0]->term_id,'cahow_icon',true); }

  // Bids
  $bids = get_posts([
    'post_type' => 'cahow_bid',
    'post_status' => 'publish',
    'posts_per_page' => 50,
    'meta_query' => [[ 'key' => 'job_id', 'value' => $job_id, 'compare' => '=' ]]
  ]);

  ob_start(); ?>
  <article class="cahow-job">
    <header>
      <h1><?php echo esc_html(get_the_title($post)); ?></h1>
      <div class="cahow-meta">
        <span>Budget: <?php echo $budget ? ('$' . number_format($budget)) : 'TBD'; ?><?php echo $budget_type === 'hourly' ? '/hr' : ''; ?></span>
        <?php if ($duration): ?><span>• <?php echo esc_html($duration); ?></span><?php endif; ?>
        <?php if ($location): ?><span>• <?php echo esc_html($location); ?><?php echo $remote ? ' (Remote)' : ''; ?></span><?php endif; ?>
        <?php if ($urgent): ?><span class="cahow-badge-urgent">URGENT</span><?php endif; ?>
      </div>
      <div class="cahow-meta" style="margin-top:.35rem;">
        <?php if ($catName): ?><span class="cahow-chip"><?php echo $catIcon ? esc_html($catIcon).' ' : ''; echo esc_html($catName); ?></span><?php endif; ?>
        <?php if ($experience): ?><span class="cahow-chip primary"><?php echo esc_html(ucfirst($experience)); ?></span><?php endif; ?>
        <span class="cahow-chip <?php echo $status==='completed' ? 'success' : 'primary'; ?>">Status: <?php echo esc_html(ucfirst(str_replace('_',' ',$status))); ?></span>
        <?php if ($remote): ?><span class="cahow-chip secondary">Remote</span><?php endif; ?>
      </div>
    </header>
    <div class="cahow-content"><?php echo wpautop(wp_kses_post($post->post_content)); ?></div>
    <?php if (!empty($attachments) && is_array($attachments)): ?>
      <div class="cahow-section">
        <h4>Attachments</h4>
        <ul>
          <?php foreach ($attachments as $url): ?>
            <li><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Download</a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <section class="cahow-section">
      <h3>Bids (<?php echo count($bids); ?>)</h3>
      <?php if ($bids): ?>
      <ul class="cahow-bids">
        <?php foreach ($bids as $bid):
          $amount = intval(get_post_meta($bid->ID, 'amount', true));
          $cover = get_post_meta($bid->ID, 'cover_letter', true);
          $author = get_userdata($bid->post_author);
          $status = get_post_meta($bid->ID, 'status', true) ?: 'pending';
          $is_owner = is_user_logged_in() && get_current_user_id() === intval($post->post_author);
          $is_bidder = is_user_logged_in() && get_current_user_id() === intval($bid->post_author);
        ?>
          <li class="cahow-bid">
            <div>
              <strong><?php echo esc_html($author ? $author->display_name : 'Freelancer'); ?></strong>
              <div class="cahow-muted"><?php echo esc_html(get_the_date('', $bid)); ?></div>
            </div>
            <div class="cahow-right">
              <div class="cahow-amount">$<?php echo number_format($amount); ?></div>
              <div class="cahow-cover"><?php echo esc_html($cover); ?></div>
              <div class="cahow-meta">Status: <?php echo esc_html(ucfirst(str_replace('_',' ', $status))); ?></div>
              <?php if ($status === 'pending'): ?>
                <?php if ($is_owner): ?>
                  <form method="post" style="margin-top:.5rem; display:flex; gap:.5rem;">
                    <?php wp_nonce_field('cahow_bid_action', 'cahow_bid_action_nonce'); ?>
                    <input type="hidden" name="bid_id" value="<?php echo esc_attr($bid->ID); ?>" />
                    <button class="cahow-btn" name="cahow_bid_action" value="accept" type="submit">Accept</button>
                    <button class="cahow-btn cahow-btn-outline" name="cahow_bid_action" value="reject" type="submit">Reject</button>
                  </form>
                <?php elseif ($is_bidder): ?>
                  <form method="post" style="margin-top:.5rem;">
                    <?php wp_nonce_field('cahow_bid_action', 'cahow_bid_action_nonce'); ?>
                    <input type="hidden" name="bid_id" value="<?php echo esc_attr($bid->ID); ?>" />
                    <button class="cahow-btn cahow-btn-outline" name="cahow_bid_action" value="withdraw" type="submit">Withdraw</button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?><p>No bids yet.</p><?php endif; ?>
    </section>

    <section class="cahow-section">
      <h3>Submit a Bid</h3>
      <?php echo cahow_render_bid_form($job_id); ?>
    </section>

    <section class="cahow-section">
      <h3>Contact Owner</h3>
      <?php echo do_shortcode('[cahow_contact_owner type="job" id="' . intval($job_id) . '"]'); ?>
      <div style="margin-top:.5rem;">
        <?php echo do_shortcode('[cahow_favorite_button type="job" id="' . intval($job_id) . '"]'); ?>
      </div>
    </section>

    <section class="cahow-section">
      <h3>Report Listing</h3>
      <?php echo do_shortcode('[cahow_report_form type="job" id="' . intval($job_id) . '"]'); ?>
    </section>

    <section class="cahow-section">
      <h3>Write a Review</h3>
      <?php echo do_shortcode('[cahow_review_form to="' . intval($post->post_author) . '"]'); ?>
      <div class="cahow-reviews">
        <?php echo do_shortcode('[cahow_user_reviews user_id="' . intval($post->post_author) . '" limit="5"]'); ?>
      </div>
    </section>
  </article>
  <?php return ob_get_clean();
}

function cahow_handle_bid_submit($job_id) {
  if (!is_user_logged_in()) { return [false, 'Please sign in to bid.']; }
  if (!isset($_POST['cahow_bid_nonce']) || !wp_verify_nonce($_POST['cahow_bid_nonce'], 'cahow_bid_' . $job_id)) {
    return [false, 'Invalid request.'];
  }
  $amount = max(0, intval($_POST['amount'] ?? 0));
  $cover = sanitize_textarea_field(wp_unslash($_POST['cover_letter'] ?? ''));
  if ($amount <= 0 || !$cover) { return [false, 'Amount and message are required.']; }

  $bid_id = wp_insert_post([
    'post_type' => 'cahow_bid',
    'post_status' => 'publish',
    'post_title' => 'Bid - ' . $job_id . ' - ' . wp_get_current_user()->display_name,
    'post_content' => '',
    'post_author' => get_current_user_id(),
  ], true);
  if (is_wp_error($bid_id)) { return [false, 'Failed to submit bid.']; }

  update_post_meta($bid_id, 'job_id', $job_id);
  update_post_meta($bid_id, 'amount', $amount);
  update_post_meta($bid_id, 'cover_letter', $cover);
  update_post_meta($bid_id, 'status', 'pending');
  // Notify job owner
  if (function_exists('cahow_mail_enabled') && function_exists('cahow_send_email_to_user') && cahow_mail_enabled('notify_new_bid')) {
    $job = get_post($job_id);
    if ($job) {
      $owner_id = intval($job->post_author);
      $amountFmt = '$' . number_format($amount);
      $subject = 'New bid on your job: ' . get_the_title($job);
      $body = "A new bid of {$amountFmt} was submitted.\n\nView job: " . get_permalink($job);
      cahow_send_email_to_user($owner_id, $subject, $body);
    }
  }
  return [true, $bid_id];
}

function cahow_render_bid_form($job_id) {
  $message = '';
  $ok = false;
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cahow_bid_for']) && intval($_POST['cahow_bid_for']) === intval($job_id)) {
    list($ok, $result) = cahow_handle_bid_submit($job_id);
    $message = is_string($result) ? $result : '';
  }
  ob_start(); ?>
  <div class="cahow-form">
    <?php if ($message): ?><div class="cahow-alert <?php echo $ok ? 'ok' : 'err'; ?>"><?php echo esc_html($message); ?></div><?php endif; ?>
    <?php if (!is_user_logged_in()): ?>
      <p>Please <a href="<?php echo esc_url(wp_login_url(get_permalink($job_id))); ?>">sign in</a> to bid.</p>
    <?php else: ?>
    <form method="post">
      <?php wp_nonce_field('cahow_bid_' . $job_id, 'cahow_bid_nonce'); ?>
      <input type="hidden" name="cahow_bid_for" value="<?php echo esc_attr($job_id); ?>" />
      <div class="cahow-grid">
        <label>Your Bid ($) *<input type="number" name="amount" min="1" step="1" required /></label>
      </div>
      <label>Message *<textarea name="cover_letter" rows="4" required placeholder="Explain why you're the best fit..."></textarea></label>
      <button class="cahow-btn" type="submit">Submit Bid</button>
    </form>
    <?php endif; ?>
  </div>
  <?php return ob_get_clean();
}

function cahow_shortcode_freelancers() {
  $q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
  $price = isset($_GET['price']) ? sanitize_text_field($_GET['price']) : 'all';
  $rating = isset($_GET['rating']) ? sanitize_text_field($_GET['rating']) : 'all';
  $verified = isset($_GET['verified']) ? (int) $_GET['verified'] : 0;

  $meta_query = [];
  if ($price && $price !== 'all' && preg_match('/^(\d+)(\+|-(\d+))?$/', $price, $m)) {
    $min = intval($m[1]);
    $max = isset($m[3]) ? intval($m[3]) : null;
    if ($max) { $meta_query[] = [ 'key' => 'cahow_hourly_rate', 'value' => [$min, $max], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ]; }
    else { $meta_query[] = [ 'key' => 'cahow_hourly_rate', 'value' => $min, 'type' => 'NUMERIC', 'compare' => '>=' ]; }
  }
  if ($verified) { $meta_query[] = [ 'key' => 'cahow_verified', 'value' => 1, 'compare' => '=' ]; }
  if ($rating && $rating !== 'all') { $meta_query[] = [ 'key' => 'cahow_rating', 'value' => intval(floatval($rating) * 10), 'type' => 'NUMERIC', 'compare' => '>=' ]; }

  $perPage = 12; $page = cahow_current_page();
  $args = [
    'role__in' => ['cahow_freelancer', 'author', 'contributor', 'subscriber'],
    'number' => $perPage,
    'offset' => ($page - 1) * $perPage,
    'orderby' => 'meta_value_num',
    'meta_key' => 'cahow_rating',
    'order' => 'DESC',
    'meta_query' => $meta_query,
    'count_total' => true,
  ];
  if ($q) { $args['search'] = '*' . esc_attr($q) . '*'; $args['search_columns'] = ['user_login','user_nicename','display_name']; }

  $sort = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'rating';
  if ($sort === 'reviews') { $args['meta_key'] = 'cahow_review_count'; }
  elseif ($sort === 'recent') { $args['orderby'] = 'registered'; unset($args['meta_key']); }
  else { $args['meta_key'] = 'cahow_rating'; }
  $user_query = new WP_User_Query($args);
  $users = $user_query->get_results();
  $total = intval($user_query->get_total());
  $maxPages = $perPage > 0 ? intval(ceil($total / $perPage)) : 1;

  ob_start(); ?>
  <form class="cahow-filter" method="get" style="margin:1rem 0;">
    <input type="text" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Search experts..." />
    <select name="price">
      <option value="all" <?php selected($price,'all'); ?>>Any Budget</option>
      <option value="0-50" <?php selected($price,'0-50'); ?>>$0 - $50/hr</option>
      <option value="50-100" <?php selected($price,'50-100'); ?>>$50 - $100/hr</option>
      <option value="100-200" <?php selected($price,'100-200'); ?>>$100 - $200/hr</option>
      <option value="200+" <?php selected($price,'200+'); ?>>$200+/hr</option>
    </select>
    <select name="rating">
      <option value="all" <?php selected($rating,'all'); ?>>Any Rating</option>
      <option value="4.5" <?php selected($rating,'4.5'); ?>>4.5+</option>
      <option value="4.0" <?php selected($rating,'4.0'); ?>>4.0+</option>
      <option value="3.5" <?php selected($rating,'3.5'); ?>>3.5+</option>
      <option value="3.0" <?php selected($rating,'3.0'); ?>>3.0+</option>
    </select>
    <label class="cahow-checkbox"><input type="checkbox" name="verified" value="1" <?php checked($verified,1); ?> /> Verified Only</label>
    <select name="sort">
      <option value="rating" <?php selected($sort,'rating'); ?>>Highest Rated</option>
      <option value="reviews" <?php selected($sort,'reviews'); ?>>Most Reviews</option>
      <option value="recent" <?php selected($sort,'recent'); ?>>Recently Registered</option>
    </select>
    <select name="pp">
      <?php foreach ([12,24,48] as $pp): ?>
        <option value="<?php echo $pp; ?>" <?php selected($perPage,$pp); ?>><?php echo $pp; ?>/page</option>
      <?php endforeach; ?>
    </select>
    <button class="cahow-btn" type="submit">Filter</button>
  </form>

  <div class="cahow-cards">
    <div class="cahow-meta" style="grid-column: 1 / -1; margin-bottom:.25rem;">Results: <?php echo intval($total); ?></div>
    <?php if ($users): foreach($users as $u):
      $title = get_user_meta($u->ID, 'cahow_title', true);
      $bio = get_user_meta($u->ID, 'cahow_bio', true);
      $loc = get_user_meta($u->ID, 'cahow_location', true);
      $rate = intval(get_user_meta($u->ID, 'cahow_hourly_rate', true));
      $vrf = (int) get_user_meta($u->ID, 'cahow_verified', true);
      $rating10 = intval(get_user_meta($u->ID, 'cahow_rating', true));
      $ratingStars = $rating10 ? $rating10 / 10.0 : 0;
      $reviewCount = intval(get_user_meta($u->ID, 'cahow_review_count', true));
    ?>
    <div class="cahow-card">
      <h3><?php echo esc_html($u->display_name); ?><?php if ($vrf): ?> <span class="cahow-badge-verified">✓ Verified</span><?php endif; ?></h3>
      <p class="cahow-muted"><?php echo esc_html($title ?: 'Professional'); ?></p>
      <?php if ($rating10): ?><div class="cahow-meta">Rating: <?php echo number_format($ratingStars,1); ?> ★ (<?php echo $reviewCount; ?>)</div><?php endif; ?>
      <p><?php echo esc_html($bio ?: 'No bio yet'); ?></p>
      <div class="cahow-meta">
        <?php if ($loc): ?><span><?php echo esc_html($loc); ?></span><?php endif; ?>
        <?php if ($rate): ?><span>• $<?php echo number_format($rate); ?>/hr</span><?php endif; ?>
      </div>
      <?php $isFavUser = is_user_logged_in() && function_exists('cahow_is_favorited') ? cahow_is_favorited(get_current_user_id(),'user', $u->ID) : false; ?>
      <div class="cahow-actions-row">
        <a class="cahow-btn cahow-btn-outline" href="<?php echo esc_url(add_query_arg('with', $u->ID, site_url('/messages'))); ?>">Contact</a>
        <?php if ($isFavUser): ?><span class="cahow-chip success">Saved</span><?php endif; ?>
        <span><?php echo do_shortcode('[cahow_favorite_button type="user" id="'.$u->ID.'" label_add="Save" label_remove="Saved"]'); ?></span>
      </div>
    </div>
    <?php endforeach; else: ?><p>No experts found.</p><?php endif; ?>
  </div>
  <?php echo cahow_render_pagination($page, $maxPages); ?>
  <?php return ob_get_clean();
}

function cahow_shortcode_profile() {
  if (!is_user_logged_in()) {
    return '<p>Please <a href="' . esc_url(wp_login_url(get_permalink())) . '">sign in</a> to manage your profile.</p>';
  }
  $u = wp_get_current_user();
  $message = '';
  $ok = false;
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cahow_profile_nonce']) && wp_verify_nonce($_POST['cahow_profile_nonce'], 'cahow_profile')) {
    update_user_meta($u->ID, 'cahow_title', sanitize_text_field($_POST['cahow_title'] ?? ''));
    update_user_meta($u->ID, 'cahow_bio', sanitize_textarea_field($_POST['cahow_bio'] ?? ''));
    update_user_meta($u->ID, 'cahow_location', sanitize_text_field($_POST['cahow_location'] ?? ''));
    update_user_meta($u->ID, 'cahow_hourly_rate', max(0, intval($_POST['cahow_hourly_rate'] ?? 0)));
    $ok = true; $message = 'Profile updated';
  }
  $title = get_user_meta($u->ID, 'cahow_title', true);
  $bio = get_user_meta($u->ID, 'cahow_bio', true);
  $loc = get_user_meta($u->ID, 'cahow_location', true);
  $rate = intval(get_user_meta($u->ID, 'cahow_hourly_rate', true));

  ob_start(); ?>
  <div class="cahow-form">
    <?php if ($message): ?><div class="cahow-alert <?php echo $ok ? 'ok' : 'err'; ?>"><?php echo esc_html($message); ?></div><?php endif; ?>
    <form method="post">
      <?php wp_nonce_field('cahow_profile', 'cahow_profile_nonce'); ?>
      <div class="cahow-grid">
        <label>Full Name<input type="text" value="<?php echo esc_attr($u->display_name); ?>" disabled /></label>
        <label>Email<input type="email" value="<?php echo esc_attr($u->user_email); ?>" disabled /></label>
      </div>
      <label>Title<input name="cahow_title" type="text" value="<?php echo esc_attr($title); ?>" /></label>
      <label>Bio<textarea name="cahow_bio" rows="5"><?php echo esc_textarea($bio); ?></textarea></label>
      <div class="cahow-grid">
        <label>Location<input name="cahow_location" type="text" value="<?php echo esc_attr($loc); ?>" /></label>
        <label>Hourly Rate ($)<input name="cahow_hourly_rate" type="number" min="0" step="1" value="<?php echo esc_attr($rate); ?>" /></label>
      </div>
      <button class="cahow-btn" type="submit">Save</button>
    </form>
  </div>
  <?php return ob_get_clean();
}

// Service owner actions (activate/deactivate)
function cahow_handle_service_actions() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
  if (!isset($_POST['cahow_service_action']) || !isset($_POST['cahow_service_action_nonce'])) { return; }
  if (!wp_verify_nonce($_POST['cahow_service_action_nonce'], 'cahow_service_action')) { return; }
  $action = sanitize_text_field($_POST['cahow_service_action']);
  $sid = absint($_POST['service_id'] ?? 0);
  $p = get_post($sid);
  if (!$p || $p->post_type !== 'cahow_service') { return; }
  if (!is_user_logged_in() || get_current_user_id() !== intval($p->post_author)) { return; }
  if ($action === 'deactivate') { update_post_meta($sid, 'active', 0); }
  if ($action === 'activate') { update_post_meta($sid, 'active', 1); }
}
add_action('init', 'cahow_handle_service_actions');

function cahow_shortcode_my_services() {
  if (!is_user_logged_in()) return '<p>Please sign in to view your services.</p>';
  $uid = get_current_user_id();
  $services = get_posts([
    'post_type' => 'cahow_service', 'post_status' => 'publish', 'numberposts' => 50, 'author' => $uid,
    'orderby' => 'date', 'order' => 'DESC'
  ]);
  ob_start(); ?>
  <div class="cahow-list">
    <h2>My Services</h2>
    <div class="cahow-cards">
      <?php if ($services): foreach ($services as $s):
        $price = intval(get_post_meta($s->ID,'price',true));
        $active = (bool) get_post_meta($s->ID,'active',true);
        $thumb = cahow_get_service_thumb($s->ID);
      ?>
      <div class="cahow-card">
        <?php if ($thumb): ?><div class="cahow-card-thumb"><img src="<?php echo esc_url($thumb); ?>" alt="" /></div><?php endif; ?>
        <h3><a href="<?php echo esc_url(get_permalink($s)); ?>"><?php echo esc_html(get_the_title($s)); ?></a></h3>
        <div class="cahow-meta">Price: <?php echo $price ? '$'.number_format($price) : 'Ask'; ?> • Status: <?php echo $active ? 'Active' : 'Inactive'; ?></div>
        <form method="post" style="margin-top:.5rem; display:flex; gap:.5rem;">
          <?php wp_nonce_field('cahow_service_action', 'cahow_service_action_nonce'); ?>
          <input type="hidden" name="service_id" value="<?php echo esc_attr($s->ID); ?>" />
          <?php if ($active): ?>
            <button class="cahow-btn cahow-btn-outline" name="cahow_service_action" value="deactivate" type="submit">Deactivate</button>
          <?php else: ?>
            <button class="cahow-btn" name="cahow_service_action" value="activate" type="submit">Activate</button>
          <?php endif; ?>
          <a class="cahow-btn cahow-btn-outline" href="<?php echo esc_url(get_edit_post_link($s->ID)); ?>">Edit</a>
        </form>
      </div>
      <?php endforeach; else: ?><p>No services yet. <a href="<?php echo esc_url(site_url('/list-a-service')); ?>">Create your first service</a>.</p><?php endif; ?>
    </div>
  </div>
  <?php return ob_get_clean();
}

function cahow_shortcode_services($atts = []) {
  $atts = shortcode_atts(['limit' => 12], $atts);
  $s = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
  $cat = isset($_GET['cat']) ? absint($_GET['cat']) : 0;
  $price = isset($_GET['price']) ? sanitize_text_field($_GET['price']) : 'all';
  $type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'all';

  $perPage = intval($atts['limit']);
  $page = cahow_current_page();
  $args = [ 'post_type' => 'cahow_service', 'posts_per_page' => $perPage, 'paged' => $page, 's' => $s ];
  if ($cat) {
    $args['tax_query'] = [[ 'taxonomy' => 'cahow_category', 'field' => 'term_id', 'terms' => $cat ]];
  }
  $meta_query = [];
  if ($type !== 'all') { $meta_query[] = [ 'key' => 'price_type', 'value' => $type, 'compare' => '=' ]; }
  if ($price && $price !== 'all' && preg_match('/^(\d+)-(\d+)$/', $price, $m)) {
    $meta_query[] = [ 'key' => 'price', 'value' => [intval($m[1]), intval($m[2])], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ];
  }
  if (!empty($meta_query)) { $args['meta_query'] = $meta_query; }
  $sort = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'recent';
  if ($sort === 'price-high') { $args['meta_key'] = 'price'; $args['orderby'] = 'meta_value_num'; $args['order'] = 'DESC'; }
  elseif ($sort === 'price-low') { $args['meta_key'] = 'price'; $args['orderby'] = 'meta_value_num'; $args['order'] = 'ASC'; }
  else { $args['orderby'] = 'date'; $args['order'] = 'DESC'; }
  $q = new WP_Query($args);

  ob_start(); ?>
  <form class="cahow-filter" method="get">
    <input type="text" name="q" value="<?php echo esc_attr($s); ?>" placeholder="Search services..." />
    <?php wp_dropdown_categories(['show_option_all'=>__('All Categories','cahow'),'taxonomy'=>'cahow_category','name'=>'cat','selected'=>$cat,'hide_empty'=>false]); ?>
    <select name="type">
      <option value="all" <?php selected($type,'all'); ?>>Any Type</option>
      <option value="fixed" <?php selected($type,'fixed'); ?>>Fixed</option>
      <option value="hourly" <?php selected($type,'hourly'); ?>>Hourly</option>
    </select>
    <select name="price">
      <option value="all" <?php selected($price,'all'); ?>>Any Price</option>
      <option value="0-250" <?php selected($price,'0-250'); ?>>$0 - $250</option>
      <option value="250-1000" <?php selected($price,'250-1000'); ?>>$250 - $1,000</option>
      <option value="1000-5000" <?php selected($price,'1000-5000'); ?>>$1,000 - $5,000</option>
      <option value="5000-20000" <?php selected($price,'5000-20000'); ?>>$5,000 - $20,000</option>
    </select>
    <select name="pp">
      <?php foreach ([12,24,48] as $pp): ?>
        <option value="<?php echo $pp; ?>" <?php selected($perPage,$pp); ?>><?php echo $pp; ?>/page</option>
      <?php endforeach; ?>
    </select>
    <select name="sort">
      <option value="recent" <?php selected($sort,'recent'); ?>>Most Recent</option>
      <option value="price-high" <?php selected($sort,'price-high'); ?>>Price: High to Low</option>
      <option value="price-low" <?php selected($sort,'price-low'); ?>>Price: Low to High</option>
    </select>
    <button class="cahow-btn" type="submit">Filter</button>
  </form>
  <div class="cahow-cards">
    <div class="cahow-meta" style="grid-column: 1 / -1; margin-bottom:.25rem;">Results: <?php echo intval($q->found_posts); ?></div>
    <?php if ($q->have_posts()): while($q->have_posts()): $q->the_post();
      $priceVal = intval(get_post_meta(get_the_ID(),'price',true));
      $priceType = get_post_meta(get_the_ID(),'price_type',true) ?: 'fixed';
      $icon = '';
      $terms = get_the_terms(get_the_ID(),'cahow_category');
      if ($terms && !is_wp_error($terms)) { $icon = get_term_meta($terms[0]->term_id,'cahow_icon',true); }
    ?>
    <?php $thumb = cahow_get_service_thumb(get_the_ID()); ?>
    <a class="cahow-card" href="<?php the_permalink(); ?>">
      <?php if ($thumb): ?><div class="cahow-card-thumb"><img src="<?php echo esc_url($thumb); ?>" alt="" /></div><?php endif; ?>
      <h3><?php echo $icon ? esc_html($icon).' ' : ''; the_title(); ?></h3>
      <p class="cahow-muted"><?php echo wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 22); ?></p>
      <div class="cahow-meta">Price: <?php echo $priceVal ? '$'.number_format($priceVal) : 'Ask'; ?><?php echo $priceType==='hourly' ? '/hr' : ''; ?></div>
      <div class="cahow-actions-row">
        <span class="cahow-chip">Service</span>
        <span><?php echo do_shortcode('[cahow_favorite_button type="service" id="'.get_the_ID().'" label_add="Save" label_remove="Saved"]'); ?></span>
      </div>
    </a>
    <?php endwhile; else: ?><p>No services found.</p><?php endif; wp_reset_postdata(); ?>
  </div>
  <?php echo cahow_render_pagination($page, intval($q->max_num_pages)); ?>
  <?php return ob_get_clean();
}

function cahow_handle_post_service_submit() {
  if (!is_user_logged_in()) { return [false,'Please sign in to list a service.']; }
  if (!isset($_POST['cahow_post_service_nonce']) || !wp_verify_nonce($_POST['cahow_post_service_nonce'],'cahow_post_service')) { return [false,'Invalid request.']; }
  $title = sanitize_text_field($_POST['title'] ?? '');
  $description = sanitize_textarea_field($_POST['description'] ?? '');
  $category_id = absint($_POST['category_id'] ?? 0);
  $price = max(0, intval($_POST['price'] ?? 0));
  $price_type = cahow_esc_select(sanitize_text_field($_POST['price_type'] ?? 'fixed'), ['fixed','hourly']);
  $delivery = absint($_POST['delivery_time'] ?? 0);
  $revisions = absint($_POST['revisions'] ?? 0);
  if (!$title || !$description) { return [false,'Please fill in required fields.']; }
  $post_id = wp_insert_post(['post_type'=>'cahow_service','post_status'=>'publish','post_title'=>$title,'post_content'=>$description,'post_author'=>get_current_user_id()], true);
  if (is_wp_error($post_id)) { return [false,'Failed to create service.']; }
  if ($category_id) { wp_set_object_terms($post_id, [$category_id],'cahow_category'); }
  update_post_meta($post_id,'price',$price);
  update_post_meta($post_id,'price_type',$price_type);
  update_post_meta($post_id,'delivery_time',$delivery);
  update_post_meta($post_id,'revisions',$revisions);
  update_post_meta($post_id,'active', true);
  // Handle images upload
  $urls = [];
  if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $files = $_FILES['images'];
    for ($i=0; $i < count($files['name']); $i++) {
      if ($files['error'][$i] !== UPLOAD_ERR_OK) { continue; }
      $file = [ 'name'=>$files['name'][$i], 'type'=>$files['type'][$i], 'tmp_name'=>$files['tmp_name'][$i], 'error'=>$files['error'][$i], 'size'=>$files['size'][$i] ];
      $move = wp_handle_upload($file, ['test_form'=>false]);
      if ($move && !isset($move['error'])) { $urls[] = $move['url']; }
    }
  }
  if ($urls) { update_post_meta($post_id,'images', wp_json_encode($urls)); }
  return [true,$post_id];
}

function cahow_shortcode_post_service() {
  $msg='';$ok=false;
  if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cahow_post_service_nonce'])) { list($ok,$res) = cahow_handle_post_service_submit(); if (!$ok && is_string($res)) { $msg=$res; } if ($ok && is_int($res)) { wp_safe_redirect(get_permalink($res)); exit; } }
  ob_start(); ?>
  <div class="cahow-form">
    <?php if ($msg): ?><div class="cahow-alert <?php echo $ok? 'ok':'err'; ?>"><?php echo esc_html($msg); ?></div><?php endif; ?>
    <?php if (!is_user_logged_in()): ?><p>Please <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">sign in</a> to list a service.</p><?php else: ?>
    <form method="post" enctype="multipart/form-data">
      <?php wp_nonce_field('cahow_post_service','cahow_post_service_nonce'); ?>
      <label>Title *<input type="text" name="title" required /></label>
      <label>Description *<textarea name="description" rows="6" required></textarea></label>
      <label>Category <?php wp_dropdown_categories(['taxonomy'=>'cahow_category','name'=>'category_id','hide_empty'=>false,'show_option_none'=>__('— Select —','cahow')]); ?></label>
      <div class="cahow-grid">
        <label>Price ($)<input type="number" name="price" min="0" step="1" /></label>
        <label>Type
          <select name="price_type"><option value="fixed">Fixed</option><option value="hourly">Hourly</option></select>
        </label>
      </div>
      <div class="cahow-grid">
        <label>Delivery Time (days)<input type="number" name="delivery_time" min="0" step="1" /></label>
        <label>Revisions<input type="number" name="revisions" min="0" step="1" /></label>
      </div>
      <label>Images <input type="file" name="images[]" multiple /></label>
      <button class="cahow-btn" type="submit">Publish Service</button>
    </form>
    <?php endif; ?>
  </div>
  <?php return ob_get_clean();
}

function cahow_render_service_detail($service_id) {
  $post = get_post($service_id); if (!$post || $post->post_type !== 'cahow_service') { return '<p>Service not found.</p>'; }
  $price = intval(get_post_meta($service_id,'price',true));
  $price_type = get_post_meta($service_id,'price_type',true) ?: 'fixed';
  $delivery = intval(get_post_meta($service_id,'delivery_time',true));
  $revisions = intval(get_post_meta($service_id,'revisions',true));
  $images_json = get_post_meta($service_id,'images',true); $images = $images_json ? json_decode($images_json,true) : [];
  $terms = get_the_terms($service_id,'cahow_category');
  $catIcon=''; $catName=''; if ($terms && !is_wp_error($terms)) { $catName = $terms[0]->name; $catIcon = get_term_meta($terms[0]->term_id,'cahow_icon',true); }
  ob_start(); ?>
  <article class="cahow-job">
    <header>
      <h1><?php echo esc_html(get_the_title($post)); ?></h1>
      <div class="cahow-meta">
        <span>Price: <?php echo $price ? '$'.number_format($price) : 'Ask'; ?><?php echo $price_type==='hourly'?'/hr':''; ?></span>
        <?php if($delivery): ?><span>• Delivery: <?php echo intval($delivery); ?> days</span><?php endif; ?>
        <?php if($revisions): ?><span>• Revisions: <?php echo intval($revisions); ?></span><?php endif; ?>
      </div>
      <div class="cahow-meta" style="margin-top:.35rem;">
        <?php if ($catName): ?><span class="cahow-chip"><?php echo $catIcon ? esc_html($catIcon).' ' : ''; echo esc_html($catName); ?></span><?php endif; ?>
        <span class="cahow-chip primary"><?php echo $price_type==='hourly' ? 'Hourly' : 'Fixed'; ?></span>
      </div>
    </header>
    <div class="cahow-content"><?php echo wpautop(wp_kses_post($post->post_content)); ?></div>
    <?php if ($images && is_array($images)): ?>
      <div class="cahow-section">
        <h4>Gallery</h4>
        <div class="cahow-cards">
          <?php foreach ($images as $url): ?>
            <a class="cahow-card" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">
              <img src="<?php echo esc_url($url); ?>" alt="" style="max-width:100%;height:auto;display:block;"/>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
    <section class="cahow-section">
      <h3>Contact Owner</h3>
      <?php echo do_shortcode('[cahow_contact_owner type="service" id="' . intval($service_id) . '"]'); ?>
      <div style="margin-top:.5rem;">
        <?php echo do_shortcode('[cahow_favorite_button type="service" id="' . intval($service_id) . '"]'); ?>
      </div>
    </section>
    <section class="cahow-section">
      <h3>Report Listing</h3>
      <?php echo do_shortcode('[cahow_report_form type="service" id="' . intval($service_id) . '"]'); ?>
    </section>
    <section class="cahow-section">
      <h3>Write a Review</h3>
      <?php echo do_shortcode('[cahow_review_form to="' . intval($post->post_author) . '"]'); ?>
      <div class="cahow-reviews">
        <?php echo do_shortcode('[cahow_user_reviews user_id="' . intval($post->post_author) . '" limit="5"]'); ?>
      </div>
    </section>
  </article>
  <?php return ob_get_clean();
}
