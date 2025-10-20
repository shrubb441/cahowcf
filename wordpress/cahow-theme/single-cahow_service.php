<?php if (!defined('ABSPATH')) { exit; }
// Let the plugin render service details via the_content filter.
get_header(); ?>
  <div class="entry-content">
    <?php if (have_posts()): while (have_posts()): the_post(); the_content(); endwhile; endif; ?>
  </div>
<?php get_footer(); ?>

