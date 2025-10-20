<?php
if (!defined('ABSPATH')) { exit; }

function cahow_get_settings() {
  $defaults = [
    'notify_new_message' => 1,
    'notify_new_bid' => 1,
    'notify_bid_status' => 1,
    'default_per_page' => 12,
  ];
  $opts = get_option('cahow_settings', []);
  if (!is_array($opts)) { $opts = []; }
  return array_merge($defaults, $opts);
}

function cahow_save_settings($opts) {
  update_option('cahow_settings', $opts);
}

function cahow_mail_enabled($key) {
  $s = cahow_get_settings();
  return !empty($s[$key]);
}

function cahow_render_email($title, $htmlBody) {
  $brand = '#07003f'; $accent = '#daa520'; $text = '#111827';
  $container = 'max-width:640px;margin:0 auto;padding:24px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;';
  $h1 = 'margin:0 0 12px 0;color:'.$brand.';font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,\"Helvetica Neue\",Arial;';
  $p = 'color:'.$text.';line-height:1.5;font: 14px/1.5 system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,\"Helvetica Neue\",Arial;';
  $bar = 'height:4px;background:'.$accent.';border-radius:8px 8px 0 0;';
  return "<!doctype html><html><body style=\"background:#f9fafb;padding:24px\"><div style=\"$container\"><div style=\"$bar\"></div><h1 style=\"$h1\">".esc_html($title)."</h1><div style=\"$p\">$htmlBody</div><p style=\"$p;margin-top:16px;color:#6b7280\">Sent from ".esc_html(get_bloginfo('name'))."</p></div></body></html>";
}

function cahow_send_email_to_user($user_id, $subject, $bodyHtml) {
  $user = get_userdata($user_id); if (!$user) return false;
  $to = $user->user_email; if (!$to) return false;
  $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
  $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
  $subject = '[' . $site . '] ' . $subject;
  $html = cahow_render_email($subject, wp_kses_post($bodyHtml));
  return wp_mail($to, $subject, $html, $headers);
}

function cahow_user_mail_enabled($user_id, $key) {
  $meta_key = 'cahow_'.$key;
  $meta = get_user_meta($user_id, $meta_key, true);
  if ($meta === '' || $meta === null) {
    return cahow_mail_enabled($key);
  }
  return (bool) intval($meta);
}
