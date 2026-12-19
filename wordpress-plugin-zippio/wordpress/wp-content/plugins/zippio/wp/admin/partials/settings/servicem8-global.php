<?php

defined('ABSPATH') || exit;

$servicem8_license_active = Zippio_License::can_use_servicem8();
$servicem8_fields_disabled = $servicem8_license_active ? '' : 'disabled';
$servicem8_oauth_configured = zippio_servicem8_oauth_proxy_is_configured();
$servicem8_connection_status = (string) ($servicem8_connection['status'] ?? 'disconnected');
$servicem8_connected_at = (int) ($servicem8_connection['connected_at'] ?? 0);
$servicem8_scope = (string) ($servicem8_connection['scope'] ?? '');
$servicem8_connect_url = zippio_get_servicem8_oauth_connect_url(
  isset($servicem8_wizard_step) ? (int) $servicem8_wizard_step : null,
);
$servicem8_disconnect_url = zippio_get_servicem8_oauth_disconnect_url(
  isset($servicem8_wizard_step) ? (int) $servicem8_wizard_step : null,
);
$servicem8_scope_summary = zippio_format_servicem8_scope_summary($servicem8_scope);
?>
<div class="zippio-section">
  <h3 class="zippio-section__title">ServiceM8 Settings</h3>
  <div class="zippio-panel">
    <?php if (!$servicem8_license_active): ?>
      <div class="notice notice-warning inline">
        <p>
          <?php echo esc_html__('ServiceM8 requires an active subscription on this domain. CRM sync and staff/category loading are paused until your license is renewed.', 'zippio'); ?>
        </p>
      </div>
    <?php elseif (zippio_servicem8_needs_reconnect_notice()): ?>
      <div class="notice notice-warning inline">
        <p>
          <?php
          echo esc_html__('ServiceM8 connection lost.', 'zippio').' ';
          echo '<a href="'.esc_url(zippio_servicem8_settings_url()).'">'.esc_html__('Reconnect', 'zippio').'</a> ';
          echo esc_html__('to resume CRM sync.', 'zippio');
          $servicem8_install_offer_link = zippio_install_checkout_offer_link();
          if ($servicem8_install_offer_link !== '') {
            echo ' '.$servicem8_install_offer_link;
          }
          ?>
        </p>
      </div>
    <?php endif; ?>

    <?php if ($servicem8_license_active && !$servicem8_oauth_configured): ?>
      <div class="notice notice-info inline">
        <p><?php echo esc_html(zippio_get_servicem8_oauth_proxy_not_configured_message()); ?></p>
      </div>
    <?php endif; ?>

    <table class="form-table">
      <tr>
        <th scope="row"><?php echo esc_html__('Connection', 'zippio'); ?></th>
        <td>
          <?php if ($servicem8_connection_status === 'connected'): ?>
            <div class="notice notice-success inline">
              <p>
                <?php
                if ($servicem8_connected_at > 0) {
                  echo esc_html(
                    sprintf(
                      /* translators: %s: formatted date */
                      __('Connected since %s', 'zippio'),
                      wp_date(get_option('date_format'), $servicem8_connected_at),
                    ),
                  );
                } else {
                  echo esc_html__('Connected to ServiceM8', 'zippio');
                }
                ?>
              </p>
              <?php if ($servicem8_scope_summary !== ''): ?>
                <p class="description"><?php echo esc_html($servicem8_scope_summary); ?></p>
              <?php endif; ?>
            </div>
            <?php if ($servicem8_license_active): ?>
              <a
                href="<?php echo esc_url($servicem8_disconnect_url); ?>"
                class="button button-secondary"
              >
                <?php echo esc_html__('Disconnect', 'zippio'); ?>
              </a>
            <?php endif; ?>
          <?php elseif ($servicem8_connection_status === 'error'): ?>
            <div class="notice notice-warning inline">
              <p>
                <?php
                echo esc_html__('ServiceM8 connection lost. Reconnect to resume CRM sync.', 'zippio');
                $servicem8_install_offer_link = zippio_install_checkout_offer_link();
                if ($servicem8_install_offer_link !== '') {
                  echo ' '.$servicem8_install_offer_link;
                }
                ?>
              </p>
            </div>
            <?php if ($servicem8_license_active && $servicem8_oauth_configured): ?>
              <a
                href="<?php echo esc_url($servicem8_connect_url); ?>"
                class="button button-primary"
              >
                <?php echo esc_html__('Reconnect to ServiceM8', 'zippio'); ?>
              </a>
            <?php endif; ?>
          <?php else: ?>
            <p><?php echo esc_html__('Not connected to ServiceM8.', 'zippio'); ?></p>
            <?php if ($servicem8_license_active && $servicem8_oauth_configured): ?>
              <a
                href="<?php echo esc_url($servicem8_connect_url); ?>"
                class="button button-primary"
              >
                <?php echo esc_html__('Connect to ServiceM8', 'zippio'); ?>
              </a>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    </table>

    <h3 class="title">Staffs</h3>
    <p class="description">You can select this staff in the form submission settings.</p>
    <div id="job-staffs-list" class="zippio-data-list">
      <?php
      $rows = zippio_servicem8_cache_repository()->get_staffs_display();
      if ($rows) {
        foreach ($rows as $row) {
          echo '<div class="zippio-data-list__item">'.esc_html($row['first'].' '.$row['last']).'</div>';
        }
      } else {
        echo '<div class="zippio-data-list__empty">No staffs found</div>';
      }
      ?>
    </div>
    <?php if (!isset($servicem8_wizard_step)) : ?>
    <div class="zippio-actions">
      <button type="button" id="load-job-staffs" class="button button-secondary" <?php echo $servicem8_fields_disabled; ?>>Load Staffs</button>
      <span id="load-staffs-status" class="zippio-actions__status"></span>
    </div>
    <?php endif; ?>

    <h3 class="title">Job Categories</h3>
    <p class="description">You can select this category in the form submission settings.</p>
    <div id="job-categories-list" class="zippio-data-list">
      <?php
      $rows = zippio_servicem8_cache_repository()->get_categories_display();
      if ($rows) {
        foreach ($rows as $row) {
          echo '<div class="zippio-data-list__item">'.esc_html($row['name']).'</div>';
        }
      } else {
        echo '<div class="zippio-data-list__empty">No categories found</div>';
      }
      ?>
    </div>
    <?php if (!isset($servicem8_wizard_step)) : ?>
    <div class="zippio-actions">
      <button type="button" id="load-job-categories" class="button button-secondary" <?php echo $servicem8_fields_disabled; ?>>Load Categories</button>
      <span id="load-categories-status" class="zippio-actions__status"></span>
    </div>
    <?php endif; ?>
  </div>
</div>
