<?php if (!defined('ABSPATH')) { exit; } ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
  <header class="site-header">
    <div class="inner">
      <a href="<?php echo esc_url(home_url('/')); ?>" class="site-brand">
        <?php if (function_exists('the_custom_logo') && has_custom_logo()) { the_custom_logo(); } ?>
        <span><?php bloginfo('name'); ?></span>
      </a>
      <nav class="site-nav" aria-label="Primary">
        <?php wp_nav_menu([ 'theme_location' => 'primary', 'container' => false, 'fallback_cb' => false, 'depth' => 1 ]); ?>
      </nav>
    </div>
  </header>
  <main class="site-main" id="content">

