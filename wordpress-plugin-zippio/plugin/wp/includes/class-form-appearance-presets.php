<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance_Presets {
  /**
   * @return array<string, mixed>
   */
  public static function get_minimal(): array {
    return [
      'general' => [
        'maxWidth' => '800px',
        'padding' => [
          'top' => '32px',
          'right' => '32px',
          'bottom' => '32px',
          'left' => '32px',
        ],
        'margin' => [
          'top' => '0',
          'right' => 'auto',
          'bottom' => '0',
          'left' => '0',
        ],
        'alignment' => 'left',
      ],
      'styles' => [
        'backgroundColor' => '#FFFFFF',
        'textColor' => '#333333',
        'fontFamily' => '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica Neue,Arial,Noto Sans,sans-serif',
        'fontSize' => '16px',
        'borderRadius' => '4px',
        'fieldGap' => '20px',
        'boxShadow' => 'none',
        'frameBorderColor' => '#E2E2E2',
        'frameBorderWidth' => '1px',
        'frameBorderTop' => false,
        'frameBorderRight' => false,
        'frameBorderBottom' => false,
        'frameBorderLeft' => false,
      ],
      'fields' => [
        'borderStyle' => 'solid',
        'borderColor' => '#E2E2E2',
        'borderWidth' => '1px',
        'borderTop' => true,
        'borderRight' => true,
        'borderBottom' => true,
        'borderLeft' => true,
        'backgroundColor' => '#FFFFFF',
        'placeholderColor' => '#B2B2B2',
        'focusColor' => '#333333',
        'focusRingColor' => 'rgba(0, 0, 0, 0.1)',
        'errorColor' => '#dc3545',
        'labelFontWeight' => '600',
        'inputFontSize' => '18px',
        'inputMinHeight' => '47px',
        'inputPadding' => [
          'top' => '6px',
          'right' => '16px',
          'bottom' => '6px',
          'left' => '16px',
        ],
      ],
      'buttons' => [
        'normal' => [
          'backgroundColor' => '#000000',
          'textColor' => '#FFFFFF',
          'borderColor' => '#000000',
          'borderRadius' => '4px',
        ],
        'hover' => [
          'backgroundColor' => '#FFA220',
          'textColor' => '#FFFFFF',
          'borderColor' => '#FFA220',
          'borderRadius' => '4px',
        ],
        'active' => [
          'backgroundColor' => '#FFA220',
          'textColor' => '#FFFFFF',
          'borderColor' => '#FFA220',
          'borderRadius' => '4px',
        ],
        'borderWidth' => '1px',
        'borderTop' => true,
        'borderRight' => true,
        'borderBottom' => true,
        'borderLeft' => true,
        'textTransform' => 'none',
        'fontWeight' => '600',
        'minHeight' => '47px',
        'padding' => [
          'top' => '0',
          'right' => '32px',
          'bottom' => '0',
          'left' => '32px',
        ],
      ],
      'messages' => [
        'success' => [
          'backgroundColor' => '#4CAF50',
          'textColor' => '#FFFFFF',
          'borderColor' => '#4CAF50',
        ],
        'error' => [
          'backgroundColor' => '#F44336',
          'textColor' => '#FFFFFF',
          'borderColor' => '#F44336',
        ],
      ],
      'customCss' => '',
    ];
  }

  /**
   * @deprecated Use get_minimal() instead.
   *
   * @return array<string, mixed>
   */
  public static function get_modern(): array {
    return self::get_minimal();
  }

  /**
   * @deprecated Use get_minimal() instead.
   *
   * @return array<string, mixed>
   */
  public static function get_classic(): array {
    return self::get_minimal();
  }

  /**
   * @param string $theme Preset theme slug.
   * @return array<string, mixed>
   */
  public static function get_preset(string $theme): array {
    return self::get_minimal();
  }

  /**
   * @param string $theme Preset theme slug.
   * @return array<string, mixed>
   */
  public static function get_preset_settings(string $theme): array {
    return array_merge(['theme' => Zippio_Form_Appearance::THEME_MINIMAL], self::get_minimal());
  }
}
