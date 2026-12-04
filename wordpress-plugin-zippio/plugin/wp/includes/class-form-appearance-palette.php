<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance_Palette {
  private const MAX_COLORS = 5;

  /**
   * @param mixed $raw wp_get_global_settings( [ 'color', 'palette' ] ) shape or a test fixture.
   *
   * @return list<array{color: string, name: string, slug: string}>
   */
  public static function read_palette($raw): array {
    $entries = self::flatten_palette_entries($raw);
    $result = [];
    $seen = [];

    foreach ($entries as $entry) {
      if (!is_array($entry)) {
        continue;
      }

      $color = isset($entry['color']) && is_string($entry['color'])
        ? Zippio_Form_Appearance_Brand::normalize_brand_hex($entry['color'])
        : null;
      if ($color === null) {
        continue;
      }

      if (isset($seen[$color])) {
        continue;
      }

      $seen[$color] = true;
      $result[] = [
        'color' => $color,
        'name' => isset($entry['name']) && is_string($entry['name']) ? $entry['name'] : '',
        'slug' => isset($entry['slug']) && is_string($entry['slug']) ? $entry['slug'] : '',
      ];

      if (count($result) >= self::MAX_COLORS) {
        break;
      }
    }

    return $result;
  }

  /**
   * @param mixed $raw
   *
   * @return list<mixed>
   */
  private static function flatten_palette_entries($raw): array {
    if (!is_array($raw) || $raw === []) {
      return [];
    }

    if (self::is_origin_keyed_palette($raw)) {
      $merged = [];
      foreach (['theme', 'custom'] as $origin) {
        if (!isset($raw[$origin]) || !is_array($raw[$origin])) {
          continue;
        }

        foreach ($raw[$origin] as $entry) {
          $merged[] = $entry;
        }
      }

      return $merged;
    }

    if (array_is_list($raw)) {
      return $raw;
    }

    return [];
  }

  /**
   * @param array<mixed> $raw
   */
  private static function is_origin_keyed_palette(array $raw): bool {
    return isset($raw['theme']) || isset($raw['custom']) || isset($raw['default']);
  }
}