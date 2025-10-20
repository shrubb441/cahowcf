<?php
if (!defined('ABSPATH')) { exit; }

// Add icon field to cahow_category terms
function cahow_category_add_form_fields() { ?>
  <div class="form-field">
    <label for="cahow_icon">Icon (emoji or short text)</label>
    <input type="text" name="cahow_icon" id="cahow_icon" value="" />
    <p class="description">Optional: e.g. 🌳, 💻</p>
  </div>
<?php }
add_action('cahow_category_add_form_fields', 'cahow_category_add_form_fields');

function cahow_category_edit_form_fields($term) {
  $icon = get_term_meta($term->term_id, 'cahow_icon', true);
  ?>
  <tr class="form-field">
    <th scope="row"><label for="cahow_icon">Icon</label></th>
    <td>
      <input type="text" name="cahow_icon" id="cahow_icon" value="<?php echo esc_attr($icon); ?>" />
      <p class="description">Optional emoji or short code.</p>
    </td>
  </tr>
  <?php
}
add_action('cahow_category_edit_form_fields', 'cahow_category_edit_form_fields');

function cahow_save_category_meta($term_id) {
  if (isset($_POST['cahow_icon'])) {
    update_term_meta($term_id, 'cahow_icon', sanitize_text_field($_POST['cahow_icon']));
  }
}
add_action('created_cahow_category', 'cahow_save_category_meta');
add_action('edited_cahow_category', 'cahow_save_category_meta');

