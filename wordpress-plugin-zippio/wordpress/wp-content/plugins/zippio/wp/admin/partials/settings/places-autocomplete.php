<?php

defined('ABSPATH') || exit;

$places_license_active = Zippio_License::can_use_places();
$places_fields_disabled = $places_license_active ? '' : 'disabled';
?>
<div class="zippio-section">
  <h3 class="zippio-section__title"><?php echo esc_html__('Address Autocomplete', 'zippio'); ?></h3>
  <div class="zippio-panel">
    <?php if (!$places_license_active): ?>
      <div class="notice notice-warning inline">
        <p>
          <?php echo esc_html__('Address autocomplete requires an active subscription on this domain. Address fields will use plain text input until your license is renewed.', 'zippio'); ?>
        </p>
      </div>
    <?php endif; ?>
    <table class="form-table">
      <tr>
        <th scope="row"><?php echo esc_html__('Enable address autocomplete', 'zippio'); ?></th>
        <td>
          <label>
            <input type="checkbox" name="zippio_places_settings[enabled]" value="1" <?php checked($places_settings['enabled'] ?? false); ?> <?php echo $places_fields_disabled; ?> />
            Enable integration
          </label>
        </td>
      </tr>
      <tr>
        <th scope="row">Country Restriction</th>
        <td>
          <?php
          require_once ZIPPIO_PLUGIN_DIR.'data/countries.php';
          $countries = zippio_get_countries();
          ?>
          <select name="zippio_places_settings[country]" <?php echo $places_fields_disabled; ?>>
            <?php foreach ($countries as $code => $name): ?>
              <option value="<?php echo esc_attr($code); ?>" <?php selected($places_settings['country'] ?? '', $code); ?>>
              <?php echo esc_html($name); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <p class="description">Restrict address search to the selected country only</p>
        </td>
      </tr>
    </table>
  </div>
</div>
