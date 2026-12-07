<?php

defined('ABSPATH') || exit;

require_once ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-field-helpers.php';

if (!isset($appearance_settings) || !is_array($appearance_settings)) {
  $appearance_settings = Zippio_Form_Appearance::get_defaults();
}

$appearance_input_name = isset($appearance_input_name) && is_string($appearance_input_name)
  ? $appearance_input_name
  : 'appearance';
$appearance_show_reset = isset($appearance_show_reset) ? (bool) $appearance_show_reset : true;
$appearance_wrap_form_editor_tab = !isset($appearance_wrap_form_editor_tab) || (bool) $appearance_wrap_form_editor_tab;
$appearance_current_theme = isset($appearance_settings['theme']) && is_string($appearance_settings['theme'])
  ? $appearance_settings['theme']
  : Zippio_Form_Appearance::THEME_MINIMAL;
$appearance_brand_color = isset($appearance_settings['brandColor']) && is_string($appearance_settings['brandColor'])
  ? $appearance_settings['brandColor']
  : '';
$appearance_look_choices = [
  Zippio_Form_Appearance::THEME_MINIMAL => __('Minimal', 'zippio'),
  Zippio_Form_Appearance::THEME_MODERN => __('Modern', 'zippio'),
  Zippio_Form_Appearance::THEME_CLASSIC => __('Classic', 'zippio'),
  Zippio_Form_Appearance::THEME_CUSTOM => __('Custom', 'zippio'),
];
$appearance_brand_swatches = Zippio_Form_Appearance_Brand::brand_swatches();
if (!isset($appearance_theme_palette) || !is_array($appearance_theme_palette)) {
  $appearance_theme_palette = zippio_get_theme_color_palette();
}
$appearance_normalized_brand = $appearance_brand_color !== ''
  ? Zippio_Form_Appearance_Brand::normalize_brand_hex($appearance_brand_color)
  : null;

$appearance_open_wrapper = static function () use ($appearance_wrap_form_editor_tab): void {
  if ($appearance_wrap_form_editor_tab) {
    echo '<div class="js-tab-content zippio-hidden" data-tab="appearance">';
  }
};

$appearance_close_wrapper = static function () use ($appearance_wrap_form_editor_tab): void {
  if ($appearance_wrap_form_editor_tab) {
    echo '</div>';
  }
};

