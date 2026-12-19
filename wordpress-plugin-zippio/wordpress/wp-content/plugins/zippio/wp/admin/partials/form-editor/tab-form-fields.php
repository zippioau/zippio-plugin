<?php

defined('ABSPATH') || exit;

if (!isset($availableFieldTypes) || !is_array($availableFieldTypes)) {
  $availableFieldTypes = Zippio_Field_Types_Schema::get_field_type_labels();
}

if (!isset($formData) || !is_array($formData)) {
  $formData = zippio_get_form_editor_data(isset($form) ? $form : null);
}

?>
<!-- Form Tab Content -->
<div class="js-tab-content" data-tab="form">
  <div class="zippio-section zippio-section--form-name">
    <table class="form-table zippio-form-table">
      <tr>
        <th scope="row" class="zippio-form-table__label zippio-form-name__label">Form name</th>
        <td class="zippio-form-table__cell">
          <input type="text" name="name" value="<?php echo esc_attr($formData['name']); ?>" class="regular-text zippio-form-name__input" required />
        </td>
      </tr>
    </table>
  </div>
  <div class="zippio-section">
    <h3 class="zippio-section__title">Form fields</h3>
    <div class="zippio-panel">
      <div class="js-sortable-fields zippio-fields">
        <!-- Fields will be added here via JavaScript -->
      </div>
      <div class="zippio-fields__toolbar">
        <select id="field-type-select" class="zippio-fields__select">
          <option value="">Select field type...</option>
          <?php foreach ($availableFieldTypes as $fieldType => $fieldName): ?>
            <option value="<?php echo $fieldType; ?>"><?php echo $fieldName; ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="js-add-field-btn button button-primary zippio-fields__button">Add Field</button>
      </div>
    </div>
  </div>
</div>
