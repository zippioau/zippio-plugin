<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance {
  public const THEME_MINIMAL = 'minimal';
  public const THEME_MODERN = 'modern';
  public const THEME_CLASSIC = 'classic';
  public const THEME_CUSTOM = 'custom';

  public const DEFAULT_THEME = self::THEME_MINIMAL;

  public const OPTION_DEFAULTS = 'zippio_form_appearance_defaults';

  /** POST field for JSON appearance payload on the Settings page. */
  public const SETTINGS_JSON_FIELD = 'zippio_form_appearance_json';

  public const CUSTOM_CSS_MAX_LENGTH = 10240;

  /** Maximum border width (px equivalent) for frame, field, and button borders. */
  public const MAX_BORDER_WIDTH_PX = 200;

  private const ROOT_FONT_SIZE_PX = 16;

  /**
   * @var list<string>
   */
  public const THEMES = [
    self::THEME_MINIMAL,
    self::THEME_MODERN,
    self::THEME_CLASSIC,
    self::THEME_CUSTOM,
  ];

  /**
   * @var list<string>
   */
  public const PRESET_THEMES = [
    self::THEME_MINIMAL,
    self::THEME_MODERN,
    self::THEME_CLASSIC,
  ];

  /**
   * @var list<string>
   */
  public const ALIGNMENTS = ['left', 'center', 'right'];

  /**
   * @var list<string>
   */
  public const BORDER_STYLES = ['none', 'solid', 'dashed', 'dotted'];

  /**
   * @var list<string>
   */
  public const TEXT_TRANSFORMS = ['none', 'uppercase', 'lowercase', 'capitalize'];

  /**
   * @return array<string, mixed>
   */
  public static function get_defaults(): array {
    return Zippio_Form_Appearance_Presets::get_preset_settings(self::DEFAULT_THEME);
  }

  /**
   * @param mixed $input Raw appearance settings.
   * @return array<string, mixed>
   */
  /**
   * Sanitize global default appearance saved from Settings (partial form fields).
   *
   * @param mixed $input Raw settings input.
   * @return array<string, mixed>
   */
  public static function sanitize_global_defaults(mixed $input): array {
    $existing = get_option(self::OPTION_DEFAULTS, self::get_defaults());
    if (!is_array($existing)) {
      $existing = self::get_defaults();
    }

    if (isset($_POST[self::SETTINGS_JSON_FIELD])) {
      $raw = wp_unslash((string) $_POST[self::SETTINGS_JSON_FIELD]);
      if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
          return self::sanitize_settings($decoded, $existing);
        }
      }
    }

    if (!is_array($input)) {
      return self::sanitize_settings($existing);
    }

    $input = map_deep($input, 'wp_unslash');
    $merged = array_replace_recursive($existing, $input);

    return self::sanitize_settings($merged, $existing);
  }

  public static function sanitize_settings(mixed $input, ?array $stored = null): array {
    $defaults = self::get_defaults();

    if (!is_array($input) || $input === []) {
      return $defaults;
    }

    $has_brand_key = array_key_exists('brandColor', $input);
    $stored_brand = null;
    if (is_array($stored) && array_key_exists('brandColor', $stored)) {
      $stored_brand = self::sanitize_brand_color($stored['brandColor'], null);
    }

    $result = [
      'theme' => self::sanitize_theme($input['theme'] ?? $defaults['theme']),
      'general' => self::sanitize_general($input['general'] ?? [], $defaults['general']),
      'styles' => self::sanitize_styles($input['styles'] ?? [], $defaults['styles']),
      'fields' => self::sanitize_fields($input['fields'] ?? [], $defaults['fields']),
      'buttons' => self::sanitize_buttons($input['buttons'] ?? [], $defaults['buttons']),
      'messages' => self::sanitize_messages($input['messages'] ?? [], $defaults['messages']),
      'calendar' => self::sanitize_calendar($input['calendar'] ?? [], $defaults['calendar']),
      'customCss' => self::sanitize_custom_css((string) ($input['customCss'] ?? '')),
    ];

    if ($has_brand_key) {
      $sanitized_brand = self::sanitize_brand_color($input['brandColor'], $stored_brand);
      if ($sanitized_brand !== null) {
        $result['brandColor'] = $sanitized_brand;
      } elseif ($stored_brand !== null) {
        $result['brandColor'] = $stored_brand;
      }
    }

    if (
      $has_brand_key
      && isset($result['brandColor'])
      && in_array($result['theme'], self::PRESET_THEMES, true)
    ) {
      $result = self::apply_brand_driven_roles($result, $result['brandColor']);
    }

    return $result;
  }

  /**
   * Merge preset tokens with stored overrides when theme is not custom.
   *
   * @param array<string, mixed> $settings Raw or partially sanitized settings.
   * @return array<string, mixed>
   */
  public static function resolve_effective_settings(array $settings): array {
    return self::sanitize_settings($settings);
  }

  /**
   * Selected-day highlight on preset themes follows brand color when set.
   *
   * @param array<string, mixed> $settings
   */
  public static function resolve_calendar_selected_day_color(array $settings): string {
    $calendar = is_array($settings['calendar'] ?? null) ? $settings['calendar'] : [];
    $from_calendar = (string) ($calendar['selectedDayColor'] ?? '#000000');
    $theme = self::sanitize_theme($settings['theme'] ?? self::DEFAULT_THEME);

    if (!in_array($theme, self::PRESET_THEMES, true)) {
      return $from_calendar;
    }

    $brand = self::sanitize_brand_color($settings['brandColor'] ?? null, null);

    return $brand ?? $from_calendar;
  }

  /**
   * @return array<string, mixed>
   */
  public static function get_preset_settings(string $theme): array {
    return Zippio_Form_Appearance_Presets::get_preset_settings($theme);
  }

  /**
   * @param mixed $value Raw theme value.
   */
  public static function sanitize_theme(mixed $value): string {
    $theme = sanitize_key((string) $value);

    return in_array($theme, self::THEMES, true) ? $theme : self::DEFAULT_THEME;
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, mixed>
   */
  private static function sanitize_general(array $input, array $defaults): array {
    $alignment = self::sanitize_enum($input['alignment'] ?? $defaults['alignment'], self::ALIGNMENTS, (string) $defaults['alignment']);
    $padding_defaults = self::normalize_box_spacing_defaults($defaults['padding'] ?? null, null, false);

    return [
      'maxWidth' => self::sanitize_max_width($input['maxWidth'] ?? $defaults['maxWidth'], (string) $defaults['maxWidth']),
      'padding' => self::sanitize_box_spacing($input['padding'] ?? null, $padding_defaults, false),
      'margin' => self::sanitize_margin_box_spacing($input['margin'] ?? null, $alignment, $defaults['margin'] ?? null),
      'alignment' => $alignment,
      'buttonGap' => self::sanitize_size($input['buttonGap'] ?? $defaults['buttonGap'], (string) $defaults['buttonGap'], 0, 120),
      'messageGap' => self::sanitize_size($input['messageGap'] ?? $defaults['messageGap'], (string) $defaults['messageGap'], 0, 120),
    ];
  }

  /**
   * @return array{top: string, right: string, bottom: string, left: string}
   */
  public static function default_margin_sides_for_alignment(string $alignment): array {
    switch (self::sanitize_enum($alignment, self::ALIGNMENTS, 'center')) {
      case 'left':
        return ['top' => '0', 'right' => 'auto', 'bottom' => '0', 'left' => '0'];
      case 'right':
        return ['top' => '0', 'right' => '0', 'bottom' => '0', 'left' => 'auto'];
      default:
        return ['top' => '0', 'right' => 'auto', 'bottom' => '0', 'left' => 'auto'];
    }
  }

  public static function default_margin_for_alignment(string $alignment): string {
    return self::box_spacing_to_css(self::default_margin_sides_for_alignment($alignment));
  }

  /**
   * @param array{top: string, right: string, bottom: string, left: string} $sides
   */
  public static function box_spacing_to_css(array $sides): string {
    return implode(' ', [
      (string) $sides['top'],
      (string) $sides['right'],
      (string) $sides['bottom'],
      (string) $sides['left'],
    ]);
  }

  /**
   * @return array{top: string, right: string, bottom: string, left: string}
   */
  public static function expand_spacing_shorthand(string $value): array {
    $parts = preg_split('/\s+/', trim($value));
    if (!is_array($parts) || $parts === []) {
      return ['top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0'];
    }

    if (count($parts) > 4) {
      $parts = array_slice($parts, 0, 4);
    }

    $count = count($parts);

    if ($count === 1) {
      $token = $parts[0];
      return ['top' => $token, 'right' => $token, 'bottom' => $token, 'left' => $token];
    }

    if ($count === 2) {
      return ['top' => $parts[0], 'right' => $parts[1], 'bottom' => $parts[0], 'left' => $parts[1]];
    }

    if ($count === 3) {
      return ['top' => $parts[0], 'right' => $parts[1], 'bottom' => $parts[2], 'left' => $parts[1]];
    }

    return ['top' => $parts[0], 'right' => $parts[1], 'bottom' => $parts[2], 'left' => $parts[3]];
  }

  /**
   * @return array{top: string, right: string, bottom: string, left: string}
   */
  private static function normalize_box_spacing_defaults(mixed $defaults, ?string $alignment, bool $is_margin): array {
    if (is_array($defaults) && isset($defaults['top'], $defaults['right'], $defaults['bottom'], $defaults['left'])) {
      return [
        'top' => (string) $defaults['top'],
        'right' => (string) $defaults['right'],
        'bottom' => (string) $defaults['bottom'],
        'left' => (string) $defaults['left'],
      ];
    }

    if (is_string($defaults) && trim($defaults) !== '') {
      return self::expand_spacing_shorthand($defaults);
    }

    if ($is_margin && $alignment !== null) {
      return self::default_margin_sides_for_alignment($alignment);
    }

    return ['top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0'];
  }

  /**
   * @return array{top: string, right: string, bottom: string, left: string}
   */
  private static function sanitize_margin_box_spacing(mixed $value, string $alignment, mixed $default_margin): array {
    if (is_string($value) && trim($value) === '') {
      return self::default_margin_sides_for_alignment($alignment);
    }

    if (is_array($value) && self::is_box_spacing_input_empty($value)) {
      return self::default_margin_sides_for_alignment($alignment);
    }

    $defaults = self::normalize_box_spacing_defaults($default_margin, $alignment, true);

    return self::sanitize_box_spacing($value, $defaults, true);
  }

  /**
   * @param array<string, mixed> $value
   */
  private static function is_box_spacing_input_empty(array $value): bool {
    foreach (['top', 'right', 'bottom', 'left'] as $side) {
      if (trim((string) ($value[$side] ?? '')) !== '') {
        return false;
      }
    }

    return true;
  }

  /**
   * @param array{top: string, right: string, bottom: string, left: string} $defaults
   * @return array{top: string, right: string, bottom: string, left: string}
   */
  public static function sanitize_box_spacing(mixed $value, array $defaults, bool $allow_auto): array {
    if (is_string($value)) {
      if (trim($value) === '') {
        $value = [];
      } else {
        $value = self::expand_spacing_shorthand($value);
      }
    }

    if (!is_array($value)) {
      $value = [];
    }

    $sides = ['top', 'right', 'bottom', 'left'];
    $sanitized = [];

    foreach ($sides as $side) {
      $fallback = $defaults[$side];
      $token = self::sanitize_box_spacing_token($value[$side] ?? '', $fallback, $allow_auto);
      $sanitized[$side] = $token;
    }

    return $sanitized;
  }

  private static function sanitize_box_spacing_token(mixed $value, string $fallback, bool $allow_auto): string {
    $value = trim((string) $value);

    if ($value === '') {
      return $fallback;
    }

    if ($allow_auto && $value === 'auto') {
      return 'auto';
    }

    if ($value === '0') {
      return '0';
    }

    $size = self::sanitize_size($value, '', 0, 200);

    return $size !== '' ? $size : $fallback;
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, mixed>
   */
  private static function sanitize_styles(array $input, array $defaults): array {
    return [
      'backgroundColor' => self::sanitize_color($input['backgroundColor'] ?? $defaults['backgroundColor'], (string) $defaults['backgroundColor']),
      'textColor' => self::sanitize_color($input['textColor'] ?? $defaults['textColor'], (string) $defaults['textColor']),
      'fontFamily' => self::sanitize_font_family($input['fontFamily'] ?? $defaults['fontFamily'], (string) $defaults['fontFamily']),
      'fontSize' => self::sanitize_size($input['fontSize'] ?? $defaults['fontSize'], (string) $defaults['fontSize'], 10, 48),
      'borderRadius' => self::sanitize_size($input['borderRadius'] ?? $defaults['borderRadius'], (string) $defaults['borderRadius'], 0, 64),
      'fieldGap' => self::sanitize_size($input['fieldGap'] ?? $defaults['fieldGap'], (string) $defaults['fieldGap'], 0, 80),
      'boxShadow' => self::sanitize_box_shadow($input['boxShadow'] ?? $defaults['boxShadow'], (string) $defaults['boxShadow']),
      'frameBorderColor' => self::sanitize_color($input['frameBorderColor'] ?? $defaults['frameBorderColor'], (string) $defaults['frameBorderColor']),
      'frameBorderWidth' => self::sanitize_border_width(
        $input['frameBorderWidth'] ?? $defaults['frameBorderWidth'],
        (string) $defaults['frameBorderWidth']
      ),
      'frameBorderTop' => self::sanitize_bool($input['frameBorderTop'] ?? $defaults['frameBorderTop'], (bool) $defaults['frameBorderTop']),
      'frameBorderRight' => self::sanitize_bool($input['frameBorderRight'] ?? $defaults['frameBorderRight'], (bool) $defaults['frameBorderRight']),
      'frameBorderBottom' => self::sanitize_bool($input['frameBorderBottom'] ?? $defaults['frameBorderBottom'], (bool) $defaults['frameBorderBottom']),
      'frameBorderLeft' => self::sanitize_bool($input['frameBorderLeft'] ?? $defaults['frameBorderLeft'], (bool) $defaults['frameBorderLeft']),
    ];
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, mixed>
   */
  private static function sanitize_fields(array $input, array $defaults): array {
    return [
      'borderStyle' => self::sanitize_enum($input['borderStyle'] ?? $defaults['borderStyle'], self::BORDER_STYLES, (string) $defaults['borderStyle']),
      'borderColor' => self::sanitize_color($input['borderColor'] ?? $defaults['borderColor'], (string) $defaults['borderColor']),
      'borderWidth' => self::sanitize_border_width(
        $input['borderWidth'] ?? $defaults['borderWidth'],
        (string) $defaults['borderWidth']
      ),
      'borderTop' => self::sanitize_bool($input['borderTop'] ?? $defaults['borderTop'], (bool) $defaults['borderTop']),
      'borderRight' => self::sanitize_bool($input['borderRight'] ?? $defaults['borderRight'], (bool) $defaults['borderRight']),
      'borderBottom' => self::sanitize_bool($input['borderBottom'] ?? $defaults['borderBottom'], (bool) $defaults['borderBottom']),
      'borderLeft' => self::sanitize_bool($input['borderLeft'] ?? $defaults['borderLeft'], (bool) $defaults['borderLeft']),
      'backgroundColor' => self::sanitize_color($input['backgroundColor'] ?? $defaults['backgroundColor'], (string) $defaults['backgroundColor']),
      'placeholderColor' => self::sanitize_color($input['placeholderColor'] ?? $defaults['placeholderColor'], (string) $defaults['placeholderColor']),
      'hover' => self::sanitize_field_input_state($input['hover'] ?? [], $defaults['hover']),
      'active' => self::sanitize_field_input_state($input['active'] ?? [], $defaults['active']),
      'error' => self::sanitize_field_input_state($input['error'] ?? [], $defaults['error']),
      'labelFontSize' => self::sanitize_font_size_inherit($input['labelFontSize'] ?? $defaults['labelFontSize'], (string) $defaults['labelFontSize'], 10, 48),
      'labelLineHeight' => self::sanitize_line_height($input['labelLineHeight'] ?? $defaults['labelLineHeight'], (string) $defaults['labelLineHeight']),
      'labelFontWeight' => self::sanitize_font_weight($input['labelFontWeight'] ?? $defaults['labelFontWeight'], (string) $defaults['labelFontWeight']),
      'inputFontSize' => self::sanitize_size($input['inputFontSize'] ?? $defaults['inputFontSize'], (string) $defaults['inputFontSize'], 10, 48),
      'inputLineHeight' => self::sanitize_line_height($input['inputLineHeight'] ?? $defaults['inputLineHeight'], (string) $defaults['inputLineHeight']),
      'inputFontWeight' => self::sanitize_font_weight($input['inputFontWeight'] ?? $defaults['inputFontWeight'], (string) $defaults['inputFontWeight']),
      'inputWidth' => self::sanitize_size(
        $input['inputWidth'] ?? $defaults['inputWidth'],
        (string) ($defaults['inputWidth'] ?? '100%'),
        0,
        2000
      ),
      'inputMinWidth' => self::sanitize_size_or_auto(
        $input['inputMinWidth'] ?? $defaults['inputMinWidth'],
        (string) ($defaults['inputMinWidth'] ?? 'auto'),
        0,
        2000
      ),
      'inputHeight' => self::sanitize_size_or_auto(
        $input['inputHeight'] ?? $defaults['inputHeight'],
        (string) ($defaults['inputHeight'] ?? 'auto'),
        24,
        2000
      ),
      'inputMinHeight' => self::sanitize_size($input['inputMinHeight'] ?? $defaults['inputMinHeight'], (string) $defaults['inputMinHeight'], 24, 120),
      'inputPadding' => self::sanitize_box_spacing(
        $input['inputPadding'] ?? null,
        self::normalize_box_spacing_defaults($defaults['inputPadding'] ?? null, null, false),
        false
      ),
    ];
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, mixed>
   */
  private static function sanitize_calendar(array $input, array $defaults): array {
    return [
      'backgroundColor' => self::sanitize_color(
        $input['backgroundColor'] ?? $defaults['backgroundColor'],
        (string) $defaults['backgroundColor']
      ),
      'selectedDayColor' => self::sanitize_color(
        $input['selectedDayColor'] ?? $defaults['selectedDayColor'],
        (string) $defaults['selectedDayColor']
      ),
      'todayColor' => self::sanitize_color(
        $input['todayColor'] ?? $defaults['todayColor'],
        (string) $defaults['todayColor']
      ),
      'dayHoverColor' => self::sanitize_color(
        $input['dayHoverColor'] ?? $defaults['dayHoverColor'],
        (string) $defaults['dayHoverColor']
      ),
    ];
  }

  private static function sanitize_buttons(array $input, array $defaults): array {
    $border_radius_default = (string) ($defaults['borderRadius'] ?? '4px');

    return [
      'normal' => self::sanitize_button_state($input['normal'] ?? [], $defaults['normal']),
      'hover' => self::sanitize_button_state($input['hover'] ?? [], $defaults['hover']),
      'active' => self::sanitize_button_state($input['active'] ?? [], $defaults['active']),
      'borderRadius' => self::sanitize_size(
        $input['borderRadius'] ?? $border_radius_default,
        $border_radius_default,
        0,
        64
      ),
      'borderWidth' => self::sanitize_border_width(
        $input['borderWidth'] ?? $defaults['borderWidth'],
        (string) $defaults['borderWidth']
      ),
      'borderTop' => self::sanitize_bool($input['borderTop'] ?? $defaults['borderTop'], (bool) $defaults['borderTop']),
      'borderRight' => self::sanitize_bool($input['borderRight'] ?? $defaults['borderRight'], (bool) $defaults['borderRight']),
      'borderBottom' => self::sanitize_bool($input['borderBottom'] ?? $defaults['borderBottom'], (bool) $defaults['borderBottom']),
      'borderLeft' => self::sanitize_bool($input['borderLeft'] ?? $defaults['borderLeft'], (bool) $defaults['borderLeft']),
      'textTransform' => self::sanitize_enum($input['textTransform'] ?? $defaults['textTransform'], self::TEXT_TRANSFORMS, (string) $defaults['textTransform']),
      'fontSize' => self::sanitize_font_size_inherit($input['fontSize'] ?? $defaults['fontSize'], (string) $defaults['fontSize'], 10, 48),
      'lineHeight' => self::sanitize_line_height($input['lineHeight'] ?? $defaults['lineHeight'], (string) $defaults['lineHeight']),
      'fontWeight' => self::sanitize_font_weight($input['fontWeight'] ?? $defaults['fontWeight'], (string) $defaults['fontWeight']),
      'width' => self::sanitize_size(
        $input['width'] ?? $defaults['width'],
        (string) ($defaults['width'] ?? '100%'),
        0,
        2000
      ),
      'minWidth' => self::sanitize_size_or_auto(
        $input['minWidth'] ?? $defaults['minWidth'],
        (string) ($defaults['minWidth'] ?? 'auto'),
        0,
        2000
      ),
      'height' => self::sanitize_size_or_auto(
        $input['height'] ?? $defaults['height'],
        (string) ($defaults['height'] ?? 'auto'),
        24,
        2000
      ),
      'minHeight' => self::sanitize_size($input['minHeight'] ?? $defaults['minHeight'], (string) $defaults['minHeight'], 24, 120),
      'padding' => self::sanitize_box_spacing(
        $input['padding'] ?? null,
        self::normalize_box_spacing_defaults($defaults['padding'] ?? null, null, false),
        false
      ),
    ];
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, mixed>
   */
  private static function sanitize_messages(array $input, array $defaults): array {
    return [
      'fontSize' => self::sanitize_font_size_inherit($input['fontSize'] ?? $defaults['fontSize'], (string) $defaults['fontSize'], 10, 48),
      'lineHeight' => self::sanitize_line_height($input['lineHeight'] ?? $defaults['lineHeight'], (string) $defaults['lineHeight']),
      'fontWeight' => self::sanitize_font_weight($input['fontWeight'] ?? $defaults['fontWeight'], (string) $defaults['fontWeight']),
      'success' => self::sanitize_message_style($input['success'] ?? [], $defaults['success']),
      'error' => self::sanitize_message_style($input['error'] ?? [], $defaults['error']),
    ];
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, string>
   */
  private static function sanitize_button_state(array $input, array $defaults): array {
    return [
      'backgroundColor' => self::sanitize_color($input['backgroundColor'] ?? $defaults['backgroundColor'], (string) $defaults['backgroundColor']),
      'textColor' => self::sanitize_color($input['textColor'] ?? $defaults['textColor'], (string) $defaults['textColor']),
      'borderColor' => self::sanitize_color($input['borderColor'] ?? $defaults['borderColor'], (string) $defaults['borderColor']),
    ];
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, string>
   */
  private static function sanitize_field_input_state(array $input, array $defaults): array {
    return [
      'borderColor' => self::sanitize_color($input['borderColor'] ?? $defaults['borderColor'], (string) $defaults['borderColor']),
      'textColor' => self::sanitize_color($input['textColor'] ?? $defaults['textColor'], (string) $defaults['textColor']),
    ];
  }

  /**
   * @param array<string, mixed> $input
   * @param array<string, mixed> $defaults
   * @return array<string, string>
   */
  private static function sanitize_message_style(array $input, array $defaults): array {
    return [
      'backgroundColor' => self::sanitize_color($input['backgroundColor'] ?? $defaults['backgroundColor'], (string) $defaults['backgroundColor']),
      'textColor' => self::sanitize_color($input['textColor'] ?? $defaults['textColor'], (string) $defaults['textColor']),
      'borderColor' => self::sanitize_color($input['borderColor'] ?? $defaults['borderColor'], (string) $defaults['borderColor']),
    ];
  }

  public static function sanitize_color(mixed $value, string $fallback): string {
    $value = trim((string) $value);

    if ($value === '') {
      return $fallback;
    }

    $hex = sanitize_hex_color($value);
    if ($hex !== null) {
      return $hex;
    }

    if (preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(?:,\s*(?:0|1|0?\.\d+)\s*)?\)$/i', $value) === 1) {
      return $value;
    }

    return $fallback;
  }

  /**
   * @param int $min Minimum in px; em/rem values are compared at 16px per unit.
   * @param int $max Maximum in px; percentages are always limited to 0–100%.
   */
  public static function sanitize_border_width(mixed $value, string $fallback): string {
    return self::sanitize_size($value, $fallback, 0, self::MAX_BORDER_WIDTH_PX);
  }

  public static function sanitize_size(mixed $value, string $fallback, int $min = 0, int $max = 999): string {
    $value = trim((string) $value);

    if (preg_match('/^(\d+(?:\.\d+)?)(px|rem|em|%)$/', $value, $matches) !== 1) {
      return $fallback;
    }

    $number = (float) $matches[1];
    $unit = $matches[2];

    if ($unit === '%') {
      $in_range = $number <= 100;
    } else {
      $px = $unit === 'px' ? $number : $number * self::ROOT_FONT_SIZE_PX;
      $in_range = $px >= $min && $px <= $max;
    }

    if (!$in_range) {
      return $fallback;
    }

    return $matches[1].$matches[2];
  }

  public static function sanitize_spacing(mixed $value, string $fallback): string {
    $value = trim((string) $value);

    if ($value === '') {
      return $fallback;
    }

    if (preg_match('/^(?:(?:\d+(?:\.\d+)?(?:px|rem|em|%)|0))(?:\s+(?:\d+(?:\.\d+)?(?:px|rem|em|%)|0)){0,3}$/', $value) === 1) {
      return $value;
    }

    return self::sanitize_size($value, $fallback);
  }

  public static function sanitize_custom_css(string $value): string {
    $value = wp_strip_all_tags($value);
    $value = str_ireplace('</style>', '', $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

    if (strlen($value) > self::CUSTOM_CSS_MAX_LENGTH) {
      $value = substr($value, 0, self::CUSTOM_CSS_MAX_LENGTH);
    }

    return $value;
  }

  /**
   * @param mixed $value Raw enum value.
   * @param list<string> $allowed Allowed values.
   */
  private static function sanitize_enum(mixed $value, array $allowed, string $fallback): string {
    $value = sanitize_key((string) $value);

    return in_array($value, $allowed, true) ? $value : $fallback;
  }

  private static function sanitize_bool(mixed $value, bool $fallback): bool {
    if (is_bool($value)) {
      return $value;
    }

    if (is_string($value)) {
      $normalized = strtolower(trim($value));
      if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
        return true;
      }
      if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
        return false;
      }
    }

    if (is_int($value) || is_float($value)) {
      return (bool) $value;
    }

    return $fallback;
  }

  private static function sanitize_font_family(mixed $value, string $fallback): string {
    $value = sanitize_text_field((string) $value);
    if (strtolower(trim($value)) === 'inherit') {
      return 'inherit';
    }

    $value = preg_replace('/[<>"\']/', '', $value) ?? '';

    return $value !== '' ? $value : $fallback;
  }

  private static function sanitize_font_weight(mixed $value, string $fallback): string {
    $value = trim((string) $value);
    $allowed = ['inherit', '100', '200', '300', '400', '500', '600', '700', '800', '900', 'normal', 'bold'];

    return in_array($value, $allowed, true) ? $value : $fallback;
  }

  public static function sanitize_max_width(mixed $value, string $fallback): string {
    if (self::is_inherit_keyword($value)) {
      return 'inherit';
    }

    return self::sanitize_size($value, $fallback, 200, 2000);
  }

  public static function sanitize_size_or_auto(mixed $value, string $fallback, int $min = 0, int $max = 999): string {
    if (strtolower(trim((string) $value)) === 'auto') {
      return 'auto';
    }

    return self::sanitize_size($value, $fallback, $min, $max);
  }

  public static function sanitize_font_size_inherit(mixed $value, string $fallback, int $min, int $max): string {
    if (self::is_inherit_keyword($value)) {
      return 'inherit';
    }

    return self::sanitize_size($value, $fallback, $min, $max);
  }

  public static function sanitize_line_height(mixed $value, string $fallback): string {
    $value = trim((string) $value);

    if ($value === '') {
      return $fallback;
    }

    if (self::is_inherit_keyword($value)) {
      return 'inherit';
    }

    if (preg_match('/^\d+(\.\d+)?$/', $value) === 1) {
      $number = (float) $value;

      return $number >= 0.5 && $number <= 5 ? $value : $fallback;
    }

    return self::sanitize_size($value, $fallback, 8, 96);
  }

  private static function is_inherit_keyword(mixed $value): bool {
    return strtolower(trim((string) $value)) === 'inherit';
  }

  private static function sanitize_box_shadow(mixed $value, string $fallback): string {
    $value = trim((string) $value);

    if ($value === 'none') {
      return 'none';
    }

    if (preg_match('/^0(?:px)?\s+0(?:px)?\s+0(?:px)?\s+0(?:px)?\s+rgba?\([^)]+\)$/i', $value) === 1) {
      return $value;
    }

    if (preg_match('/^0px\s+0px\s+\d+(?:px)?\s+0px\s+rgba?\([^)]+\)$/i', $value) === 1) {
      return $value;
    }

    if (preg_match('/^0\s+\d+px\s+\d+px\s+rgba?\([^)]+\)$/i', $value) === 1) {
      return $value;
    }

    return $fallback;
  }

  /**
   * @param mixed $value Raw brand color.
   */
  public static function sanitize_brand_color(mixed $value, ?string $fallback = null): ?string {
    $normalized = Zippio_Form_Appearance_Brand::normalize_brand_hex((string) $value);
    if ($normalized !== null) {
      return $normalized;
    }

    if ($fallback !== null) {
      return Zippio_Form_Appearance_Brand::normalize_brand_hex($fallback);
    }

    return null;
  }

  /**
   * @param array<string, mixed> $settings
   *
   * @return array<string, mixed>
   */
  private static function apply_brand_driven_roles(array $settings, string $brand_color): array {
    $preset_body = [
      'general' => $settings['general'],
      'styles' => $settings['styles'],
      'fields' => $settings['fields'],
      'buttons' => $settings['buttons'],
      'messages' => $settings['messages'],
      'calendar' => $settings['calendar'],
      'customCss' => $settings['customCss'],
    ];

    $branded = Zippio_Form_Appearance_Brand::apply_brand_to_preset($preset_body, $brand_color);

    $settings['fields']['active']['borderColor'] = $branded['fields']['active']['borderColor'];
    $settings['fields']['active']['textColor'] = $branded['fields']['active']['textColor'];

    foreach (['normal', 'hover', 'active'] as $state) {
      foreach (['backgroundColor', 'borderColor', 'textColor'] as $key) {
        $settings['buttons'][$state][$key] = $branded['buttons'][$state][$key];
      }
    }

    $settings['calendar']['selectedDayColor'] = $branded['calendar']['selectedDayColor'];

    return $settings;
  }

}