$appearance_open_wrapper();
?>

  <div id="zippio-appearance-panel" class="zippio-appearance">
    <div class="zippio-appearance__layout">
      <div class="zippio-appearance__settings">
        <?php if ($appearance_show_reset): ?>
        <div class="zippio-appearance__toolbar">
          <div class="zippio-appearance__toolbar-group">
            <button type="button" class="button js-appearance-reset">
              <?php esc_html_e('Reset to default', 'zippio'); ?>
            </button>
          </div>
        </div>
        <?php endif; ?>

        <div class="zippio-appearance__look-brand" role="group" aria-label="<?php esc_attr_e('Form styles and brand color', 'zippio'); ?>">
          <div class="zippio-appearance__look-brand-row">
            <span class="zippio-appearance__label" id="zippio-appearance-look-label"><?php esc_html_e('Styles', 'zippio'); ?></span>
            <div class="zippio-appearance__look-choices" role="group" aria-labelledby="zippio-appearance-look-label">
              <?php foreach ($appearance_look_choices as $look_slug => $look_label): ?>
                <?php
                $look_active = $appearance_current_theme === $look_slug;
                ?>
                <button
                  type="button"
                  class="button js-appearance-look<?php echo $look_active ? ' zippio-appearance__look--active' : ''; ?>"
                  data-appearance-look="<?php echo esc_attr($look_slug); ?>"
                  aria-pressed="<?php echo $look_active ? 'true' : 'false'; ?>"
                >
                  <?php echo esc_html($look_label); ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="zippio-appearance__look-brand-row">
            <label class="zippio-appearance__label" for="appearance-brand-hex"><?php esc_html_e('Brand color', 'zippio'); ?></label>
            <div class="zippio-appearance__brand-controls">
              <div class="zippio-appearance__color-field">
                <input
                  type="color"
                  class="js-appearance-brand-picker"
                  value="<?php echo esc_attr(zippio_appearance_hex_for_picker($appearance_brand_color !== '' ? $appearance_brand_color : '#000000')); ?>"
                  aria-label="<?php esc_attr_e('Pick brand color', 'zippio'); ?>"
                />
                <input
                  type="text"
                  id="appearance-brand-hex"
                  class="regular-text js-appearance-brand-hex"
                  value="<?php echo esc_attr($appearance_brand_color); ?>"
                  placeholder="#000000"
                  spellcheck="false"
                  autocomplete="off"
                />
              </div>
              <div class="zippio-appearance__brand-swatches" role="group" aria-label="<?php esc_attr_e('Brand color swatches', 'zippio'); ?>">
                <?php foreach ($appearance_brand_swatches as $swatch_hex): ?>
                  <?php
                  $swatch_pressed = $appearance_normalized_brand !== null
                    && Zippio_Form_Appearance_Brand::normalize_brand_hex($swatch_hex) === $appearance_normalized_brand;
                  ?>
                  <button
                    type="button"
                    class="zippio-appearance__brand-swatch js-appearance-brand-swatch"
                    data-brand-hex="<?php echo esc_attr($swatch_hex); ?>"
                    style="<?php echo esc_attr('background-color: ' . $swatch_hex); ?>"
                    aria-pressed="<?php echo $swatch_pressed ? 'true' : 'false'; ?>"
                    aria-label="<?php echo esc_attr(sprintf(/* translators: %s: hex color */ __('Brand color %s', 'zippio'), $swatch_hex)); ?>"
                  ></button>
                <?php endforeach; ?>
              </div>

              <div class="zippio-appearance__match-website">
                <span class="zippio-appearance__label"><?php esc_html_e('Match my website', 'zippio'); ?></span>
                <?php if ($appearance_theme_palette === []): ?>
                  <p class="description zippio-appearance__palette-empty">
                    <?php esc_html_e('This theme has no color palette. The current color is unchanged.', 'zippio'); ?>
                  </p>
                <?php else: ?>
                  <div class="zippio-appearance__palette-chips" role="group" aria-label="<?php esc_attr_e('Theme palette colors', 'zippio'); ?>">
                    <?php foreach ($appearance_theme_palette as $palette_entry): ?>
                      <?php
                      $chip_color = is_array($palette_entry) && isset($palette_entry['color']) && is_string($palette_entry['color'])
                        ? $palette_entry['color']
                        : '';
                      $chip_name = is_array($palette_entry) && isset($palette_entry['name']) && is_string($palette_entry['name'])
                        ? $palette_entry['name']
                        : '';
                      $chip_label = $chip_name !== '' ? $chip_name : $chip_color;
                      if ($chip_color === '') {
                        continue;
                      }
                      ?>
                      <button
                        type="button"
                        class="zippio-appearance__palette-chip js-appearance-palette-chip"
                        data-brand-hex="<?php echo esc_attr($chip_color); ?>"
                        style="<?php echo esc_attr('background-color: ' . $chip_color); ?>"
                        aria-label="<?php echo esc_attr(sprintf(/* translators: %s: palette color label */ __('Theme color %s', 'zippio'), $chip_label)); ?>"
                      >
                        <span class="screen-reader-text"><?php echo esc_html($chip_label); ?></span>
                      </button>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="zippio-tabs zippio-appearance__sub-tabs">
          <div class="zippio-tabs__nav">
            <div class="zippio-tabs__list">
              <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="appearance-general">
                <?php esc_html_e('General', 'zippio'); ?>
              </button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-labels">
                <?php esc_html_e('Labels', 'zippio'); ?>
              </button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-inputs">
                <?php esc_html_e('Inputs', 'zippio'); ?>
              </button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-buttons">
                <?php esc_html_e('Buttons', 'zippio'); ?>
              </button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-messages">
                <?php esc_html_e('Messages', 'zippio'); ?>
              </button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-css">
                <?php esc_html_e('CSS', 'zippio'); ?>
              </button>
            </div>
          </div>

          <div class="js-tab-content" data-tab="appearance-general">
            <div class="zippio-panel zippio-appearance__panel">
              <table class="form-table zippio-form-table">
                <?php
                zippio_appearance_render_box_spacing_row(
                  __('Margin', 'zippio'),
                  'appearance-general-margin',
                  'general.margin',
                  is_array($appearance_settings['general']['margin'] ?? null) ? $appearance_settings['general']['margin'] : []
                );
                zippio_appearance_render_box_spacing_row(
                  __('Padding', 'zippio'),
                  'appearance-general-padding',
                  'general.padding',
                  is_array($appearance_settings['general']['padding'] ?? null) ? $appearance_settings['general']['padding'] : []
                );
                ?>
                <tr>
                  <th scope="row" class="zippio-form-table__label">
                    <label for="appearance-general-max-width"><?php esc_html_e('Max width', 'zippio'); ?></label>
                  </th>
                  <td class="zippio-form-table__cell">
                    <input type="text" id="appearance-general-max-width" class="regular-text js-appearance-control" data-appearance-field="general.maxWidth" value="<?php echo esc_attr((string) ($appearance_settings['general']['maxWidth'] ?? '')); ?>" placeholder="inherit" />
                  </td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label">
                    <label for="appearance-general-alignment"><?php esc_html_e('Alignment', 'zippio'); ?></label>
                  </th>
                  <td class="zippio-form-table__cell">
                    <select id="appearance-general-alignment" class="zippio-select js-appearance-control" data-appearance-field="general.alignment">
                      <option value="left" <?php selected($appearance_settings['general']['alignment'] ?? '', 'left'); ?>><?php esc_html_e('Left', 'zippio'); ?></option>
                      <option value="center" <?php selected($appearance_settings['general']['alignment'] ?? '', 'center'); ?>><?php esc_html_e('Center', 'zippio'); ?></option>
                      <option value="right" <?php selected($appearance_settings['general']['alignment'] ?? '', 'right'); ?>><?php esc_html_e('Right', 'zippio'); ?></option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-font-family"><?php esc_html_e('Font family', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-styles-font-family" class="large-text js-appearance-control" data-appearance-field="styles.fontFamily" value="<?php echo esc_attr((string) ($appearance_settings['styles']['fontFamily'] ?? '')); ?>" placeholder="inherit" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-font-size"><?php esc_html_e('Font size', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-styles-font-size" class="regular-text js-appearance-control" data-appearance-field="styles.fontSize" value="<?php echo esc_attr((string) ($appearance_settings['styles']['fontSize'] ?? '')); ?>" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-frame-color"><?php esc_html_e('Border color', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-styles-frame-color', 'styles.frameBorderColor', (string) ($appearance_settings['styles']['frameBorderColor'] ?? '')); ?></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-frame-width"><?php esc_html_e('Border width', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-styles-frame-width" class="regular-text js-appearance-control" data-appearance-field="styles.frameBorderWidth" value="<?php echo esc_attr((string) ($appearance_settings['styles']['frameBorderWidth'] ?? '')); ?>" placeholder="1px" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><?php esc_html_e('Border sides', 'zippio'); ?></th>
                  <td class="zippio-form-table__cell">
                    <div class="zippio-appearance__frame-sides">
                      <?php
                      zippio_appearance_render_frame_side_toggle(
                        'appearance-styles-frame-top',
                        'styles.frameBorderTop',
                        __('Top', 'zippio'),
                        (bool) ($appearance_settings['styles']['frameBorderTop'] ?? false)
                      );
                      zippio_appearance_render_frame_side_toggle(
                        'appearance-styles-frame-right',
                        'styles.frameBorderRight',
                        __('Right', 'zippio'),
                        (bool) ($appearance_settings['styles']['frameBorderRight'] ?? false)
                      );
                      zippio_appearance_render_frame_side_toggle(
                        'appearance-styles-frame-bottom',
                        'styles.frameBorderBottom',
                        __('Bottom', 'zippio'),
                        (bool) ($appearance_settings['styles']['frameBorderBottom'] ?? false)
                      );
                      zippio_appearance_render_frame_side_toggle(
                        'appearance-styles-frame-left',
                        'styles.frameBorderLeft',
                        __('Left', 'zippio'),
                        (bool) ($appearance_settings['styles']['frameBorderLeft'] ?? false)
                      );
                      ?>
                    </div>
                  </td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-border-radius"><?php esc_html_e('Border radius', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-styles-border-radius" class="regular-text js-appearance-control" data-appearance-field="styles.borderRadius" value="<?php echo esc_attr((string) ($appearance_settings['styles']['borderRadius'] ?? '')); ?>" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-field-gap"><?php esc_html_e('Gap between fields', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-styles-field-gap" class="regular-text js-appearance-control" data-appearance-field="styles.fieldGap" value="<?php echo esc_attr((string) ($appearance_settings['styles']['fieldGap'] ?? '')); ?>" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-general-button-gap"><?php esc_html_e('Gap before button', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-general-button-gap" class="regular-text js-appearance-control" data-appearance-field="general.buttonGap" value="<?php echo esc_attr((string) ($appearance_settings['general']['buttonGap'] ?? '')); ?>" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-general-message-gap"><?php esc_html_e('Gap before message', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><input type="text" id="appearance-general-message-gap" class="regular-text js-appearance-control" data-appearance-field="general.messageGap" value="<?php echo esc_attr((string) ($appearance_settings['general']['messageGap'] ?? '')); ?>" /></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-background"><?php esc_html_e('Background color', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-styles-background', 'styles.backgroundColor', (string) ($appearance_settings['styles']['backgroundColor'] ?? '')); ?></td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-styles-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-styles-text', 'styles.textColor', (string) ($appearance_settings['styles']['textColor'] ?? '')); ?></td>
                </tr>
              </table>
            </div>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-labels">
            <div class="zippio-panel zippio-appearance__panel">
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-labels-font-size"><?php esc_html_e('Font size', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-labels-font-size" class="regular-text js-appearance-control" data-appearance-field="fields.labelFontSize" value="<?php echo esc_attr((string) ($appearance_settings['fields']['labelFontSize'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-labels-line-height"><?php esc_html_e('Line height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-labels-line-height" class="regular-text js-appearance-control" data-appearance-field="fields.labelLineHeight" value="<?php echo esc_attr((string) ($appearance_settings['fields']['labelLineHeight'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-labels-font-weight"><?php esc_html_e('Font weight', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell">
                    <?php zippio_appearance_render_font_weight_select(
                      'appearance-labels-font-weight',
                      'fields.labelFontWeight',
                      (string) ($appearance_settings['fields']['labelFontWeight'] ?? '')
                    ); ?>
                  </td>
                </tr>
              </table>
            </div>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-inputs">
            <div class="zippio-panel zippio-appearance__panel">
              <table class="form-table zippio-form-table">
                <?php
                zippio_appearance_render_box_spacing_row(
                  __('Padding', 'zippio'),
                  'appearance-inputs-padding',
                  'fields.inputPadding',
                  is_array($appearance_settings['fields']['inputPadding'] ?? null) ? $appearance_settings['fields']['inputPadding'] : []
                );
                ?>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-font-size"><?php esc_html_e('Font size', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-font-size" class="regular-text js-appearance-control" data-appearance-field="fields.inputFontSize" value="<?php echo esc_attr((string) ($appearance_settings['fields']['inputFontSize'] ?? '')); ?>" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-line-height"><?php esc_html_e('Line height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-line-height" class="regular-text js-appearance-control" data-appearance-field="fields.inputLineHeight" value="<?php echo esc_attr((string) ($appearance_settings['fields']['inputLineHeight'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-font-weight"><?php esc_html_e('Font weight', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell">
                    <?php zippio_appearance_render_font_weight_select(
                      'appearance-inputs-font-weight',
                      'fields.inputFontWeight',
                      (string) ($appearance_settings['fields']['inputFontWeight'] ?? ''),
                      true
                    ); ?>
                  </td>
                </tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-width"><?php esc_html_e('Width', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-width" class="regular-text js-appearance-control" data-appearance-field="fields.inputWidth" value="<?php echo esc_attr((string) ($appearance_settings['fields']['inputWidth'] ?? '')); ?>" placeholder="100%" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-min-width"><?php esc_html_e('Min width', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-min-width" class="regular-text js-appearance-control" data-appearance-field="fields.inputMinWidth" value="<?php echo esc_attr((string) ($appearance_settings['fields']['inputMinWidth'] ?? '')); ?>" placeholder="auto" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-height"><?php esc_html_e('Height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-height" class="regular-text js-appearance-control" data-appearance-field="fields.inputHeight" value="<?php echo esc_attr((string) ($appearance_settings['fields']['inputHeight'] ?? '')); ?>" placeholder="auto" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-min-height"><?php esc_html_e('Min height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-min-height" class="regular-text js-appearance-control" data-appearance-field="fields.inputMinHeight" value="<?php echo esc_attr((string) ($appearance_settings['fields']['inputMinHeight'] ?? '')); ?>" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-border-width"><?php esc_html_e('Border width', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-border-width" class="regular-text js-appearance-control" data-appearance-field="fields.borderWidth" value="<?php echo esc_attr((string) ($appearance_settings['fields']['borderWidth'] ?? '')); ?>" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-border-color"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-border-color', 'fields.borderColor', (string) ($appearance_settings['fields']['borderColor'] ?? '')); ?></td></tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><?php esc_html_e('Border sides', 'zippio'); ?></th>
                  <td class="zippio-form-table__cell">
                    <?php zippio_appearance_render_border_sides('appearance-inputs-border', 'fields', (array) ($appearance_settings['fields'] ?? [])); ?>
                  </td>
                </tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-background"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-background', 'fields.backgroundColor', (string) ($appearance_settings['fields']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-placeholder"><?php esc_html_e('Placeholder color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-placeholder', 'fields.placeholderColor', (string) ($appearance_settings['fields']['placeholderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-box-shadow"><?php esc_html_e('Box shadow', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-box-shadow" class="regular-text js-appearance-control" data-appearance-field="fields.boxShadow" value="<?php echo esc_attr((string) ($appearance_settings['fields']['boxShadow'] ?? '')); ?>" placeholder="none" /></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Hover state', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-hover-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-hover-border', 'fields.hover.borderColor', (string) ($appearance_settings['fields']['hover']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-hover-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-hover-text', 'fields.hover.textColor', (string) ($appearance_settings['fields']['hover']['textColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-hover-shadow"><?php esc_html_e('Box shadow', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-hover-shadow" class="regular-text js-appearance-control" data-appearance-field="fields.hover.boxShadow" value="<?php echo esc_attr((string) ($appearance_settings['fields']['hover']['boxShadow'] ?? '')); ?>" placeholder="none" /></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Active state', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-active-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-active-border', 'fields.active.borderColor', (string) ($appearance_settings['fields']['active']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-active-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-active-text', 'fields.active.textColor', (string) ($appearance_settings['fields']['active']['textColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-active-shadow"><?php esc_html_e('Box shadow', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-active-shadow" class="regular-text js-appearance-control" data-appearance-field="fields.active.boxShadow" value="<?php echo esc_attr((string) ($appearance_settings['fields']['active']['boxShadow'] ?? '')); ?>" placeholder="none" /></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Error state', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-error-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-error-border', 'fields.error.borderColor', (string) ($appearance_settings['fields']['error']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-error-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-inputs-error-text', 'fields.error.textColor', (string) ($appearance_settings['fields']['error']['textColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-inputs-error-shadow"><?php esc_html_e('Box shadow', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-inputs-error-shadow" class="regular-text js-appearance-control" data-appearance-field="fields.error.boxShadow" value="<?php echo esc_attr((string) ($appearance_settings['fields']['error']['boxShadow'] ?? '')); ?>" placeholder="none" /></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Calendar', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-background"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-background', 'calendar.backgroundColor', (string) ($appearance_settings['calendar']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-selected-day-background"><?php esc_html_e('Selected day background', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-selected-day-background', 'calendar.selectedDayBackground', (string) ($appearance_settings['calendar']['selectedDayBackground'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-selected-day"><?php esc_html_e('Selected day text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-selected-day', 'calendar.selectedDayColor', (string) ($appearance_settings['calendar']['selectedDayColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-today-background"><?php esc_html_e('Current day background', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-today-background', 'calendar.todayBackground', (string) ($appearance_settings['calendar']['todayBackground'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-today"><?php esc_html_e('Current day text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-today', 'calendar.todayColor', (string) ($appearance_settings['calendar']['todayColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-day-hover-background"><?php esc_html_e('Day hover background', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-day-hover-background', 'calendar.dayHoverBackground', (string) ($appearance_settings['calendar']['dayHoverBackground'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-calendar-day-hover"><?php esc_html_e('Day hover text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-calendar-day-hover', 'calendar.dayHoverColor', (string) ($appearance_settings['calendar']['dayHoverColor'] ?? '')); ?></td></tr>
              </table>
            </div>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-buttons">
            <div class="zippio-panel zippio-appearance__panel">
              <table class="form-table zippio-form-table">
                <?php
                zippio_appearance_render_box_spacing_row(
                  __('Padding', 'zippio'),
                  'appearance-buttons-padding',
                  'buttons.padding',
                  is_array($appearance_settings['buttons']['padding'] ?? null) ? $appearance_settings['buttons']['padding'] : []
                );
                ?>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-width"><?php esc_html_e('Width', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-width" class="regular-text js-appearance-control" data-appearance-field="buttons.width" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['width'] ?? '')); ?>" placeholder="100%" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-min-width"><?php esc_html_e('Min width', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-min-width" class="regular-text js-appearance-control" data-appearance-field="buttons.minWidth" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['minWidth'] ?? '')); ?>" placeholder="auto" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-height"><?php esc_html_e('Height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-height" class="regular-text js-appearance-control" data-appearance-field="buttons.height" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['height'] ?? '')); ?>" placeholder="auto" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-min-height"><?php esc_html_e('Min height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-min-height" class="regular-text js-appearance-control" data-appearance-field="buttons.minHeight" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['minHeight'] ?? '')); ?>" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-font-size"><?php esc_html_e('Font size', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-font-size" class="regular-text js-appearance-control" data-appearance-field="buttons.fontSize" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['fontSize'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-line-height"><?php esc_html_e('Line height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-line-height" class="regular-text js-appearance-control" data-appearance-field="buttons.lineHeight" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['lineHeight'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-font-weight"><?php esc_html_e('Font weight', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell">
                    <?php zippio_appearance_render_font_weight_select(
                      'appearance-buttons-font-weight',
                      'buttons.fontWeight',
                      (string) ($appearance_settings['buttons']['fontWeight'] ?? ''),
                      true
                    ); ?>
                  </td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-text-transform"><?php esc_html_e('Text transform', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell">
                    <select id="appearance-buttons-text-transform" class="zippio-select js-appearance-control" data-appearance-field="buttons.textTransform">
                      <option value="none" <?php selected($appearance_settings['buttons']['textTransform'] ?? '', 'none'); ?>><?php esc_html_e('None', 'zippio'); ?></option>
                      <option value="uppercase" <?php selected($appearance_settings['buttons']['textTransform'] ?? '', 'uppercase'); ?>><?php esc_html_e('Uppercase', 'zippio'); ?></option>
                      <option value="lowercase" <?php selected($appearance_settings['buttons']['textTransform'] ?? '', 'lowercase'); ?>><?php esc_html_e('Lowercase', 'zippio'); ?></option>
                      <option value="capitalize" <?php selected($appearance_settings['buttons']['textTransform'] ?? '', 'capitalize'); ?>><?php esc_html_e('Capitalize', 'zippio'); ?></option>
                    </select>
                  </td>
                </tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-border-width"><?php esc_html_e('Border width', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-border-width" class="regular-text js-appearance-control" data-appearance-field="buttons.borderWidth" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['borderWidth'] ?? '')); ?>" placeholder="1px" /></td></tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><?php esc_html_e('Border sides', 'zippio'); ?></th>
                  <td class="zippio-form-table__cell">
                    <?php zippio_appearance_render_border_sides('appearance-buttons-border', 'buttons', (array) ($appearance_settings['buttons'] ?? [])); ?>
                  </td>
                </tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-border-radius"><?php esc_html_e('Border radius', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-buttons-border-radius" class="regular-text js-appearance-control" data-appearance-field="buttons.borderRadius" value="<?php echo esc_attr((string) ($appearance_settings['buttons']['borderRadius'] ?? '')); ?>" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-normal-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-normal-border', 'buttons.normal.borderColor', (string) ($appearance_settings['buttons']['normal']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-normal-bg"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-normal-bg', 'buttons.normal.backgroundColor', (string) ($appearance_settings['buttons']['normal']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-normal-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-normal-text', 'buttons.normal.textColor', (string) ($appearance_settings['buttons']['normal']['textColor'] ?? '')); ?></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Hover state', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-hover-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-hover-border', 'buttons.hover.borderColor', (string) ($appearance_settings['buttons']['hover']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-hover-bg"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-hover-bg', 'buttons.hover.backgroundColor', (string) ($appearance_settings['buttons']['hover']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-hover-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-hover-text', 'buttons.hover.textColor', (string) ($appearance_settings['buttons']['hover']['textColor'] ?? '')); ?></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Active state', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-active-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-active-border', 'buttons.active.borderColor', (string) ($appearance_settings['buttons']['active']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-active-bg"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-active-bg', 'buttons.active.backgroundColor', (string) ($appearance_settings['buttons']['active']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-buttons-active-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-buttons-active-text', 'buttons.active.textColor', (string) ($appearance_settings['buttons']['active']['textColor'] ?? '')); ?></td></tr>
              </table>
            </div>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-messages">
            <div class="zippio-panel zippio-appearance__panel">
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-font-size"><?php esc_html_e('Font size', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-messages-font-size" class="regular-text js-appearance-control" data-appearance-field="messages.fontSize" value="<?php echo esc_attr((string) ($appearance_settings['messages']['fontSize'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-line-height"><?php esc_html_e('Line height', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><input type="text" id="appearance-messages-line-height" class="regular-text js-appearance-control" data-appearance-field="messages.lineHeight" value="<?php echo esc_attr((string) ($appearance_settings['messages']['lineHeight'] ?? '')); ?>" placeholder="inherit" /></td></tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label"><label for="appearance-messages-font-weight"><?php esc_html_e('Font weight', 'zippio'); ?></label></th>
                  <td class="zippio-form-table__cell">
                    <?php zippio_appearance_render_font_weight_select(
                      'appearance-messages-font-weight',
                      'messages.fontWeight',
                      (string) ($appearance_settings['messages']['fontWeight'] ?? ''),
                      true
                    ); ?>
                  </td>
                </tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Success message', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-success-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-messages-success-border', 'messages.success.borderColor', (string) ($appearance_settings['messages']['success']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-success-bg"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-messages-success-bg', 'messages.success.backgroundColor', (string) ($appearance_settings['messages']['success']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-success-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-messages-success-text', 'messages.success.textColor', (string) ($appearance_settings['messages']['success']['textColor'] ?? '')); ?></td></tr>
              </table>

              <h4 class="zippio-appearance__subsection-title"><?php esc_html_e('Error message', 'zippio'); ?></h4>
              <table class="form-table zippio-form-table">
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-error-border"><?php esc_html_e('Border color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-messages-error-border', 'messages.error.borderColor', (string) ($appearance_settings['messages']['error']['borderColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-error-bg"><?php esc_html_e('Background color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-messages-error-bg', 'messages.error.backgroundColor', (string) ($appearance_settings['messages']['error']['backgroundColor'] ?? '')); ?></td></tr>
                <tr><th scope="row" class="zippio-form-table__label"><label for="appearance-messages-error-text"><?php esc_html_e('Text color', 'zippio'); ?></label></th><td class="zippio-form-table__cell"><?php zippio_appearance_render_color_field('appearance-messages-error-text', 'messages.error.textColor', (string) ($appearance_settings['messages']['error']['textColor'] ?? '')); ?></td></tr>
              </table>
            </div>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-css">
            <div class="zippio-panel zippio-appearance__panel">
              <table class="form-table zippio-form-table">
                <tr>
                  <th scope="row" class="zippio-form-table__label">
                    <label for="appearance-generated-css"><?php esc_html_e('Generated CSS', 'zippio'); ?></label>
                  </th>
                  <td class="zippio-form-table__cell">
                    <textarea id="appearance-generated-css" class="large-text code js-appearance-generated-css" rows="8" readonly placeholder="<?php esc_attr_e('Generated CSS will appear here.', 'zippio'); ?>"></textarea>
                    <p class="description"><?php esc_html_e('Auto-generated from your appearance settings.', 'zippio'); ?></p>
                  </td>
                </tr>
                <tr>
                  <th scope="row" class="zippio-form-table__label">
                    <label for="appearance-custom-css"><?php esc_html_e('Additional CSS', 'zippio'); ?></label>
                  </th>
                  <td class="zippio-form-table__cell">
                    <textarea id="appearance-custom-css" class="large-text code js-appearance-control" data-appearance-field="customCss" rows="8" placeholder="<?php esc_attr_e('Add custom CSS overrides here.', 'zippio'); ?>"><?php echo esc_textarea((string) ($appearance_settings['customCss'] ?? '')); ?></textarea>
                  </td>
                </tr>
              </table>
            </div>
          </div>
        </div>

        <input
          type="hidden"
          name="<?php echo esc_attr($appearance_input_name); ?>"
          id="zippio-appearance-input"
          value="<?php echo esc_attr(zippio_json_encode_for_script($appearance_settings)); ?>"
        />
      </div>

      <div class="zippio-appearance__preview">
        <h3 class="zippio-appearance__preview-title"><?php esc_html_e('Live preview', 'zippio'); ?></h3>
        <div class="zippio-appearance__preview-frame">
          <div id="zippio-appearance-preview" class="zippio-appearance__preview-root" aria-live="polite">
            <p class="zippio-appearance__preview-placeholder">
              <?php esc_html_e('Form preview will render here.', 'zippio'); ?>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php
$appearance_close_wrapper();
