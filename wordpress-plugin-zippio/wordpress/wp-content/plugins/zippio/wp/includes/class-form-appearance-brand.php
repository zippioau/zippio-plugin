<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance_Brand {
  /**
   * @return list<string> Uppercase #RRGGBB swatches for the Appearance tab.
   */
  public static function brand_swatches(): array {
    return [
      '#12355B',
      '#1F4D3A',
      '#E07A2F',
      '#C0392B',
      '#3A3A3A',
      '#3A8FBF',
      '#0F6E6E',
      '#C5922C',
    ];
  }

  /**
   * @return string|null Uppercase #RRGGBB when valid; null when rejected.
   */
  public static function normalize_brand_hex(string $value): ?string {
    $trimmed = trim($value);
    if ($trimmed === '') {
      return null;
    }

    if (preg_match('/^#([0-9a-fA-F]{3})$/', $trimmed, $short_match) === 1) {
      $channels = $short_match[1];
      return '#' .
        strtoupper($channels[0] . $channels[0] . $channels[1] . $channels[1] . $channels[2] . $channels[2]);
    }

    if (preg_match('/^#([0-9a-fA-F]{6})$/', $trimmed, $full_match) === 1) {
      return '#' . strtoupper($full_match[1]);
    }

    return null;
  }

  public static function darken_brand_hex(string $hex): string {
    $channels = self::parse_hex_channels($hex);
    if ($channels === null) {
      throw new InvalidArgumentException('Invalid brand hex: ' . $hex);
    }

    $darkened = [];
    foreach ($channels as $channel) {
      $value = (int) round($channel * 0.82);
      $darkened[] = max(0, min(255, $value));
    }

    return self::channels_to_hex($darkened);
  }

  public static function readable_text(string $background_hex): string {
    $black_contrast = self::contrast_ratio('#000000', $background_hex);
    $white_contrast = self::contrast_ratio('#FFFFFF', $background_hex);

    if ($white_contrast > $black_contrast) {
      return '#FFFFFF';
    }

    return '#000000';
  }

  public static function brand_focus_ring(string $hex): string {
    $channels = self::parse_hex_channels($hex);
    if ($channels === null) {
      throw new InvalidArgumentException('Invalid brand hex: ' . $hex);
    }

    [$r, $g, $b] = $channels;

    return sprintf('rgba(%d, %d, %d, 0.35)', $r, $g, $b);
  }

  /**
   * @param array<string, mixed> $preset
   *
   * @return array<string, mixed>
   */
  public static function apply_brand_to_preset(array $preset, string $brand_hex): array {
    $brand = self::normalize_brand_hex($brand_hex);
    if ($brand === null) {
      throw new InvalidArgumentException('Invalid brand hex: ' . $brand_hex);
    }

    $hover = self::darken_brand_hex($brand);
    $next = json_decode((string) wp_json_encode($preset), true);
    if (!is_array($next)) {
      throw new RuntimeException('Preset could not be cloned.');
    }

    $next['fields']['active']['borderColor'] = $brand;
    $next['fields']['active']['textColor'] = $brand;

    $next['buttons']['normal']['backgroundColor'] = $brand;
    $next['buttons']['normal']['borderColor'] = $brand;
    $next['buttons']['normal']['textColor'] = self::readable_text($brand);

    $next['buttons']['hover']['backgroundColor'] = $hover;
    $next['buttons']['hover']['borderColor'] = $hover;
    $next['buttons']['hover']['textColor'] = self::readable_text($hover);

    $next['buttons']['active']['backgroundColor'] = $hover;
    $next['buttons']['active']['borderColor'] = $hover;
    $next['buttons']['active']['textColor'] = self::readable_text($hover);

    if (!is_array($next['calendar'] ?? null)) {
      $next['calendar'] = [
        'backgroundColor' => '#FFFFFF',
        'selectedDayBackground' => '#000000',
        'selectedDayColor' => '#FFFFFF',
        'todayBackground' => '#959EA9',
        'todayColor' => '#FFFFFF',
        'dayHoverBackground' => '#E6E6E6',
        'dayHoverColor' => '#000000',
      ];
    }
    $next['calendar']['selectedDayBackground'] = $brand;
    $next['calendar']['selectedDayColor'] = self::readable_text($brand);

    return $next;
  }

  /**
   * @return array{0: int, 1: int, 2: int}|null
   */
  private static function parse_hex_channels(string $hex): ?array {
    $normalized = self::normalize_brand_hex($hex);
    if ($normalized === null) {
      return null;
    }

    $channels = substr($normalized, 1);

    return [
      hexdec(substr($channels, 0, 2)),
      hexdec(substr($channels, 2, 2)),
      hexdec(substr($channels, 4, 2)),
    ];
  }

  /**
   * @param array<int, int> $channels
   */
  private static function channels_to_hex(array $channels): string {
    return sprintf(
      '#%02X%02X%02X',
      $channels[0],
      $channels[1],
      $channels[2],
    );
  }

  private static function srgb_channel_to_linear(int $channel): float {
    $normalized = $channel / 255;
    if ($normalized <= 0.03928) {
      return $normalized / 12.92;
    }

    return (($normalized + 0.055) / 1.055) ** 2.4;
  }

  private static function relative_luminance(string $hex): float {
    $channels = self::parse_hex_channels($hex);
    if ($channels === null) {
      throw new InvalidArgumentException('Invalid brand hex: ' . $hex);
    }

    $linear = array_map(
      static fn (int $channel): float => self::srgb_channel_to_linear($channel),
      $channels,
    );

    return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
  }

  private static function contrast_ratio(string $foreground_hex, string $background_hex): float {
    $foreground = self::relative_luminance($foreground_hex);
    $background = self::relative_luminance($background_hex);
    $lighter = max($foreground, $background);
    $darker = min($foreground, $background);

    return ($lighter + 0.05) / ($darker + 0.05);
  }
}