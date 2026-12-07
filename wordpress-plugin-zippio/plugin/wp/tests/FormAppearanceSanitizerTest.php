<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance;
use Zippio_Form_Appearance_Brand;

/**
 * @covers \Zippio_Form_Appearance
 */
final class FormAppearanceSanitizerTest extends TestCase {
  public function test_get_defaults_uses_minimal_theme(): void {
    $defaults = Zippio_Form_Appearance::get_defaults();

    $this->assertSame('minimal', $defaults['theme']);
    $this->assertSame('inherit', $defaults['general']['maxWidth']);
    $this->assertSame('0', $defaults['general']['padding']['top']);
    $this->assertSame('auto', $defaults['general']['margin']['right']);
    $this->assertSame('#000000', $defaults['buttons']['hover']['backgroundColor']);
    $this->assertSame('#000000', $defaults['brandColor']);
    $this->assertSame('#E2E2E2', $defaults['styles']['frameBorderColor']);
    $this->assertSame('1px', $defaults['styles']['frameBorderWidth']);
  }

  public function test_sanitize_settings_returns_defaults_for_non_array_input(): void {
    $this->assertSame(
      Zippio_Form_Appearance::get_defaults(),
      Zippio_Form_Appearance::sanitize_settings('invalid')
    );
  }

  public function test_sanitize_settings_falls_back_for_invalid_colors(): void {
    $defaults = Zippio_Form_Appearance::get_defaults();

    $result = Zippio_Form_Appearance::sanitize_settings([
      'styles' => [
        'backgroundColor' => 'not-a-color',
        'textColor' => '#123456',
      ],
    ]);

    $this->assertSame($defaults['styles']['backgroundColor'], $result['styles']['backgroundColor']);
    $this->assertSame('#123456', $result['styles']['textColor']);
  }

