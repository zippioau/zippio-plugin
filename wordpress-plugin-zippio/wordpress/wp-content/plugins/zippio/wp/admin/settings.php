<?php

defined('ABSPATH') || exit;

$settings_license_only = $settings_license_only ?? false;

?>
<div class="wrap zippio-admin">
  <h1 class="zippio-page-title">Settings</h1>

  <?php if (!$settings_license_only): ?>
    <?php zippio_render_license_notice(); ?>
    <?php zippio_render_servicem8_notice(); ?>
    <?php zippio_render_submission_delivery_notice(); ?>
  <?php endif; ?>

  <?php if ($settings_license_only): ?>
    <div class="notice notice-info">
      <p>
        <?php echo esc_html__(
          'Activate your license to unlock forms, email settings, and other Zippio configuration.',
          'zippio',
        ); ?>
      </p>
    </div>
  <?php endif; ?>

  <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>" class="zippio-form">
    <?php settings_fields(Zippio_Admin_Settings::SETTINGS_GROUP); ?>

    <div class="zippio-tabs">
      <!-- Tabs Navigation -->
      <div class="zippio-tabs__nav">
        <div class="zippio-tabs__list">
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="license">License & Domain</button>
          <?php if (!$settings_license_only): ?>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="form-settings">Form</button>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance"><?php echo esc_html__('Appearance', 'zippio'); ?></button>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="email">Email</button>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="crm">ServiceM8</button>
          <?php endif; ?>
        </div>
      </div>

      <!-- License & Domain Tab Content -->
      <div class="js-tab-content" data-tab="license">
        <div class="zippio-section">
          <h3 class="zippio-section__title">License & Domain</h3>
          <div class="zippio-panel">
            <?php
            $license_status_labels = [
              'active' => 'Active',
              'expired' => 'Expired',
              'domain_mismatch' => 'Domain mismatch',
              'unregistered' => 'Not connected',
              'inactive' => 'Inactive',
            ];
            $license_status_key = $license_status['status'] ?? 'inactive';
            $license_status_label = $license_status_labels[$license_status_key] ?? 'Inactive';
            $license_expires_at = $license_status['expires_at'] ?? null;
            ?>
            <?php if ($license_status_key === 'active'): ?>
              <div class="notice notice-success inline">
                <p><?php echo esc_html($license_status['message'] ?? ''); ?></p>
              </div>
            <?php endif; ?>

            <table class="form-table">
              <tr>
                <th scope="row">License status</th>
                <td><?php echo esc_html($license_status_label); ?></td>
              </tr>
              <tr>
                <th scope="row">Current site domain</th>
                <td><?php echo esc_html($license_status['domain'] ?? ''); ?></td>
              </tr>
              <tr>
                <th scope="row">Authorized domain</th>
                <td>
                  <?php
                  $authorized_domain = $license_status['authorized_domain'] ?? '';
                  echo $authorized_domain !== '' ? esc_html($authorized_domain) : esc_html__('Not activated', 'zippio');
                  ?>
                </td>
              </tr>
              <tr>
                <th scope="row">Plan</th>
                <td>
                  <?php
                  echo $license_plan_name !== '' ? esc_html($license_plan_name) : esc_html__('No active plan', 'zippio');
                  ?>
                </td>
              </tr>
              <?php if ($license_expires_at !== null && $license_expires_at !== ''): ?>
              <tr>
                <th scope="row">Expires</th>
                <td><?php echo esc_html($license_expires_at); ?></td>
              </tr>
              <?php endif; ?>
              <?php if ($license_account_url !== ''): ?>
              <tr>
                <th scope="row">Account</th>
                <td>
                  <a href="<?php echo esc_url($license_account_url); ?>">
                    <?php echo esc_html__('Manage license, billing, and renewals', 'zippio'); ?>
                  </a>
                </td>
              </tr>
              <?php endif; ?>
            </table>
            <p class="description">
              Premium integrations (address autocomplete and ServiceM8) require an active subscription on this domain.
              Email notifications remain available regardless of license status.
            </p>
          </div>
        </div>
      </div>

      <?php if (!$settings_license_only): ?>
      <!-- Form Settings Tab Content -->
      <div class="js-tab-content zippio-hidden" data-tab="form-settings">
        <div class="zippio-section zippio-section--spaced">
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/places-autocomplete.php'; ?>
          <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/google-recaptcha.php'; ?>
        </div>
      </div>

      <div class="js-tab-content zippio-hidden" data-tab="appearance">
        <div class="zippio-section">
          <h3 class="zippio-section__title"><?php echo esc_html__('Default Appearance for New Forms', 'zippio'); ?></h3>
          <p class="description">
            <?php echo esc_html__(
              'These defaults are copied into each new form when it is created. Existing forms keep their saved appearance when you change these settings.',
              'zippio',
            ); ?>
          </p>
          <?php
          $appearance_settings = $form_appearance_defaults ?? Zippio_Form_Appearance::get_defaults();
          $appearance_input_name = Zippio_Form_Appearance::SETTINGS_JSON_FIELD;
          $appearance_show_reset = false;
          $appearance_wrap_form_editor_tab = false;
          include ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-tab.php';
          ?>
        </div>
      </div>

      <!-- Email Tab Content -->
      <div class="js-tab-content zippio-hidden" data-tab="email">
        <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/email-delivery.php'; ?>
      </div>

      <!-- CRM Tab Content -->
      <div class="js-tab-content zippio-hidden" data-tab="crm">
        <?php include ZIPPIO_PLUGIN_DIR.'admin/partials/settings/servicem8-global.php'; ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!$settings_license_only): ?>
    <?php submit_button(); ?>
    <?php endif; ?>
  </form>
</div>
