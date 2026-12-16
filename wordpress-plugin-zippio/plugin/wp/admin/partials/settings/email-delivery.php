<?php

defined('ABSPATH') || exit;

$email_fields_disabled = Zippio_License::requires_license_activation() ? 'disabled' : '';
?>
<div class="zippio-section">
  <h3 class="zippio-section__title">Email Settings</h3>
  <div class="zippio-panel">
    <?php if ($email_fields_disabled !== ''): ?>
      <div class="notice notice-warning inline">
        <p>
          <?php echo esc_html__('Activate your license to configure email notification settings.', 'zippio'); ?>
        </p>
      </div>
    <?php endif; ?>
    <table class="form-table">
      <tr>
        <th scope="row">Sender Email</th>
        <td>
          <input type="email" name="zippio_email_settings[from]" value="<?php echo esc_attr($email_settings['from'] ?? ''); ?>" class="regular-text" <?php echo $email_fields_disabled; ?> />
        </td>
      </tr>
      <tr>
        <th scope="row">Sender Name</th>
        <td>
          <input type="text" name="zippio_email_settings[fromName]" value="<?php echo esc_attr($email_settings['fromName'] ?? ''); ?>" class="regular-text" <?php echo $email_fields_disabled; ?> />
        </td>
      </tr>
      <tr>
        <th scope="row"><?php echo esc_html__('Recipient email(s)', 'zippio'); ?></th>
        <td>
          <input type="text" name="zippio_email_settings[to]" value="<?php echo esc_attr($email_settings['to'] ?? get_option('admin_email')); ?>" class="regular-text" placeholder="<?php echo esc_attr__('one@example.com, two@example.com', 'zippio'); ?>" <?php echo $email_fields_disabled; ?> />
          <p class="description"><?php echo esc_html__('Comma-separated admin notification addresses.', 'zippio'); ?></p>
        </td>
      </tr>
      <tr>
        <th scope="row">Email Method</th>
        <td>
          <label>
            <input type="radio" name="zippio_email_settings[use_smtp]" value="0" <?php checked(!($email_settings['use_smtp'] ?? false)); ?> <?php echo $email_fields_disabled; ?> />
            Wordpress Default
          </label><br />
          <label>
            <input type="radio" name="zippio_email_settings[use_smtp]" value="1" <?php checked($email_settings['use_smtp'] ?? false); ?> <?php echo $email_fields_disabled; ?> />
            SMTP
          </label>
        </td>
      </tr>
    </table>

    <div id="smtp-settings" style="<?php echo ($email_settings['use_smtp'] ?? false) ? '' : 'display:none;'; ?>">
      <h2>SMTP Settings</h2>
      <table class="form-table">
        <tr>
          <th scope="row">Host</th>
          <td>
            <input type="text" name="zippio_email_settings[smtp_host]" value="<?php echo esc_attr($email_settings['smtp_host'] ?? ''); ?>" class="regular-text" <?php echo $email_fields_disabled; ?> />
          </td>
        </tr>
        <tr>
          <th scope="row">Encryption</th>
          <td>
            <select name="zippio_email_settings[smtp_encryption]" <?php echo $email_fields_disabled; ?>>
              <option value="ssl" <?php selected($email_settings['smtp_encryption'] ?? 'ssl', 'ssl'); ?>>SSL</option>
              <option value="tls" <?php selected($email_settings['smtp_encryption'] ?? 'ssl', 'tls'); ?>>TLS</option>
            </select>
          </td>
        </tr>
        <tr>
          <th scope="row">Port</th>
          <td>
            <input type="number" name="zippio_email_settings[smtp_port]" value="<?php echo esc_attr($email_settings['smtp_port'] ?? '465'); ?>" <?php echo $email_fields_disabled; ?> />
          </td>
        </tr>
        <tr>
          <th scope="row">Username</th>
          <td>
            <input type="text" name="zippio_email_settings[smtp_username]" value="<?php echo esc_attr($email_settings['smtp_username'] ?? ''); ?>" class="regular-text" <?php echo $email_fields_disabled; ?> />
          </td>
        </tr>
        <tr>
          <th scope="row">Password</th>
          <td>
            <?php
            zippio_render_secret_field(
              'zippio_email_settings[smtp_password]',
              $encrypted_secrets['smtp_password'] ?? '',
              ['disabled' => $email_fields_disabled !== ''],
            );
            ?>
            <p class="description">Leave blank to keep current password</p>
          </td>
        </tr>
      </table>
    </div>
  </div>
</div>
