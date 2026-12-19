<?php

defined('ABSPATH') || exit;

class Zippio_Shortcode {
  public function __construct() {
    add_shortcode('zippio-form', [$this, 'render_form']);
  }

  public function render_form($atts) {
    Zippio_Asset_Loader::ensure_public_assets_enqueued();

    $atts = shortcode_atts([
      'id' => 0,
    ], $atts);

    $formId = intval($atts['id']);

    if (!$formId) {
      return '<p>Form ID is required</p>';
    }

    $form_row = zippio_form_repository()->find_by_id($formId);

    if ($form_row === null) {
      return '<p>Form not found</p>';
    }

    $form = (object) $form_row;
    $fields = json_decode($form->fields, true);
    $appearance = Zippio_Form_Appearance_Renderer::get_form_appearance($formId);
    Zippio_Form_Appearance_Renderer::enqueue_form_styles($appearance, $formId);

    ob_start();
    include ZIPPIO_PLUGIN_DIR.'templates/form.php';
    return ob_get_clean();
  }
}
