<?php if (!defined('ABSPATH')) { exit; }
// Always render CAHOW home section on the front page for consistent layout.
get_header(); ?>
  <div class="entry-content">
    <?php echo do_shortcode('[cahow_home]'); ?>
  </div>
<?php get_footer(); ?>

