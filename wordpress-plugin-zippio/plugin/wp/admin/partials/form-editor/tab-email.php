<?php

defined('ABSPATH') || exit;

if (!isset($formData) || !is_array($formData)) {
  $formData = zippio_get_form_editor_data(isset($form) ? $form : null);
}

$global_email_settings = get_option('zippio_email_settings', []);
if (!is_array($global_email_settings)) {
  $global_email_settings = [];
}
$global_recipient_defaults = zippio_parse_recipient_list((string) ($global_email_settings['to'] ?? ''));
if ($global_recipient_defaults === []) {
  $global_recipient_defaults = zippio_parse_recipient_list((string) get_option('admin_email'));
}
$global_recipient_label = implode(', ', $global_recipient_defaults);

?>
<!-- Email Tab Content -->
<div class="js-tab-content<?php echo empty($wizard_embed_tab) ? ' zippio-hidden' : ''; ?>" data-tab="email">
  <div class="zippio-section">
    <h3 class="zippio-section__title">Email Settings</h3>
    <div class="zippio-panel">
      <table class="form-table zippio-form-table">
        <tr>
          <th scope="row" class="zippio-form-table__label zippio-form-table__label--flex">
            <label for="email_enabled">Enable Sending to Email</label>
          </th>
          <td class="zippio-form-table__cell zippio-form-table__cell--full">
            <label class="zippio-checkbox-label">
              <input name="email[enabled]" type="checkbox" id="email_enabled" value="1" class="zippio-checkbox-label__input" <?php echo !empty($formData['email']['enabled']) ? 'checked' : ''; ?>>
            </label>
          </td>
        </tr>
      </table>

      <div class="js-email-settings zippio-settings-panel <?php echo !empty($formData['email']['enabled']) ? '' : 'zippio-hidden'; ?>">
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
              <label for="email_to"><?php echo esc_html__('Recipient email(s)', 'zippio'); ?></label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="email_to" name="email[to]" value="<?php echo isset($formData['email']['to']) ? esc_attr((string) $formData['email']['to']) : ''; ?>" class="regular-text" placeholder="<?php echo esc_attr__('one@example.com, two@example.com', 'zippio'); ?>" />
              <?php if ($global_recipient_label !== ''): ?>
                <p class="description"><?php echo esc_html(sprintf(
                  /* translators: %s: comma-separated global default recipient addresses */
                  __('Leave blank to use the global default: %s', 'zippio'),
                  $global_recipient_label
                )); ?></p>
              <?php endif; ?>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="email_subject">Subject</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="email_subject" name="email[subject]" value="<?php echo isset($formData['email']['subject']) ? esc_attr($formData['email']['subject']) : ''; ?>" class="regular-text" placeholder="New form submission" />
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="email_message">Message Body</label>
            </th>
            <td class="zippio-form-table__cell">
              <textarea id="email_message" name="email[message]" rows="10" class="large-text" placeholder="Enter your email template here..."><?php echo isset($formData['email']['message']) ? esc_textarea($formData['email']['message']) : ''; ?></textarea>
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>
