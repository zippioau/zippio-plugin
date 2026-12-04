<?php

defined('ABSPATH') || exit;

class Zippio_Form_Appearance_Theme_Font {
  /**
   * @param mixed $typography Global typography settings or a test fixture.
   * @param mixed $font_presets Global font family presets or a test fixture.
   */
  public static function resolve_font_family($typography, $font_presets = null): string {
    $raw = self::read_typography_font_family($typography);
    if ($raw === '') {
      return '';
    }

    if (preg_match('/^var\(\s*--wp--preset--font-family--([a-z0-9-]+)\s*\)$/i', $raw, $matches) === 1) {
      $raw = self::font_family_from_preset_slug($font_presets, $matches[1]);
      if ($raw === '') {
        return '';
      }
    }

    if (preg_match('/^var\(/i', trim($raw)) === 1) {
      return '';
    }

    return trim($raw);
  }

  /**
   * @param mixed $typography
   */
  private static function read_typography_font_family($typography): string {
    if (is_array($typography) && isset($typography['fontFamily']) && is_string($typography['fontFamily'])) {
      return trim($typography['fontFamily']);
    }

    if (is_string($typography)) {
      return trim($typography);
    }

    return '';
  }

  /**
   * @param mixed $font_presets
   */
  private static function font_family_from_preset_slug($font_presets, string $slug): string {
    $entries = self::flatten_font_preset_entries($font_presets);

    foreach ($entries as $entry) {
      if (!is_array($entry)) {
        continue;
      }

      $entry_slug = isset($entry['slug']) && is_string($entry['slug']) ? $entry['slug'] : '';
      if (strcasecmp($entry_slug, $slug) !== 0) {
        continue;
      }

      $family = isset($entry['fontFamily']) && is_string($entry['fontFamily'])
        ? trim($entry['fontFamily'])
        : '';
      if ($family !== '' && preg_match('/^var\(/i', $family) !== 1) {
        return $family;
      }
    }

    return '';
  }

  /**
   * @param mixed $font_presets
   *
   * @return list<mixed>
   */
  private static function flatten_font_preset_entries($font_presets): array {
    if (!is_array($font_presets) || $font_presets === []) {
      return [];
    }

    if (isset($font_presets['theme']) || isset($font_presets['custom']) || isset($font_presets['default'])) {
      $merged = [];
      foreach (['theme', 'custom'] as $origin) {
        if (!isset($font_presets[$origin]) || !is_array($font_presets[$origin])) {
          continue;
        }

        foreach ($font_presets[$origin] as $entry) {
          $merged[] = $entry;
        }
      }

      return $merged;
    }

    if (array_is_list($font_presets)) {
      return $font_presets;
    }

    return [];
  }
}