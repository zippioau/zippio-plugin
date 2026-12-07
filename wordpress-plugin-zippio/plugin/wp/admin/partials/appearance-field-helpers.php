<?php

defined('ABSPATH') || exit;

/**
 * @param string $color Stored color value.
 */
function zippio_appearance_hex_for_picker(string $color): string {
  $color = trim($color);

  if (preg_match('/^#([0-9a-f]{3})$/i', $color, $matches) === 1) {
    $chars = str_split(strtolower($matches[1]));

    return '#'.$chars[0].$chars[0].$chars[1].$chars[1].$chars[2].$chars[2];
  }

  if (preg_match('/^#([0-9a-f]{6})$/i', $color) === 1) {
    return strtolower($color);
  }

  return '#000000';
}

/**
 * @param string $id Control id.
 * @param string $path Appearance field path.
 * @param string $value Current value.
 */
function zippio_appearance_render_color_field(string $id, string $path, string $value): void {
  ?>
  <div class="zippio-appearance__color-field">
    <input
      type="color"
      class="js-appearance-color-picker"
      data-appearance-color-target="<?php echo esc_attr($path); ?>"
      value="<?php echo esc_attr(zippio_appearance_hex_for_picker($value)); ?>"
      aria-label="<?php echo esc_attr(sprintf(/* translators: %s: color field name */ __('Pick %s', 'zippio'), $path)); ?>"
    />
    <input
      type="text"
      id="<?php echo esc_attr($id); ?>"
      class="regular-text js-appearance-control"
      data-appearance-field="<?php echo esc_attr($path); ?>"
      data-appearance-field-type="color"
      value="<?php echo esc_attr($value); ?>"
    />
  </div>
  <?php
}

/**
 * @param string $id Control id.
 * @param string $path Appearance field path.
 * @param string $label Visible label.
 * @param bool $checked Whether the side is enabled.
 */
function zippio_appearance_render_frame_side_toggle(
  string $id,
  string $path,
  string $label,
  bool $checked,
): void {
  ?>
  <label class="zippio-appearance__frame-side" for="<?php echo esc_attr($id); ?>">
    <input
      type="checkbox"
      id="<?php echo esc_attr($id); ?>"
      class="js-appearance-control"
      data-appearance-field="<?php echo esc_attr($path); ?>"
      data-appearance-field-type="boolean"
      <?php checked($checked); ?>
    />
    <span><?php echo esc_html($label); ?></span>
  </label>
  <?php
}

/**
 * @param string $id_prefix Control id prefix.
 * @param string $field_prefix Appearance field path prefix (e.g. fields, buttons).
 * @param array<string, mixed> $group_settings Settings group containing border* keys.
 */
function zippio_appearance_render_border_sides(
  string $id_prefix,
  string $field_prefix,
  array $group_settings,
): void {
  $sides = [
    'Top' => __('Top', 'zippio'),
    'Right' => __('Right', 'zippio'),
    'Bottom' => __('Bottom', 'zippio'),
    'Left' => __('Left', 'zippio'),
  ];

  echo '<div class="zippio-appearance__frame-sides">';
  foreach ($sides as $suffix => $label) {
    $key = 'border'.$suffix;
    zippio_appearance_render_frame_side_toggle(
      $id_prefix.'-'.$suffix,
      $field_prefix.'.'.$key,
      $label,
      (bool) ($group_settings[$key] ?? false)
    );
  }
  echo '</div>';
}

/**
 * @param array<string, mixed> $values
 */
function zippio_appearance_normalize_box_spacing(array $values): array {
  if (isset($values['top'], $values['right'], $values['bottom'], $values['left'])) {
    return [
      'top' => (string) $values['top'],
      'right' => (string) $values['right'],
      'bottom' => (string) $values['bottom'],
      'left' => (string) $values['left'],
    ];
  }

  return ['top' => '', 'right' => '', 'bottom' => '', 'left' => ''];
}

/**
 * @param string $label Row label.
 * @param string $id_prefix Control id prefix.
 * @param string $path_prefix Appearance field path prefix (e.g. general.margin).
 * @param array<string, mixed> $values Side values.
 */
function zippio_appearance_render_box_spacing_row(
  string $label,
  string $id_prefix,
  string $path_prefix,
  array $values,
): void {
  $spacing = zippio_appearance_normalize_box_spacing($values);
  $sides = [
    'top' => __('Top', 'zippio'),
    'right' => __('Right', 'zippio'),
    'bottom' => __('Bottom', 'zippio'),
    'left' => __('Left', 'zippio'),
  ];
  ?>
  <tr>
    <th scope="row" class="zippio-form-table__label"><?php echo esc_html($label); ?></th>
    <td class="zippio-form-table__cell">
      <div class="zippio-appearance__box-spacing">
        <?php foreach ($sides as $side => $side_label): ?>
          <label class="zippio-appearance__box-spacing-side" for="<?php echo esc_attr($id_prefix.'-'.$side); ?>">
            <span class="zippio-appearance__box-spacing-side-label"><?php echo esc_html($side_label); ?></span>
            <input
              type="text"
              id="<?php echo esc_attr($id_prefix.'-'.$side); ?>"
              class="small-text zippio-appearance__box-spacing-side-input js-appearance-control"
              data-appearance-field="<?php echo esc_attr($path_prefix.'.'.$side); ?>"
              value="<?php echo esc_attr($spacing[$side]); ?>"
            />
          </label>
        <?php endforeach; ?>
      </div>
    </td>
  </tr>
  <?php
}

/**
 * @param list<string> $name_keys Option name path segments after the option name.
 * @param array<string, mixed> $values Side values.
 */
function zippio_settings_render_box_spacing_row(
  string $label,
  string $option_name,
  array $name_keys,
  array $values,
): void {
  $spacing = zippio_appearance_normalize_box_spacing($values);
  $sides = [
    'top' => __('Top', 'zippio'),
    'right' => __('Right', 'zippio'),
    'bottom' => __('Bottom', 'zippio'),
    'left' => __('Left', 'zippio'),
  ];
  ?>
  <tr>
    <th scope="row"><?php echo esc_html($label); ?></th>
    <td>
      <div class="zippio-appearance__box-spacing">
        <?php foreach ($sides as $side => $side_label): ?>
          <label class="zippio-appearance__box-spacing-side">
            <span class="zippio-appearance__box-spacing-side-label"><?php echo esc_html($side_label); ?></span>
            <input
              type="text"
              name="<?php echo esc_attr($option_name.'['.implode('][', $name_keys).']['.$side.']'); ?>"
              value="<?php echo esc_attr($spacing[$side]); ?>"
              class="small-text zippio-appearance__box-spacing-side-input"
            />
          </label>
        <?php endforeach; ?>
      </div>
    </td>
  </tr>
  <?php
}

/**
 * @param bool $include_named_weights Include "normal" and "bold".
 */
function zippio_appearance_render_font_weight_select(
  string $id,
  string $path,
  string $current,
  bool $include_named_weights = false,
): void {
  $weights = ['inherit', '100', '200', '300', '400', '500', '600', '700', '800', '900'];
  if ($include_named_weights) {
    $weights[] = 'normal';
    $weights[] = 'bold';
  }
  ?>
  <select id="<?php echo esc_attr($id); ?>" class="zippio-select js-appearance-control" data-appearance-field="<?php echo esc_attr($path); ?>">
    <?php foreach ($weights as $weight): ?>
      <option value="<?php echo esc_attr($weight); ?>" <?php selected($current, $weight); ?>><?php echo esc_html($weight); ?></option>
    <?php endforeach; ?>
  </select>
  <?php
}
