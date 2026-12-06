<?php

defined('ABSPATH') || exit;

$availableFieldTypes = Zippio_Field_Types_Schema::get_field_type_labels();
$formData = zippio_get_form_editor_data(isset($form) ? $form : null);

$validation_error = get_transient('zippio_form_validation_error_'.get_current_user_id());
if ($validation_error) {
  delete_transient('zippio_form_validation_error_'.get_current_user_id());
  echo '<div class="notice notice-error"><p>'.esc_html($validation_error).'</p></div>';
} elseif (isset($_GET['error']) && $_GET['error'] === '1') {
  echo '<div class="notice notice-error"><p>Error saving form. Please try again.</p></div>';
} elseif (isset($_GET['error']) && $_GET['error'] === 'validation') {
  echo '<div class="notice notice-error"><p>Form validation failed. Please review your field settings and try again.</p></div>';
}

$emailEnabled = !empty($formData['email']['enabled']);
$emailFields = ['subject', 'message'];
$emailFieldsFilled = true;
foreach ($emailFields as $field) {
  if (empty($formData['email'][$field])) {
    $emailFieldsFilled = false;
    break;
  }
}
$showEmailWarning = $emailEnabled && !$emailFieldsFilled;

$customerEmailEnabled = !empty($formData['customer_email']['enabled']);
$customerEmailFields = ['subject', 'message'];
$customerEmailFieldsFilled = true;
foreach ($customerEmailFields as $field) {
  if (empty($formData['customer_email'][$field])) {
    $customerEmailFieldsFilled = false;
    break;
  }
}
$showCustomerEmailWarning = $customerEmailEnabled && !$customerEmailFieldsFilled;

$servicem8_premium_available = Zippio_License::can_use_servicem8();
$servicem8_fields_disabled = $servicem8_premium_available ? '' : 'disabled';
?>

<div class="wrap zippio-admin">
  <h1 class="zippio-page-title"><?php echo isset($form) ? 'Edit Form' : 'Add New Form'; ?></h1>

  <?php zippio_render_license_notice(); ?>
  <?php zippio_render_servicem8_notice(); ?>
  <?php zippio_render_submission_delivery_notice(); ?>

  <?php if ($showEmailWarning): ?>
    <div class="notice notice-warning" style="margin-bottom: 20px;">
      <p><strong>Warning:</strong> Please fill in all Email fields to enable email sending.</p>
    </div>
  <?php endif; ?>

  <?php if ($showCustomerEmailWarning): ?>
    <div class="notice notice-warning" style="margin-bottom: 20px;">
      <p><strong>Warning:</strong> Please fill in all Customer Email fields to enable customer email sending.</p>
    </div>
  <?php endif; ?>

  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="zippio-form">
    <?php
    $form_action = isset($form) ? 'zippio_update_form' : 'zippio_save_form';
    wp_nonce_field($form_action);
    ?>
    <input type="hidden" name="action" value="<?php echo esc_attr($form_action); ?>">
    <?php if (isset($form)): ?>
      <input type="hidden" name="form_id" value="<?php echo esc_attr((string) $form->id); ?>">
    <?php endif; ?>

    <div class="zippio-tabs">
      <!-- Tabs Navigation -->
      <div class="zippio-tabs__nav">
        <div class="zippio-tabs__list">
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="form">Form</button>
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--with-icon" data-tab="customer-email">
            <span>Customer Email</span>
            <?php if ($showCustomerEmailWarning): ?>
              <span class="zippio-tabs__status" title="Please fill all Customer Email fields" style="color:#f59e42;">&#9888;</span>
            <?php elseif (!empty($formData['customer_email']['enabled'])): ?>
              <span class="zippio-tabs__status" title="Customer Email enabled" style="color:#16a34a;">&#10003;</span>
            <?php else: ?>
              <span class="zippio-tabs__status" title="Customer Email disabled" style="color:#dc2626;">&#10007;</span>
            <?php endif; ?>
          </button>
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--with-icon" data-tab="email">
            <span>Email</span>
            <?php if ($showEmailWarning): ?>
              <span class="zippio-tabs__status" title="Please fill all Email fields" style="color:#f59e42;">&#9888;</span>
            <?php elseif (!empty($formData['email']['enabled'])): ?>
              <span class="zippio-tabs__status" title="Email enabled" style="color:#16a34a;">&#10003;</span>
            <?php else: ?>
              <span class="zippio-tabs__status" title="Email disabled" style="color:#dc2626;">&#10007;</span>
            <?php endif; ?>
          </button>
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--with-icon" data-tab="servicem8">
            <span>ServiceM8</span>
            <?php if (!$servicem8_premium_available): ?>
              <span class="zippio-tabs__status" title="ServiceM8 unavailable — active subscription required" style="color:#dc2626;">&#10007;</span>
            <?php elseif (!empty($formData['servicem8']['enabled'])): ?>
              <span class="zippio-tabs__status" title="ServiceM8 enabled" style="color:#16a34a;">&#10003;</span>
            <?php else: ?>
              <span class="zippio-tabs__status" title="ServiceM8 disabled" style="color:#dc2626;">&#10007;</span>
            <?php endif; ?>
          </button>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance">Appearance</button>
          <?php if (isset($form)): ?>
            <button type="button" class="js-tab-button zippio-tabs__button" data-tab="shortcode"><?php esc_html_e('Shortcode', 'zippio'); ?></button>
          <?php endif; ?>
        </div>
      </div>

      <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-form-fields.php'; ?>

      <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-customer-email.php'; ?>

      <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-email.php'; ?>

      <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-servicem8.php'; ?>

      <!-- Appearance Tab Content -->
      <?php
      $appearance_settings = $formData['appearance'];
      include ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-tab.php';
      ?>

      <?php if (isset($form)): ?>
      <!-- Shortcode Tab Content -->
      <div class="js-tab-content zippio-hidden" data-tab="shortcode">
        <div class="zippio-section">
          <h3 class="zippio-section__title"><?php esc_html_e('Shortcode', 'zippio'); ?></h3>
          <div class="zippio-panel">
            <p><?php esc_html_e('Use this shortcode to display the form:', 'zippio'); ?></p>
            <?php zippio_render_form_shortcode($form->id); ?>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <input type="hidden" name="fields" />

    <div>
      <?php submit_button('Save Changes', 'primary', 'submit', false); ?>
    </div>
  </form>
</div>
