<?php
if (!defined('ABSPATH')) { exit; }

// Provide simple Elementor widgets that render existing shortcodes.
// If Elementor is not active, this file has no effect.

function cahow_register_elementor_widgets( $widgets_manager ) {
  if (!class_exists('\\Elementor\\Widget_Base')) return;

  class Cahow_Widget_Shortcode extends \Elementor\Widget_Base {
    protected $shortcode;
    protected $title;
    protected $name_slug;
    protected $description;

    public function __construct($data = [], $args = null, $name_slug = 'cahow_widget', $title = 'CAHOW Block', $desc = '', $shortcode = '') {
      parent::__construct($data, $args);
      $this->name_slug = $name_slug; $this->title = $title; $this->description = $desc; $this->shortcode = $shortcode;
    }
    public function get_name() { return $this->name_slug; }
    public function get_title() { return $this->title; }
    public function get_icon() { return 'eicon-site-title'; }
    public function get_categories() { return [ 'general' ]; }
    protected function render() { echo do_shortcode($this->shortcode); }
  }

  $widgets = [
    ['cahow_home','CAHOW Home','Hero + Latest Jobs','[cahow_home]'],
    ['cahow_jobs','CAHOW Jobs','Jobs list with filters','[cahow_jobs]'],
    ['cahow_post_job','CAHOW Post Job','Job form','[cahow_post_job]'],
    ['cahow_services','CAHOW Services','Services list with filters','[cahow_services]'],
    ['cahow_post_service','CAHOW Post Service','Service form','[cahow_post_service]'],
    ['cahow_freelancers','CAHOW Freelancers','Experts directory','[cahow_freelancers]'],
    ['cahow_profile','CAHOW Profile','Profile editor','[cahow_profile]'],
    ['cahow_my_jobs','CAHOW My Jobs','User jobs','[cahow_my_jobs]'],
    ['cahow_my_bids','CAHOW My Bids','User bids','[cahow_my_bids]'],
    ['cahow_my_services','CAHOW My Services','User services','[cahow_my_services]'],
    ['cahow_messages','CAHOW Messages','User messages','[cahow_messages]'],
    ['cahow_favorites','CAHOW Favorites','User favorites','[cahow_my_favorites]'],
  ];

  foreach ($widgets as [$slug,$title,$desc,$sc]) {
    $class = new class([], null, $slug, $title, $desc, $sc) extends Cahow_Widget_Shortcode {};
    $widgets_manager->register( $class );
  }
}

add_action( 'elementor/widgets/register', 'cahow_register_elementor_widgets' );

