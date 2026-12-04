<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance_Renderer {
  private const GROUPING_AT_RULE_PATTERN = '/^@(?:media|supports|container|layer)\b/i';

  /** @var array<int, true> */
  private static array $enqueued_forms = [];

  /**
   * Decode stored form appearance only; legacy rows fall back to Modern defaults.
   *
   * @return array<string, mixed>
   */
  public static function get_form_appearance(int $form_id): array {
    $form_row = zippio_form_repository()->find_by_id($form_id);
    if ($form_row === null) {
      return Zippio_Form_Appearance::get_defaults();
    }

    $appearance = $form_row['appearance'] ?? null;
    if ($appearance === null || $appearance === '') {
      return Zippio_Form_Appearance::get_defaults();
    }

    $decoded = json_decode((string) $appearance, true);
    if (!is_array($decoded)) {
      return Zippio_Form_Appearance::get_defaults();
    }

    return Zippio_Form_Appearance::resolve_effective_settings(
      Zippio_Form_Appearance::sanitize_settings($decoded)
    );
  }

  public static function get_theme_class_name(string $theme): string {
    switch (Zippio_Form_Appearance::sanitize_theme($theme)) {
      case Zippio_Form_Appearance::THEME_CUSTOM:
        return 'cc-theme-custom';
      default:
        return 'cc-theme-minimal';
    }
  }

  /**
   * Public forms always use custom theme class so per-form CSS variables are not overridden by preset SCSS.
   */
  public static function get_public_theme_class_name(): string {
    return 'cc-theme-custom';
  }

  public static function get_container_selector(int $form_id): string {
    return '.cc-container[data-form-id="'.(int) $form_id.'"]';
  }

  /**
   * @param array<string, mixed> $settings
   * @return array<string, string>
   */
  public static function settings_to_css_vars(array $settings): array {
    $settings = Zippio_Form_Appearance::resolve_effective_settings($settings);
    $theme = (string) ($settings['theme'] ?? Zippio_Form_Appearance::DEFAULT_THEME);
    $general = is_array($settings['general'] ?? null) ? $settings['general'] : [];
    $styles = is_array($settings['styles'] ?? null) ? $settings['styles'] : [];
    $fields = is_array($settings['fields'] ?? null) ? $settings['fields'] : [];
    $buttons = is_array($settings['buttons'] ?? null) ? $settings['buttons'] : [];
    $messages = is_array($settings['messages'] ?? null) ? $settings['messages'] : [];
    $container_font_family = self::container_font_family_for_theme($theme, $styles);

    return array_merge(
      self::get_frame_border_vars($styles),
      self::get_field_border_vars($fields),
      self::get_button_border_vars($buttons),
      [
        '--cc-container-max-width' => (string) ($general['maxWidth'] ?? '800px'),
        '--cc-container-padding' => self::box_spacing_css_var($general['padding'] ?? null, ['top' => '50px', 'right' => '50px', 'bottom' => '50px', 'left' => '50px']),
        '--cc-container-margin' => self::resolve_general_margin($general),
        '--cc-container-background' => (string) ($styles['backgroundColor'] ?? '#FFFFFF'),
        '--cc-container-color' => (string) ($styles['textColor'] ?? '#333333'),
        '--cc-container-font-family' => $container_font_family,
        '--cc-container-font-size' => (string) ($styles['fontSize'] ?? '16px'),
        '--cc-container-border-radius' => (string) ($styles['borderRadius'] ?? '0px'),
        '--cc-input-border-radius' => (string) ($buttons['normal']['borderRadius'] ?? '0px'),
        '--cc-message-border-radius' => (string) ($buttons['normal']['borderRadius'] ?? '0px'),
        '--cc-fields-gap' => (string) ($styles['fieldGap'] ?? '20px'),
        '--cc-container-box-shadow' => (string) ($styles['boxShadow'] ?? 'none'),
        '--cc-fields-border-style' => (string) ($fields['borderStyle'] ?? 'solid'),
        '--cc-fields-border-color' => (string) ($fields['borderColor'] ?? '#E2E2E2'),
        '--cc-fields-border-width' => (string) ($fields['borderWidth'] ?? '1px'),
        '--cc-fields-background' => (string) ($fields['backgroundColor'] ?? '#FFFFFF'),
        '--cc-fields-placeholder-color' => (string) ($fields['placeholderColor'] ?? '#B2B2B2'),
        '--cc-fields-focus-color' => (string) ($fields['focusColor'] ?? '#333333'),
        '--cc-fields-focus-ring' => (string) ($fields['focusRingColor'] ?? 'rgba(0, 0, 0, 0.1)'),
        '--cc-fields-error-color' => (string) ($fields['errorColor'] ?? '#dc3545'),
        '--cc-fields-label-font-weight' => (string) ($fields['labelFontWeight'] ?? '600'),
        '--cc-input-font-size' => (string) ($fields['inputFontSize'] ?? '18px'),
        '--cc-input-min-height' => (string) ($fields['inputMinHeight'] ?? '47px'),
        '--cc-input-padding' => self::box_spacing_css_var($fields['inputPadding'] ?? null, ['top' => '6px', 'right' => '16px', 'bottom' => '6px', 'left' => '16px']),
        '--cc-button-bg' => (string) ($buttons['normal']['backgroundColor'] ?? '#000000'),
        '--cc-button-color' => (string) ($buttons['normal']['textColor'] ?? '#FFFFFF'),
        '--cc-button-border-color' => (string) ($buttons['normal']['borderColor'] ?? '#000000'),
        '--cc-button-border-radius' => (string) ($buttons['normal']['borderRadius'] ?? '0px'),
        '--cc-button-hover-bg' => (string) ($buttons['hover']['backgroundColor'] ?? '#FFA220'),
        '--cc-button-hover-color' => (string) ($buttons['hover']['textColor'] ?? '#000000'),
        '--cc-button-hover-border-color' => (string) ($buttons['hover']['borderColor'] ?? '#FFA220'),
        '--cc-button-active-bg' => (string) ($buttons['active']['backgroundColor'] ?? '#E89100'),
        '--cc-button-active-color' => (string) ($buttons['active']['textColor'] ?? '#000000'),
        '--cc-button-active-border-color' => (string) ($buttons['active']['borderColor'] ?? '#E89100'),
        '--cc-button-text-transform' => (string) ($buttons['textTransform'] ?? 'none'),
        '--cc-button-font-weight' => (string) ($buttons['fontWeight'] ?? '600'),
        '--cc-button-min-height' => (string) ($buttons['minHeight'] ?? '47px'),
        '--cc-button-padding' => self::box_spacing_css_var($buttons['padding'] ?? null, ['top' => '0', 'right' => '32px', 'bottom' => '0', 'left' => '32px']),
        '--cc-message-success-bg' => (string) ($messages['success']['backgroundColor'] ?? '#4CAF50'),
        '--cc-message-success-color' => (string) ($messages['success']['textColor'] ?? '#FFFFFF'),
        '--cc-message-success-border' => (string) ($messages['success']['borderColor'] ?? '#4CAF50'),
        '--cc-message-error-bg' => (string) ($messages['error']['backgroundColor'] ?? '#F44336'),
        '--cc-message-error-color' => (string) ($messages['error']['textColor'] ?? '#FFFFFF'),
        '--cc-message-error-border' => (string) ($messages['error']['borderColor'] ?? '#F44336'),
      ]
    );
  }

  /**
   * @param array<string, mixed> $styles
   */
  private static function container_font_family_for_theme(string $theme, array $styles): string {
    if (Zippio_Form_Appearance::sanitize_theme($theme) === Zippio_Form_Appearance::THEME_CUSTOM) {
      return (string) ($styles['fontFamily'] ?? 'inherit');
    }

    return 'inherit';
  }

  /**
   * @param array<string, mixed> $settings
   */
  public static function generate_css(array $settings, int $form_id): string {
    $settings = Zippio_Form_Appearance::resolve_effective_settings($settings);
    $theme = (string) ($settings['theme'] ?? Zippio_Form_Appearance::DEFAULT_THEME);
    $theme_class = self::get_theme_class_name($theme);
    $selector = self::get_container_selector($form_id);
    $vars = self::settings_to_css_vars($settings);

    $declarations = '';
    foreach ($vars as $name => $value) {
      $declarations .= '  '.$name.': '.$value.";\n";
    }

    return '/* Theme: '.$theme.' ('.$theme_class.') */'."\n".$selector." {\n".$declarations."}\n";
  }

  /**
   * @param array<string, mixed> $settings
   */
  public static function render_container_attributes(
    array $settings,
    int $form_id,
    string $extra_style = '',
  ): string {
    $settings = Zippio_Form_Appearance::resolve_effective_settings($settings);
    $theme_class = self::get_public_theme_class_name();

    $attributes = [
      'class' => 'cc-container '.$theme_class,
      'data-form-id' => (string) (int) $form_id,
    ];

    if ($extra_style !== '') {
      $attributes['style'] = rtrim($extra_style, '; ');
    }

    $parts = [];
    foreach ($attributes as $name => $value) {
      $parts[] = $name.'="'.esc_attr($value).'"';
    }

    return implode(' ', $parts);
  }

  /**
   * @param array<string, mixed> $settings
   */
  public static function enqueue_form_styles(array $settings, int $form_id): void {
    if (isset(self::$enqueued_forms[$form_id])) {
      return;
    }

    self::$enqueued_forms[$form_id] = true;

    $settings = Zippio_Form_Appearance::resolve_effective_settings($settings);
    $css = self::generate_css($settings, $form_id);

    $custom_css = (string) ($settings['customCss'] ?? '');
    $scoped_custom_css = self::scope_custom_css($custom_css, $form_id);
    if ($scoped_custom_css !== '') {
      $css .= "\n/* Additional CSS */\n".$scoped_custom_css;
    }

    $handle = 'zippio-form-appearance-'.$form_id;
    wp_register_style($handle, false, self::get_public_style_dependencies(), ZIPPIO_VERSION);
    wp_enqueue_style($handle);
    wp_add_inline_style($handle, $css);
  }

  /**
   * @return list<string>
   */
  private static function get_public_style_dependencies(): array {
    global $wp_styles;

    if (!($wp_styles instanceof \WP_Styles)) {
      return [];
    }

    $deps = [];
    foreach (array_keys($wp_styles->registered) as $handle) {
      if (is_string($handle) && str_starts_with($handle, 'zippio-public-css-')) {
        $deps[] = $handle;
      }
    }

    return $deps;
  }

  public static function scope_custom_css(string $css, int $form_id): string {
    $css = trim((string) preg_replace('#/\*.*?\*/#s', '', $css));
    if ($css === '') {
      return '';
    }

    $scope = self::get_container_selector($form_id);

    if (!str_contains($css, '{')) {
      return $scope." {\n".$css."\n}\n";
    }

    return implode("\n", self::scope_css_rules($css, $scope));
  }

  /**
   * @return list<string>
   */
  private static function scope_css_rules(string $css, string $scope): array {
    $rules = [];
    $cursor = 0;
    $length = strlen($css);

    while ($cursor < $length) {
      $open = strpos($css, '{', $cursor);
      if ($open === false) {
        break;
      }

      $close = self::find_matching_brace($css, $open);
      if ($close === -1) {
        break;
      }

      $prelude_parts = preg_split('/[;}]/', substr($css, $cursor, $open - $cursor)) ?: [''];
      $prelude = trim((string) end($prelude_parts));
      $body = trim(substr($css, $open + 1, $close - $open - 1));
      $cursor = $close + 1;

      if ($prelude === '' || $body === '') {
        continue;
      }

      if (str_starts_with($prelude, '@')) {
        if (preg_match(self::GROUPING_AT_RULE_PATTERN, $prelude) === 1) {
          $inner = self::scope_css_rules($body, $scope);
          if ($inner !== []) {
            $rules[] = $prelude." {\n".implode("\n", $inner)."\n}";
          }
        } else {
          $rules[] = $prelude.' { '.$body.' }';
        }

        continue;
      }

      $rules[] = self::scope_selector_list($prelude, $scope).' { '.$body.' }';
    }

    return $rules;
  }

  private static function find_matching_brace(string $css, int $open): int {
    $depth = 0;
    $length = strlen($css);

    for ($index = $open; $index < $length; $index++) {
      if ($css[$index] === '{') {
        $depth++;
      } elseif ($css[$index] === '}') {
        $depth--;
        if ($depth === 0) {
          return $index;
        }
      }
    }

    return -1;
  }

  public static function scope_selector_part(string $part, string $scope): string {
    $part = trim($part);
    if ($part === '') {
      return '';
    }

    if ($part === '&') {
      return $scope;
    }

    if (preg_match('/^\.cc-container(?=[:.#\[>+~\s,]|$)/', $part) === 1) {
      return (string) preg_replace('/^\.cc-container/', $scope, $part, 1);
    }

    return $scope.' '.$part;
  }

  public static function scope_selector_list(string $selector, string $scope): string {
    $parts = array_map(
      static fn (string $part): string => self::scope_selector_part($part, $scope),
      explode(',', $selector)
    );
    $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

    return implode(', ', $parts);
  }

  /**
   * Resets enqueue state between PHPUnit cases.
   */
  public static function reset_enqueue_state(): void {
    self::$enqueued_forms = [];
  }

  /**
   * @param array<string, mixed> $general
   */
  private static function resolve_general_margin(array $general): string {
    $alignment = (string) ($general['alignment'] ?? 'center');
    $margin = $general['margin'] ?? null;

    if (is_string($margin) && trim($margin) !== '') {
      return trim($margin);
    }

    if (!is_array($margin) || !isset($margin['top'], $margin['right'], $margin['bottom'], $margin['left'])) {
      return Zippio_Form_Appearance::default_margin_for_alignment($alignment);
    }

    if (self::is_box_spacing_empty($margin)) {
      return Zippio_Form_Appearance::default_margin_for_alignment($alignment);
    }

    return Zippio_Form_Appearance::box_spacing_to_css($margin);
  }

  /**
   * @param array{top: string, right: string, bottom: string, left: string} $fallback
   */
  private static function box_spacing_css_var(mixed $spacing, array $fallback): string {
    if (is_array($spacing) && isset($spacing['top'], $spacing['right'], $spacing['bottom'], $spacing['left'])) {
      return Zippio_Form_Appearance::box_spacing_to_css($spacing);
    }

    if (is_string($spacing) && trim($spacing) !== '') {
      return trim($spacing);
    }

    return Zippio_Form_Appearance::box_spacing_to_css($fallback);
  }

  /**
   * @param array<string, mixed> $spacing
   */
  private static function is_box_spacing_empty(array $spacing): bool {
    foreach (['top', 'right', 'bottom', 'left'] as $side) {
      if (trim((string) ($spacing[$side] ?? '')) !== '') {
        return false;
      }
    }

    return true;
  }

  /**
   * @param array<string, mixed> $styles
   * @return array<string, string>
   */
  private static function get_frame_border_vars(array $styles): array {
    $width = (string) ($styles['frameBorderWidth'] ?? '1px');
    $color = (string) ($styles['frameBorderColor'] ?? '#E2E2E2');
    $side = static function (bool $enabled) use ($width, $color): string {
      return $enabled ? $width.' solid '.$color : '0';
    };

    return [
      '--cc-container-border-top' => $side((bool) ($styles['frameBorderTop'] ?? false)),
      '--cc-container-border-right' => $side((bool) ($styles['frameBorderRight'] ?? false)),
      '--cc-container-border-bottom' => $side((bool) ($styles['frameBorderBottom'] ?? false)),
      '--cc-container-border-left' => $side((bool) ($styles['frameBorderLeft'] ?? false)),
    ];
  }

  /**
   * @param array<string, mixed> $fields
   * @return array<string, string>
   */
  private static function get_field_border_vars(array $fields): array {
    $width = (string) ($fields['borderWidth'] ?? '1px');
    $style = (string) ($fields['borderStyle'] ?? 'solid');
    $color = (string) ($fields['borderColor'] ?? '#E2E2E2');
    $side = static function (bool $enabled) use ($width, $style, $color): string {
      return $enabled ? $width.' '.$style.' '.$color : '0';
    };

    return [
      '--cc-fields-border-top' => $side((bool) ($fields['borderTop'] ?? true)),
      '--cc-fields-border-right' => $side((bool) ($fields['borderRight'] ?? true)),
      '--cc-fields-border-bottom' => $side((bool) ($fields['borderBottom'] ?? true)),
      '--cc-fields-border-left' => $side((bool) ($fields['borderLeft'] ?? true)),
    ];
  }

  /**
   * @param array<string, mixed> $buttons
   * @return array<string, string>
   */
  private static function get_button_border_vars(array $buttons): array {
    $width = (string) ($buttons['borderWidth'] ?? '1px');
    $normal = is_array($buttons['normal'] ?? null) ? $buttons['normal'] : [];
    $hover = is_array($buttons['hover'] ?? null) ? $buttons['hover'] : [];
    $active = is_array($buttons['active'] ?? null) ? $buttons['active'] : [];
    $side = static function (bool $enabled, string $color) use ($width): string {
      return $enabled ? $width.' solid '.$color : '0';
    };

    return [
      '--cc-button-border-top' => $side((bool) ($buttons['borderTop'] ?? true), (string) ($normal['borderColor'] ?? '#000000')),
      '--cc-button-border-right' => $side((bool) ($buttons['borderRight'] ?? true), (string) ($normal['borderColor'] ?? '#000000')),
      '--cc-button-border-bottom' => $side((bool) ($buttons['borderBottom'] ?? true), (string) ($normal['borderColor'] ?? '#000000')),
      '--cc-button-border-left' => $side((bool) ($buttons['borderLeft'] ?? true), (string) ($normal['borderColor'] ?? '#000000')),
      '--cc-button-hover-border-top' => $side((bool) ($buttons['borderTop'] ?? true), (string) ($hover['borderColor'] ?? '#FFA220')),
      '--cc-button-hover-border-right' => $side((bool) ($buttons['borderRight'] ?? true), (string) ($hover['borderColor'] ?? '#FFA220')),
      '--cc-button-hover-border-bottom' => $side((bool) ($buttons['borderBottom'] ?? true), (string) ($hover['borderColor'] ?? '#FFA220')),
      '--cc-button-hover-border-left' => $side((bool) ($buttons['borderLeft'] ?? true), (string) ($hover['borderColor'] ?? '#FFA220')),
      '--cc-button-active-border-top' => $side((bool) ($buttons['borderTop'] ?? true), (string) ($active['borderColor'] ?? '#FFA220')),
      '--cc-button-active-border-right' => $side((bool) ($buttons['borderRight'] ?? true), (string) ($active['borderColor'] ?? '#FFA220')),
      '--cc-button-active-border-bottom' => $side((bool) ($buttons['borderBottom'] ?? true), (string) ($active['borderColor'] ?? '#FFA220')),
      '--cc-button-active-border-left' => $side((bool) ($buttons['borderLeft'] ?? true), (string) ($active['borderColor'] ?? '#FFA220')),
    ];
  }

}
