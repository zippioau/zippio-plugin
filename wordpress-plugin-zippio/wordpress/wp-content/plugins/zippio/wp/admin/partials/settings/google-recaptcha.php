<?php

defined('ABSPATH') || exit;

?>
<div class="zippio-section">
  <h3 class="zippio-section__title">Google reCAPTCHA v3 Settings</h3>
  <div class="zippio-panel">
    <table class="form-table">
      <tr>
        <th scope="row">Enable Google reCAPTCHA</th>
        <td>
          <label>
            <input type="checkbox" name="zippio_google_recaptcha_settings[enabled]" value="1" <?php checked($google_recaptcha_settings['enabled'] ?? false); ?> />
            Enable integration
          </label>
        </td>
      </tr>
      <tr>
        <th scope="row">Public Key</th>
        <td>
          <input type="text" name="zippio_google_recaptcha_settings[public_key]" value="<?php echo esc_attr($google_recaptcha_settings['public_key'] ?? ''); ?>" class="regular-text" />
        </td>
      </tr>
      <tr>
        <th scope="row">Secret Key</th>
        <td>
          <?php
          zippio_render_secret_field(
            'zippio_google_recaptcha_settings[secret_key]',
            $encrypted_secrets['recaptcha_secret_key'] ?? '',
          );
          ?>
          <p class="description">Leave blank to keep current secret key</p>
        </td>
      </tr>
    </table>
  </div>
</div>