  public function test_sanitize_settings_preserves_arbitrary_css_sizes(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'general' => [
        'maxWidth' => '99999px',
        'padding' => '12rem',
      ],
    ]);

    $this->assertSame('99999px', $result['general']['maxWidth']);
    $this->assertSame('12rem', $result['general']['padding']['top']);
    $this->assertSame('12rem', $result['general']['padding']['left']);
  }

  public function test_sanitize_settings_accepts_rgba_colors(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'fields' => [
        'error' => [
          'textColor' => 'rgba(12, 34, 56, 0.25)',
        ],
      ],
    ]);

    $this->assertSame('rgba(12, 34, 56, 0.25)', $result['fields']['error']['textColor']);
  }

  public function test_sanitize_settings_preserves_border_widths_above_legacy_eight_px_cap(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'styles' => [
        'frameBorderWidth' => '10px',
      ],
      'fields' => [
        'borderWidth' => '12px',
      ],
      'buttons' => [
        'borderWidth' => '10px',
      ],
    ]);

    $this->assertSame('10px', $result['styles']['frameBorderWidth']);
    $this->assertSame('12px', $result['fields']['borderWidth']);
    $this->assertSame('10px', $result['buttons']['borderWidth']);
  }

  public function test_sanitize_border_width_preserves_large_values(): void {
    $fallback = '1px';

    $this->assertSame('10px', Zippio_Form_Appearance::sanitize_border_width('10px', $fallback));
    $this->assertSame('250px', Zippio_Form_Appearance::sanitize_border_width('250px', $fallback));
  }

  public function test_sanitize_settings_sanitizes_theme_and_alignment_enums(): void {
    $defaults = Zippio_Form_Appearance::get_defaults();

    $result = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'unknown-theme',
      'general' => [
        'alignment' => 'diagonal',
      ],
    ]);

    $this->assertSame('minimal', $result['theme']);
    $this->assertSame($defaults['general']['alignment'], $result['general']['alignment']);
  }

  public function test_sanitize_custom_css_strips_tags_and_style_breakout(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'customCss' => '<script>alert(1)</script>.zippio-container { color: red; }</style>',
    ]);

    $this->assertSame('alert(1).zippio-container { color: red; }', $result['customCss']);
  }

  public function test_resolve_effective_settings_merges_preset_for_minimal_theme(): void {
    $result = Zippio_Form_Appearance::resolve_effective_settings([
      'theme' => 'minimal',
      'styles' => [
        'textColor' => '#111111',
      ],
    ]);

    $this->assertSame('minimal', $result['theme']);
    $this->assertSame('#111111', $result['styles']['textColor']);
    $this->assertSame('#FFFFFF', $result['styles']['backgroundColor']);
  }

  public function test_resolve_effective_settings_keeps_custom_theme_without_preset_merge(): void {
    $result = Zippio_Form_Appearance::resolve_effective_settings([
      'theme' => 'custom',
      'styles' => [
        'backgroundColor' => '#EEEEEE',
        'textColor' => '#111111',
        'fontFamily' => 'Arial,sans-serif',
        'fontSize' => '16px',
        'borderRadius' => '0px',
        'fieldGap' => '20px',
        'boxShadow' => 'none',
      ],
    ]);

    $this->assertSame('custom', $result['theme']);
    $this->assertSame('none', $result['styles']['boxShadow']);
  }

  public function test_sanitize_theme_accepts_valid_themes(): void {
    $this->assertSame('minimal', Zippio_Form_Appearance::sanitize_theme('minimal'));
    $this->assertSame('modern', Zippio_Form_Appearance::sanitize_theme('modern'));
    $this->assertSame('classic', Zippio_Form_Appearance::sanitize_theme('classic'));
    $this->assertSame('custom', Zippio_Form_Appearance::sanitize_theme('custom'));
  }

  public function test_sanitize_theme_falls_back_for_invalid_value(): void {
    $this->assertSame('minimal', Zippio_Form_Appearance::sanitize_theme(''));
    $this->assertSame('minimal', Zippio_Form_Appearance::sanitize_theme('neon'));
  }

  public function test_sanitize_color_handles_hex_rgba_rgb_and_empty(): void {
    $fallback = '#FFFFFF';

    $this->assertSame('#123456', Zippio_Form_Appearance::sanitize_color('#123456', $fallback));
    $this->assertSame('rgba(0, 0, 0, 0.5)', Zippio_Form_Appearance::sanitize_color('rgba(0, 0, 0, 0.5)', $fallback));
    $this->assertSame('rgb(12, 34, 56)', Zippio_Form_Appearance::sanitize_color('rgb(12, 34, 56)', $fallback));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_color('', $fallback));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_color('not-a-color', $fallback));
  }

  public function test_sanitize_size_enforces_unit_and_range(): void {
    $fallback = '16px';

    $this->assertSame('16px', Zippio_Form_Appearance::sanitize_size('16px', $fallback, 10, 48));
    $this->assertSame('1.5rem', Zippio_Form_Appearance::sanitize_size('1.5rem', $fallback, 10, 48));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_size('1.5rem', $fallback, 0, 10));
    $this->assertSame('50%', Zippio_Form_Appearance::sanitize_size('50%', $fallback, 0, 100));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_size('9px', $fallback, 10, 48));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_size('49px', $fallback, 10, 48));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_size('16', $fallback));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_size('16pt', $fallback));
  }

  public function test_sanitize_spacing_accepts_multi_value_and_falls_back_to_size(): void {
    $fallback = '6px 16px';

    $this->assertSame('6px 16px', Zippio_Form_Appearance::sanitize_spacing('6px 16px', $fallback));
    $this->assertSame('0 32px', Zippio_Form_Appearance::sanitize_spacing('0 32px', $fallback));
    $this->assertSame('12px', Zippio_Form_Appearance::sanitize_spacing('12px', $fallback));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_spacing('', $fallback));
    $this->assertSame('invalid spacing', Zippio_Form_Appearance::sanitize_spacing('invalid spacing', $fallback));
  }

  public function test_sanitize_custom_css_truncates_to_max_length(): void {
    $long_css = str_repeat('a', Zippio_Form_Appearance::CUSTOM_CSS_MAX_LENGTH + 50);

    $this->assertSame(
      Zippio_Form_Appearance::CUSTOM_CSS_MAX_LENGTH,
      strlen(Zippio_Form_Appearance::sanitize_custom_css($long_css))
    );
  }

  public function test_sanitize_custom_css_strips_control_characters(): void {
    $result = Zippio_Form_Appearance::sanitize_custom_css(".zippio-container {\x07 color: red; }");

    $this->assertSame('.zippio-container { color: red; }', $result);
  }

  public function test_sanitize_settings_preserves_backslashes_across_repeated_passes(): void {
    $css = '.zippio-field__label::after { content: "\\2022"; }';

    $once = Zippio_Form_Appearance::sanitize_settings(['customCss' => $css]);
    $twice = Zippio_Form_Appearance::sanitize_settings($once);

    $this->assertSame($css, $once['customCss']);
    $this->assertSame($css, $twice['customCss']);
  }

  public function test_sanitize_size_accepts_relative_units_within_px_equivalent_range(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'general' => ['maxWidth' => '100%'],
      'styles' => ['fontSize' => '1rem'],
      'fields' => [
        'inputFontSize' => '1.125em',
        'inputWidth' => '80%',
        'inputMinWidth' => '10rem',
        'inputHeight' => '3rem',
        'inputMinHeight' => '3rem',
      ],
      'buttons' => [
        'width' => '50%',
        'minWidth' => '12rem',
        'height' => '3rem',
        'minHeight' => '2.5rem',
      ],
    ]);

    $this->assertSame('100%', $result['general']['maxWidth']);
    $this->assertSame('1rem', $result['styles']['fontSize']);
    $this->assertSame('1.125em', $result['fields']['inputFontSize']);
    $this->assertSame('80%', $result['fields']['inputWidth']);
    $this->assertSame('10rem', $result['fields']['inputMinWidth']);
    $this->assertSame('3rem', $result['fields']['inputHeight']);
    $this->assertSame('3rem', $result['fields']['inputMinHeight']);
    $this->assertSame('50%', $result['buttons']['width']);
    $this->assertSame('12rem', $result['buttons']['minWidth']);
    $this->assertSame('3rem', $result['buttons']['height']);
    $this->assertSame('2.5rem', $result['buttons']['minHeight']);
    $this->assertSame('auto', Zippio_Form_Appearance::sanitize_size_or_auto('auto', '47px', 24, 120));

    $this->assertSame('50rem', Zippio_Form_Appearance::sanitize_size('50rem', '800px', 200, 2000));
  }

  public function test_sanitize_size_rejects_out_of_range_relative_units(): void {
    $this->assertSame('800px', Zippio_Form_Appearance::sanitize_size('200rem', '800px', 200, 2000));
    $this->assertSame('16px', Zippio_Form_Appearance::sanitize_size('0.25rem', '16px', 10, 48));
    $this->assertSame('800px', Zippio_Form_Appearance::sanitize_size('150%', '800px', 200, 2000));
  }

  public function test_sanitize_settings_sanitizes_font_family_and_weight(): void {
    $defaults = Zippio_Form_Appearance::get_defaults();

    $result = Zippio_Form_Appearance::sanitize_settings([
      'styles' => [
        'fontFamily' => '<script>alert(1)</script>Arial,sans-serif',
      ],
      'fields' => [
        'labelFontWeight' => '900',
      ],
      'buttons' => [
        'fontWeight' => 'heavy',
      ],
    ]);

    $this->assertSame('alert(1)Arial,sans-serif', $result['styles']['fontFamily']);
    $this->assertSame('900', $result['fields']['labelFontWeight']);
    $this->assertSame($defaults['buttons']['fontWeight'], $result['buttons']['fontWeight']);
  }

  public function test_sanitize_settings_sanitizes_box_shadow_and_border_style(): void {
    $defaults = Zippio_Form_Appearance::get_defaults();

    $result = Zippio_Form_Appearance::sanitize_settings([
      'styles' => [
        'boxShadow' => 'none',
      ],
      'fields' => [
        'borderStyle' => 'dashed',
      ],
    ]);

    $this->assertSame('none', $result['styles']['boxShadow']);
    $this->assertSame('dashed', $result['fields']['borderStyle']);

    $valid_shadow = Zippio_Form_Appearance::sanitize_settings([
      'styles' => [
        'boxShadow' => '0 4px 8px rgba(0, 0, 0, 0.12)',
      ],
      'fields' => [
        'borderStyle' => 'double',
      ],
    ]);

    $this->assertSame('0 4px 8px rgba(0, 0, 0, 0.12)', $valid_shadow['styles']['boxShadow']);
    $this->assertSame($defaults['fields']['borderStyle'], $valid_shadow['fields']['borderStyle']);
  }

  public function test_sanitize_settings_preserves_complex_font_size_values(): void {
    $clamp = 'clamp(14px, 0.875rem + ((1vw - 3.2px) * 0.341), 17px)';

    $result = Zippio_Form_Appearance::sanitize_settings([
      'styles' => ['fontSize' => $clamp],
      'fields' => [
        'inputFontSize' => $clamp,
        'labelFontSize' => $clamp,
      ],
      'buttons' => ['fontSize' => $clamp],
      'messages' => ['fontSize' => $clamp],
    ]);

    $this->assertSame($clamp, $result['styles']['fontSize']);
    $this->assertSame($clamp, $result['fields']['inputFontSize']);
    $this->assertSame($clamp, $result['fields']['labelFontSize']);
    $this->assertSame($clamp, $result['buttons']['fontSize']);
    $this->assertSame($clamp, $result['messages']['fontSize']);
  }

  public function test_sanitize_css_value_rejects_breakout_characters(): void {
    $fallback = '16px';

    $this->assertSame('16px', Zippio_Form_Appearance::sanitize_css_value('16px', $fallback));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_css_value('16px; color: red', $fallback));
    $this->assertSame($fallback, Zippio_Form_Appearance::sanitize_css_value('16px} body {', $fallback));
  }

  public function test_sanitize_settings_preserves_input_box_shadow_tokens(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'fields' => [
        'boxShadow' => '0 2px 4px rgba(0,0,0,0.08)',
        'hover' => ['boxShadow' => '0 4px 8px rgba(0,0,0,0.1)'],
        'active' => ['boxShadow' => 'inset 0 1px 2px rgba(0,0,0,0.1)'],
        'error' => ['boxShadow' => '0 0 0 3px rgba(220,53,69,0.2)'],
      ],
    ]);

    $this->assertSame('0 2px 4px rgba(0,0,0,0.08)', $result['fields']['boxShadow']);
    $this->assertSame('0 4px 8px rgba(0,0,0,0.1)', $result['fields']['hover']['boxShadow']);
    $this->assertSame('inset 0 1px 2px rgba(0,0,0,0.1)', $result['fields']['active']['boxShadow']);
    $this->assertSame('0 0 0 3px rgba(220,53,69,0.2)', $result['fields']['error']['boxShadow']);
  }

  public function test_sanitize_settings_sanitizes_button_states_and_text_transform(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'buttons' => [
        'normal' => [
          'backgroundColor' => '#111111',
          'textColor' => '#EEEEEE',
          'borderColor' => '#111111',
        ],
        'borderRadius' => '8px',
        'textTransform' => 'capitalize',
      ],
    ]);

    $this->assertSame('#111111', $result['buttons']['normal']['backgroundColor']);
    $this->assertSame('#EEEEEE', $result['buttons']['normal']['textColor']);
    $this->assertSame('8px', $result['buttons']['borderRadius']);
    $this->assertArrayNotHasKey('borderRadius', $result['buttons']['normal']);
    $this->assertSame('capitalize', $result['buttons']['textTransform']);
  }

  public function test_sanitize_settings_sanitizes_message_styles(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'messages' => [
        'success' => [
          'backgroundColor' => '#00AA00',
          'textColor' => '#FFFFFF',
          'borderColor' => '#00AA00',
        ],
        'error' => [
          'backgroundColor' => 'invalid',
        ],
      ],
    ]);

    $defaults = Zippio_Form_Appearance::get_defaults();

    $this->assertSame('#00AA00', $result['messages']['success']['backgroundColor']);
    $this->assertSame($defaults['messages']['error']['backgroundColor'], $result['messages']['error']['backgroundColor']);
  }

  public function test_sanitize_settings_preserves_field_input_padding(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'fields' => [
        'inputPadding' => '8px 12px',
      ],
    ]);

    $this->assertSame('8px', $result['fields']['inputPadding']['top']);
    $this->assertSame('12px', $result['fields']['inputPadding']['right']);
  }

  public function test_resolve_effective_settings_normalizes_legacy_themes_to_minimal(): void {
    $minimal = Zippio_Form_Appearance::resolve_effective_settings([
      'theme' => 'minimal',
      'general' => [
        'maxWidth' => '600px',
      ],
    ]);

    $this->assertSame('minimal', $minimal['theme']);
    $this->assertSame('600px', $minimal['general']['maxWidth']);
    $this->assertSame('left', $minimal['general']['alignment']);
    $this->assertSame('none', $minimal['styles']['boxShadow']);
  }

  public function test_sanitize_settings_sanitizes_general_margin_and_padding_box_spacing(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'general' => [
        'margin' => '16px auto',
        'alignment' => 'left',
      ],
    ]);

    $this->assertSame('16px', $result['general']['margin']['top']);
    $this->assertSame('auto', $result['general']['margin']['right']);

    $invalid = Zippio_Form_Appearance::sanitize_settings([
      'general' => [
        'margin' => ['top' => 'not-valid'],
        'alignment' => 'center',
      ],
    ]);

    $this->assertSame('not-valid', $invalid['general']['margin']['top']);
    $this->assertSame('auto', $invalid['general']['margin']['right']);

    $single = Zippio_Form_Appearance::sanitize_settings([
      'general' => [
        'margin' => '16px',
        'alignment' => 'left',
      ],
    ]);

    $this->assertSame('16px', $single['general']['margin']['top']);
    $this->assertSame('16px', $single['general']['margin']['left']);

    $empty = Zippio_Form_Appearance::sanitize_settings([
      'general' => [
        'margin' => '',
        'alignment' => 'right',
      ],
    ]);

    $this->assertSame('auto', $empty['general']['margin']['left']);
    $this->assertSame('0', $empty['general']['margin']['right']);
  }

  public function test_sanitize_settings_without_brand_color_key_preserves_legacy_hover(): void {
    $legacy = [
      'theme' => 'minimal',
      'buttons' => [
        'hover' => [
          'backgroundColor' => '#FFA220',
          'textColor' => '#FFFFFF',
          'borderColor' => '#FFA220',
        ],
        'active' => [
          'backgroundColor' => '#FFA220',
          'textColor' => '#FFFFFF',
          'borderColor' => '#FFA220',
        ],
      ],
    ];

    $result = Zippio_Form_Appearance::sanitize_settings($legacy);

    $this->assertArrayNotHasKey('brandColor', $result);
    $this->assertSame('#FFA220', $result['buttons']['hover']['backgroundColor']);
  }

  public function test_sanitize_settings_stores_normalized_brand_color_and_rewrites_preset_roles(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'modern',
      'brandColor' => '#abc',
    ]);

    $this->assertSame('modern', $result['theme']);
    $this->assertSame('#AABBCC', $result['brandColor']);
    $this->assertSame('#AABBCC', $result['buttons']['normal']['backgroundColor']);
    $this->assertSame('#AABBCC', $result['calendar']['selectedDayBackground']);
    $this->assertSame('#000000', $result['calendar']['selectedDayColor']);
    $hover = Zippio_Form_Appearance_Brand::darken_brand_hex('#AABBCC');
    $this->assertSame($hover, $result['buttons']['hover']['backgroundColor']);
  }

  public function test_sanitize_preset_keeps_resting_field_border_while_branding_buttons_and_focus(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'modern',
      'brandColor' => '#E07A2F',
      'fields' => [
        'borderColor' => '#E2E2E2',
      ],
    ]);

    $this->assertSame('#E2E2E2', $result['fields']['borderColor']);
    $this->assertSame('#E07A2F', $result['buttons']['normal']['backgroundColor']);
    $this->assertSame('#E07A2F', $result['fields']['active']['borderColor']);
  }

  public function test_sanitize_global_defaults_keeps_stored_brand_on_invalid_json_post(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
      'brandColor' => '#E07A2F',
    ]);

    $_POST[Zippio_Form_Appearance::SETTINGS_JSON_FIELD] = wp_json_encode([
      'theme' => 'minimal',
      'brandColor' => 'not-a-color',
    ]);

    $result = Zippio_Form_Appearance::sanitize_global_defaults(null);

    $this->assertSame('#E07A2F', $result['brandColor']);
    unset($_POST[Zippio_Form_Appearance::SETTINGS_JSON_FIELD]);
  }

  public function test_sanitize_settings_keeps_stored_brand_color_when_submitted_value_is_invalid(): void {
    $stored = [
      'theme' => 'minimal',
      'brandColor' => '#E07A2F',
    ];

    $result = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'minimal',
      'brandColor' => 'not-a-color',
    ], $stored);

    $this->assertSame('#E07A2F', $result['brandColor']);
  }

  public function test_sanitize_settings_custom_keeps_hand_edited_button_with_brand_color(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'custom',
      'brandColor' => '#E07A2F',
      'buttons' => [
        'normal' => [
          'backgroundColor' => '#123456',
          'textColor' => '#FFFFFF',
          'borderColor' => '#123456',
        ],
        'borderRadius' => '4px',
      ],
    ]);

    $this->assertSame('#E07A2F', $result['brandColor']);
    $this->assertSame('#123456', $result['buttons']['normal']['backgroundColor']);
  }

  public function test_sanitize_settings_returns_complete_schema_shape(): void {
    $result = Zippio_Form_Appearance::sanitize_settings([]);

    $this->assertArrayHasKey('theme', $result);
    $this->assertArrayHasKey('general', $result);
    $this->assertArrayHasKey('styles', $result);
    $this->assertArrayHasKey('fields', $result);
    $this->assertArrayHasKey('buttons', $result);
    $this->assertArrayHasKey('messages', $result);
    $this->assertArrayHasKey('customCss', $result);
    $this->assertArrayHasKey('margin', $result['general']);
    $this->assertArrayHasKey('frameBorderColor', $result['styles']);
    $this->assertArrayHasKey('frameBorderWidth', $result['styles']);
    $this->assertArrayHasKey('frameBorderTop', $result['styles']);
    $this->assertArrayHasKey('normal', $result['buttons']);
    $this->assertArrayHasKey('hover', $result['buttons']);
    $this->assertArrayHasKey('active', $result['buttons']);
    $this->assertArrayHasKey('success', $result['messages']);
    $this->assertArrayHasKey('error', $result['messages']);
  }
}
