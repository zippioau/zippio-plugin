<?php

defined('ABSPATH') || exit;

if (!isset($formData) || !is_array($formData)) {
  $formData = zippio_get_form_editor_data(isset($form) ? $form : null);
}

?>
<!-- Customer Email Tab Content -->
<div class="js-tab-content<?php echo empty($wizard_embed_tab) ? ' zippio-hidden' : ''; ?>" data-tab="customer-email">
  <div class="zippio-section">
    <h3 class="zippio-section__title">Customer Email Settings</h3>
    <div class="zippio-panel">
      <table class="form-table zippio-form-table">
        <tr>
          <th scope="row" class="zippio-form-table__label zippio-form-table__label--flex">
            <label for="customer_email_enabled">Enable Sending to Customer</label>
          </th>
          <td class="zippio-form-table__cell zippio-form-table__cell--full">
            <label class="zippio-checkbox-label">
              <input name="customer_email[enabled]" type="checkbox" id="customer_email_enabled" value="1" class="zippio-checkbox-label__input" <?php echo !empty($formData['customer_email']['enabled']) ? 'checked' : ''; ?>>
            </label>
          </td>
        </tr>
      </table>

      <div class="js-customer-email-settings zippio-settings-panel <?php echo !empty($formData['customer_email']['enabled']) ? '' : 'zippio-hidden'; ?>">
        <div class="zippio-settings-panel__hint">You can use the following variables in the fields below:
          <span class="js-available-variables">
            <?php if (!empty($formData['fields'])): ?>
              <?php foreach ($formData['fields'] as $field): ?>
                <?php if (!empty($field['variable'])) : ?>
                  <kbd><?php echo '['.esc_html($field['variable']).']'; ?></kbd>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </span>
        </div>

        <table class="form-table zippio-form-table">
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="customer_email_subject">Subject</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="customer_email_subject" name="customer_email[subject]" value="<?php echo isset($formData['customer_email']['subject']) ? esc_attr($formData['customer_email']['subject']) : ''; ?>" class="regular-text" placeholder="Thank you for your submission" />
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="customer_email_message">Message Body</label>
            </th>
            <td class="zippio-form-table__cell">
              <textarea id="customer_email_message" name="customer_email[message]" rows="10" class="large-text" placeholder="Enter your customer email template here..."><?php echo isset($formData['customer_email']['message']) ? esc_textarea($formData['customer_email']['message']) : ''; ?></textarea>
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>
