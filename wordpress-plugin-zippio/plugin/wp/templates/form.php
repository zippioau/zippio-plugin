<?php

defined('ABSPATH') || exit;

?>
<div <?php echo Zippio_Form_Appearance_Renderer::render_container_attributes($appearance, (int) $form->id, 'display:none;'); ?>>
  <?php
    $booking_now = wp_date('Y-m-d\TH:i:s', null, wp_timezone());
    $diary_list_attrs = '';
    $servicem8_config = json_decode((string) ($form->servicem8 ?? ''), true);
    if (is_array($servicem8_config) && !empty($fields) && is_array($fields)) {
      $diary_vars = zippio_servicem8_diary_list_field_variables($servicem8_config, $fields);
      if ($diary_vars !== null) {
        $diary_list_attrs = ' data-diary-list="1"'
          .' data-diary-date-field="'.esc_attr($diary_vars['date']).'"'
          .' data-diary-time-field="'.esc_attr($diary_vars['time']).'"';
      }
    }
  ?>
  <form class="zippio-form" data-id="<?php echo !empty($form->id) ? esc_attr($form->id) : ''; ?>" data-booking-now="<?php echo esc_attr($booking_now); ?>"<?php echo $diary_list_attrs; ?> novalidate>
    <input type="hidden" name="form_id" value="<?php echo !empty($form->id) ? esc_attr($form->id) : ''; ?>" />
    <?php if (!empty($fields)): ?>
      <div class="zippio-fields">
        <?php foreach ($fields as $field): ?>
          <?php if (!empty($field['type'])): ?>
            <?php $validation_attrs = zippio_field_validation_attributes($field); ?>
            <div class="zippio-field<?php if (!empty($field['is_required'])) echo ' zippio-field--required'; ?>" data-variable="<?php echo !empty($field['variable']) ? esc_attr($field['variable']) : ''; ?>">
              <?php
              switch ($field['type']) {
                case 'text':
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<input class="zippio-input" type="text" name="'.esc_attr($field['variable']).'" placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : '').'"'.$validation_attrs.' />';
                  echo '</div>';
                  break;

                case 'email':
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<input class="zippio-input" type="email" name="'.esc_attr($field['variable']).'" placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : '').'"'.$validation_attrs.' />';
                  echo '</div>';
                  break;

                case 'phone':
                  $phone_country = Zippio_Phone_Countries_Schema::normalize_country(
                    isset($field['phone_country']) && is_string($field['phone_country']) ? $field['phone_country'] : null
                  );
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<input class="zippio-input js-zippio-phone" type="tel" name="'.esc_attr($field['variable']).'" placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : '').'" data-phone-country="'.esc_attr($phone_country).'"'.$validation_attrs.' />';
                  echo '</div>';
                  break;

                case 'address':
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<input class="zippio-input js-zippio-address" type="text" name="'.esc_attr($field['variable']).'" placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : '').'"'.$validation_attrs.' />';
                    echo '<input class="js-zippio-address-parts" type="hidden" name="'.esc_attr($field['variable']).'_parts" />';
                  echo '</div>';
                  break;

                case 'select':
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<select class="js-zippio-select" name="'.esc_attr($field['variable']).'" data-placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : 'Select...').'">';
                    echo '<option selected disabled></option>';
                    if (!empty($field['options'])) {
                      foreach ($field['options'] as $option) {
                        echo '<option value="'.esc_attr($option['value']).'"'.(!empty($option['note']) ? ' data-note="'.esc_attr($option['note']).'"' : '').'>'.esc_html($option['value']).'</option>';
                      }
                    }
                    echo '</select>';
                  echo '</div>';
                  if (!empty($field['options'])) {
                    foreach ($field['options'] as $index => $option) {
                      if (!empty($option['note'])) {
                        echo '<div class="zippio-field__note" data-index="'.($index + 1).'" style="display:none">'.esc_html($option['note']).'</div>';
                      }
                    }
                  }
                  break;

                case 'time':
                  $minimum_notice_hours = zippio_read_minimum_notice_hours($field['minimum_notice_hours'] ?? null);
                  $paired_date_variable = zippio_time_field_paired_date_variable($fields, $field);
                  $time_display_format = zippio_resolve_time_display_format($field['time_format'] ?? null);
                  $time_booking_attrs =
                    ' data-minimum-notice-hours="'.esc_attr((string) $minimum_notice_hours).'"';
                  if ($paired_date_variable !== null) {
                    $time_booking_attrs .= ' data-date-field="'.esc_attr($paired_date_variable).'"';
                  }
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<select class="js-zippio-select js-zippio-time" name="'.esc_attr($field['variable']).'" data-placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : 'Select time...').'"'.$validation_attrs.$time_booking_attrs.'>';
                    echo '<option selected disabled></option>';
                    if (!empty($field['options'])) {
                      foreach ($field['options'] as $option) {
                        $canonical_time = zippio_normalize_time_option_value((string) ($option['value'] ?? ''));
                        if ($canonical_time === null) {
                          continue;
                        }

                        $enabledDays = !empty($option['enabled_days']) ? $option['enabled_days'] : [1, 2, 3, 4, 5, 6, 0];
                        $enabledDaysJson = esc_attr(json_encode($enabledDays));
                        $time_label = zippio_format_time_option_label($canonical_time, $time_display_format);
                        echo '<option value="'.esc_attr($canonical_time).'"'.
                            (!empty($option['note']) ? ' data-note="'.esc_attr($option['note']).'"' : '').
                            ' data-enabled-days="'.$enabledDaysJson.'">'.
                            esc_html($time_label).
                            '</option>';
                      }
                    }
                    echo '</select>';
                  echo '</div>';
                  if (!empty($field['options'])) {
                    foreach ($field['options'] as $index => $option) {
                      if (!empty($option['note'])) {
                        echo '<div class="zippio-field__note" data-index="'.($index + 1).'" style="display:none">'.esc_html($option['note']).'</div>';
                      }
                    }
                  }
                  break;

                case 'textarea':
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    echo '<textarea class="zippio-input" name="'.esc_attr($field['variable']).'" placeholder="'.(!empty($field['placeholder']) ? esc_attr($field['placeholder']) : '').'" rows="4"'.$validation_attrs.'></textarea>';
                  echo '</div>';
                  break;

                case 'date':
                  echo '<div class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</div>';
                  echo '<div class="zippio-field__input">';
                    // Create a data attribute with allowed days of the week
                    $enabledDays = !empty($field['enabled_days']) ? $field['enabled_days'] : [1, 2, 3, 4, 5, 6, 0];
                    $enabledDaysJson = esc_attr(json_encode($enabledDays));
                    $no_same_day = !empty($field['no_same_day'])
                      && ($field['no_same_day'] === true || $field['no_same_day'] === 1 || $field['no_same_day'] === '1');
                    echo '<input class="zippio-input js-zippio-datepicker" type="text" name="'.esc_attr($field['variable']).'" data-enabled-days="'.$enabledDaysJson.'" data-no-same-day="'.($no_same_day ? '1' : '0').'" />';
                  echo '</div>';
                  break;

                case 'file':
                  $file_field_id = 'zippio-form-'.(!empty($form->id) ? esc_attr($form->id) : '').'-'.(!empty($field['variable']) ? esc_attr($field['variable']) : '');
                  echo '<label for="'.$file_field_id.'" class="zippio-field__label">'.(!empty($field['label']) ? esc_html($field['label']) : '').'</label>';
                    echo '<div class="zippio-field__input">';
                    echo '<input id="'.$file_field_id.'" class="zippio-input-file" type="file" name="'.esc_attr($field['variable']).'"'.$validation_attrs.' multiple />';
                  echo '</div>';
                  break;

                case 'editor':
                  if (!empty($field['content'])) {
                    echo '<div class="zippio-content">'.wp_kses_post($field['content']).'</div>';
                  }
                  break;
              }
              ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="zippio-submit-wrapper">
      <button class="zippio-submit" type="submit">Send</button>
    </div>
  </form>
</div>
