<?php

defined('ABSPATH') || exit;

if (!isset($formData) || !is_array($formData)) {
  $formData = zippio_get_form_editor_data(isset($form) ? $form : null);
}

$servicem8_premium_available = Zippio_License::can_use_servicem8();
$servicem8_fields_disabled = $servicem8_premium_available ? '' : 'disabled';

?>
<!-- ServiceM8 Tab Content -->
<div class="js-tab-content<?php echo empty($wizard_embed_tab) ? ' zippio-hidden' : ''; ?>" data-tab="servicem8">
  <div class="zippio-section">
    <h3 class="zippio-section__title">ServiceM8 Settings</h3>
    <div class="zippio-panel">
      <?php if (!$servicem8_premium_available): ?>
        <div class="notice notice-warning inline">
          <p>
            <?php echo esc_html__(
              'ServiceM8 requires an active subscription on this domain. CRM sync and staff/category loading are paused until your license is renewed.',
              'zippio',
            ); ?>
          </p>
        </div>
      <?php endif; ?>
      <table class="form-table zippio-form-table">
        <tr>
          <th scope="row" class="zippio-form-table__label zippio-form-table__label--flex">
            <label for="servicem8_enabled">Enable Sending to ServiceM8</label>
          </th>
          <td class="zippio-form-table__cell zippio-form-table__cell--full">
            <label class="zippio-checkbox-label">
              <input name="servicem8[enabled]" type="checkbox" id="servicem8_enabled" value="1" class="zippio-checkbox-label__input" <?php echo !empty($formData['servicem8']['enabled']) ? 'checked' : ''; ?> <?php echo $servicem8_fields_disabled; ?> />
            </label>
          </td>
        </tr>
      </table>

      <div class="zippio-settings-panel <?php echo !empty($formData['servicem8']['enabled']) ? '' : 'zippio-hidden'; ?>">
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

        <h3 class="title">Job</h3>
        <table class="form-table zippio-form-table">
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_staff_uuid">Staff</label>
            </th>
            <td class="zippio-form-table__cell">
              <select id="servicem8_staff_uuid" name="servicem8[staff_uuid]" class="zippio-select" <?php echo $servicem8_fields_disabled; ?>>
                <option value=""></option>
                <?php
                $rows = zippio_servicem8_cache_repository()->get_staffs_for_select();
                if (!empty($rows)) {
                  foreach ($rows as $row) {
                    $selected = (isset($formData['servicem8']['staff_uuid']) && $formData['servicem8']['staff_uuid'] === $row['uuid']) ? 'selected' : '';
                    echo '<option value="'.esc_attr($row['uuid']).'" '.$selected.'>'.esc_html($row['first'].' '.$row['last']).'</option>';
                  }
                }
                ?>
              </select>
              <p class="description">Specify the staff member responsible for this Job.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_category_uuid">Job Category</label>
            </th>
            <td class="zippio-form-table__cell">
              <select id="servicem8_job_category_uuid" name="servicem8[job_category_uuid]" class="zippio-select" <?php echo $servicem8_fields_disabled; ?>>
                <option value=""></option>
                <?php
                $rows = zippio_servicem8_cache_repository()->get_categories_for_select();
                if (!empty($rows)) {
                  foreach ($rows as $row) {
                    $selected = (isset($formData['servicem8']['job_category_uuid']) && $formData['servicem8']['job_category_uuid'] === $row['uuid']) ? 'selected' : '';
                    echo '<option value="'.esc_attr($row['uuid']).'" '.$selected.'>'.esc_html($row['name']).'</option>';
                  }
                }
                ?>
              </select>
              <p class="description">Specify the Job category to organize this Job.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_address">Job Address</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_address" name="servicem8[job_address]" value="<?php echo isset($formData['servicem8']['job_address']) ? esc_attr($formData['servicem8']['job_address']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the address variable used to assign the Job.</p>
              </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_description">Job Description</label>
            </th>
            <td class="zippio-form-table__cell">
              <textarea id="servicem8_job_description" name="servicem8[job_description]" rows="10" class="regular-text" placeholder="Enter your description template here..." <?php echo $servicem8_fields_disabled; ?>><?php echo isset($formData['servicem8']['job_description']) ? esc_textarea($formData['servicem8']['job_description']) : ''; ?></textarea>
              <p class="description">Specify the variable-based template that will populate the Job Description.</p>
              </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_work_completed">Work Completed</label>
            </th>
            <td class="zippio-form-table__cell">
              <textarea id="servicem8_work_completed" name="servicem8[work_completed]" rows="10" class="regular-text" placeholder="Enter your work completed template here..." <?php echo $servicem8_fields_disabled; ?>><?php echo isset($formData['servicem8']['work_completed']) ? esc_textarea($formData['servicem8']['work_completed']) : ''; ?></textarea>
              <p class="description">Specify the variable-based template that will populate the Work Completed field.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_date">Job Date</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_date" name="servicem8[job_date]" value="<?php echo isset($formData['servicem8']['job_date']) ? esc_attr($formData['servicem8']['job_date']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the date variable used to assign the Job Date.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_time">Job Time</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_time" name="servicem8[job_time]" value="<?php echo isset($formData['servicem8']['job_time']) ? esc_attr($formData['servicem8']['job_time']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the time variable used to set the Job time in the calendar.</p>
            </td>
          </tr>
        </table>

        <h3 class="title">Job Contact</h3>
        <table class="form-table zippio-form-table">
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_contact_first">First name</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_contact_first" name="servicem8[job_contact_first]" value="<?php echo isset($formData['servicem8']['job_contact_first']) ? esc_attr($formData['servicem8']['job_contact_first']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the first name variable used to assign the Job Contact.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_contact_last">Last name</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_contact_last" name="servicem8[job_contact_last]" value="<?php echo isset($formData['servicem8']['job_contact_last']) ? esc_attr($formData['servicem8']['job_contact_last']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the last name variable used to assign the Job Contact.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_contact_email">Email</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_contact_email" name="servicem8[job_contact_email]" value="<?php echo isset($formData['servicem8']['job_contact_email']) ? esc_attr($formData['servicem8']['job_contact_email']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the email variable used to assign the Job Contact.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_contact_phone">Phone</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_contact_phone" name="servicem8[job_contact_phone]" value="<?php echo isset($formData['servicem8']['job_contact_phone']) ? esc_attr($formData['servicem8']['job_contact_phone']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the phone variable used to assign the Job Contact.</p>
            </td>
          </tr>
          <tr>
            <th scope="row" class="zippio-form-table__label">
              <label for="servicem8_job_contact_mobile">Mobile</label>
            </th>
            <td class="zippio-form-table__cell">
              <input type="text" id="servicem8_job_contact_mobile" name="servicem8[job_contact_mobile]" value="<?php echo isset($formData['servicem8']['job_contact_mobile']) ? esc_attr($formData['servicem8']['job_contact_mobile']) : ''; ?>" class="regular-text" <?php echo $servicem8_fields_disabled; ?> />
              <p class="description">Specify the mobile variable used to assign the Job Contact.</p>
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>
