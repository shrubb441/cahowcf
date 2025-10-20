<?php if (!defined('ABSPATH')) { exit; } ?>
  </main>
  <footer class="site-footer">
    <div class="inner">
      <div>© <?php echo date('Y'); ?> <?php bloginfo('name'); ?></div>
      <div><a href="<?php echo esc_url(home_url('/contact')); ?>">Contact</a></div>
    </div>
  </footer>
  <?php wp_footer(); ?>
</body>
</html>

