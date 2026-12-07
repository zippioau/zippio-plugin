<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance_Presets {
  private const DEFAULT_BRAND = '#000000';

  /**
   * @return array<string, mixed>
   */
  private static function base_tokens(): array {
    return [
      'general' => [
        'maxWidth' => 'inherit',
        'padding' => [
          'top' => '0',
          'right' => '0',
          'bottom' => '0',
          'left' => '0',
        ],
        'margin' => [
          'top' => '0',
          'right' => 'auto',
          'bottom' => '0',
          'left' => 'auto',
        ],
        'alignment' => 'left',
        'buttonGap' => '32px',
        'messageGap' => '32px',
      ],
      'styles' => [
        'backgroundColor' => '#FFFFFF',
        'textColor' => '#333333',
        'fontFamily' => 'inherit',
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
        'boxShadow' => 'none',
        'hover' => [
          'borderColor' => '#E2E2E2',
          'textColor' => '#333333',
          'boxShadow' => 'none',
        ],
        'active' => [
          'borderColor' => '#333333',
          'textColor' => '#333333',
          'boxShadow' => 'none',
        ],
        'error' => [
          'borderColor' => '#dc3545',
          'textColor' => '#dc3545',
          'boxShadow' => '0 0 0 2px color-mix(in srgb, #dc3545 30%, transparent)',
        ],
        'labelFontSize' => 'inherit',
        'labelLineHeight' => 'inherit',
        'labelFontWeight' => '600',
        'inputFontSize' => '18px',
        'inputLineHeight' => 'inherit',
        'inputFontWeight' => 'inherit',
        'inputWidth' => '100%',
        'inputMinWidth' => 'auto',
        'inputHeight' => 'auto',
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
        ],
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
        'borderRadius' => '4px',
        'borderWidth' => '1px',
        'borderTop' => true,
        'borderRight' => true,
        'borderBottom' => true,
        'borderLeft' => true,
        'textTransform' => 'none',
        'fontSize' => 'inherit',
        'lineHeight' => 'inherit',
        'fontWeight' => '600',
        'width' => '100%',
        'minWidth' => 'auto',
        'height' => 'auto',
        'minHeight' => '47px',
        'padding' => [
          'top' => '0',
          'right' => '32px',
          'bottom' => '0',
          'left' => '32px',
        ],
      ],
      'messages' => [
        'fontSize' => 'inherit',
        'lineHeight' => 'inherit',
        'fontWeight' => 'inherit',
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
      'calendar' => [
        'backgroundColor' => '#FFFFFF',
        'selectedDayBackground' => '#000000',
        'selectedDayColor' => '#FFFFFF',
        'todayBackground' => '#959EA9',
        'todayColor' => '#FFFFFF',
        'dayHoverBackground' => '#E6E6E6',
        'dayHoverColor' => '#000000',
      ],
      'customCss' => '',
    ];
  }

  /**
   * @param array<string, mixed> $tokens
   *
   * @return array<string, mixed>
   */
  private static function with_default_brand(array $tokens): array {
    return Zippio_Form_Appearance_Brand::apply_brand_to_preset($tokens, self::DEFAULT_BRAND);
  }

  /**
   * @param array<string, mixed> $tokens
   * @param array<string, mixed> $overrides
   *
   * @return array<string, mixed>
   */
  private static function merge_tokens(array $tokens, array $overrides): array {
    return array_replace_recursive($tokens, $overrides);
  }

  /**
   * @return array<string, mixed>
   */
  public static function get_minimal(): array {
    return self::with_default_brand(self::base_tokens());
  }

  /**
   * @return array<string, mixed>
   */
  public static function get_modern(): array {
    $tokens = self::merge_tokens(self::base_tokens(), [
      'styles' => [
        'fieldGap' => '32px',
        'boxShadow' => '0 8px 24px rgba(0, 0, 0, 0.08)',
      ],
      'buttons' => [
        'borderRadius' => '16px',
      ],
    ]);

    return self::with_default_brand($tokens);
  }

  /**
   * @return array<string, mixed>
   */
  public static function get_classic(): array {
    $tokens = self::merge_tokens(self::base_tokens(), [
      'fields' => [
        'borderTop' => false,
        'borderRight' => false,
        'borderBottom' => true,
        'borderLeft' => false,
        'inputPadding' => [
          'top' => '6px',
          'right' => '0',
          'bottom' => '6px',
          'left' => '0',
        ],
      ],
      'buttons' => [
        'borderRadius' => '0',
        'textTransform' => 'uppercase',
      ],
    ]);

    return self::with_default_brand($tokens);
  }

  /**
   * @param string $theme Preset theme slug.
   *
   * @return array<string, mixed>
   */
  public static function get_preset(string $theme): array {
    return match (sanitize_key($theme)) {
      Zippio_Form_Appearance::THEME_MODERN => self::get_modern(),
      Zippio_Form_Appearance::THEME_CLASSIC => self::get_classic(),
      default => self::get_minimal(),
    };
  }

  /**
   * @param string $theme Preset theme slug.
   *
   * @return array<string, mixed>
   */
  public static function get_preset_settings(string $theme): array {
    $theme_key = match (sanitize_key($theme)) {
      Zippio_Form_Appearance::THEME_MODERN => Zippio_Form_Appearance::THEME_MODERN,
      Zippio_Form_Appearance::THEME_CLASSIC => Zippio_Form_Appearance::THEME_CLASSIC,
      default => Zippio_Form_Appearance::THEME_MINIMAL,
    };

    return array_merge(
      ['theme' => $theme_key, 'brandColor' => self::DEFAULT_BRAND],
      self::get_preset($theme_key),
    );
  }
}