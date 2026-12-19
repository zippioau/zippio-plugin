<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance_Palette;

/**
 * @coversDefaultClass Zippio_Form_Appearance_Palette
 */
final class FormAppearancePaletteTest extends TestCase {
  public function test_origin_keyed_palette_uses_theme_then_custom_and_ignores_default(): void {
    $fixture = [
      'theme' => [
        ['color' => '#111111', 'name' => 'Theme A', 'slug' => 'theme-a'],
        ['color' => '#222222', 'name' => 'Theme B', 'slug' => 'theme-b'],
      ],
      'custom' => [
        ['color' => '#333333', 'name' => 'Custom A', 'slug' => 'custom-a'],
      ],
      'default' => [
        ['color' => '#ABCDEF', 'name' => 'Core', 'slug' => 'core'],
      ],
    ];

    $palette = Zippio_Form_Appearance_Palette::read_palette($fixture);

    $this->assertSame(
      [
        ['color' => '#111111', 'name' => 'Theme A', 'slug' => 'theme-a'],
        ['color' => '#222222', 'name' => 'Theme B', 'slug' => 'theme-b'],
        ['color' => '#333333', 'name' => 'Custom A', 'slug' => 'custom-a'],
      ],
      $palette,
    );
  }

  public function test_flat_palette_list_is_used_in_order(): void {
    $fixture = [
      ['color' => '#abc', 'name' => 'Short', 'slug' => 'short'],
      ['color' => '#123456', 'name' => 'Full', 'slug' => 'full'],
    ];

    $palette = Zippio_Form_Appearance_Palette::read_palette($fixture);

    $this->assertSame(
      [
        ['color' => '#AABBCC', 'name' => 'Short', 'slug' => 'short'],
        ['color' => '#123456', 'name' => 'Full', 'slug' => 'full'],
      ],
      $palette,
    );
  }

  public function test_palette_normalizes_dedupes_and_caps_at_five(): void {
    $fixture = [
      ['color' => '#111111', 'name' => 'One', 'slug' => 'one'],
      ['color' => '#111', 'name' => 'Dup', 'slug' => 'dup'],
      ['color' => 'not-a-color', 'name' => 'Bad', 'slug' => 'bad'],
      ['color' => '#222222', 'name' => 'Two', 'slug' => 'two'],
      ['color' => '#333333', 'name' => 'Three', 'slug' => 'three'],
      ['color' => '#444444', 'name' => 'Four', 'slug' => 'four'],
      ['color' => '#555555', 'name' => 'Five', 'slug' => 'five'],
      ['color' => '#666666', 'name' => 'Six', 'slug' => 'six'],
    ];

    $palette = Zippio_Form_Appearance_Palette::read_palette($fixture);

    $this->assertCount(5, $palette);
    $this->assertSame('#111111', $palette[0]['color']);
    $this->assertSame('#555555', $palette[4]['color']);
  }

  public function test_palette_keeps_one_or_two_valid_colors(): void {
    $this->assertSame(
      [['color' => '#0F6E6E', 'name' => 'Teal', 'slug' => 'teal']],
      Zippio_Form_Appearance_Palette::read_palette([
        ['color' => '#0F6E6E', 'name' => 'Teal', 'slug' => 'teal'],
      ]),
    );

    $this->assertCount(
      2,
      Zippio_Form_Appearance_Palette::read_palette([
        ['color' => '#0F6E6E', 'name' => 'Teal', 'slug' => 'teal'],
        ['color' => '#E07A2F', 'name' => 'Orange', 'slug' => 'orange'],
      ]),
    );
  }

  public function test_palette_returns_empty_when_no_valid_colors(): void {
    $this->assertSame([], Zippio_Form_Appearance_Palette::read_palette([]));
    $this->assertSame([], Zippio_Form_Appearance_Palette::read_palette([
      ['color' => 'red', 'name' => 'Bad', 'slug' => 'bad'],
    ]));
  }
}