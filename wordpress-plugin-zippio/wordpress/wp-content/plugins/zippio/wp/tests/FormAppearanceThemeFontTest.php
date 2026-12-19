<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance_Theme_Font;

/**
 * @coversDefaultClass Zippio_Form_Appearance_Theme_Font
 */
final class FormAppearanceThemeFontTest extends TestCase {
  public function test_resolves_concrete_typography_font_family(): void {
    $this->assertSame(
      'Georgia, serif',
      Zippio_Form_Appearance_Theme_Font::resolve_font_family(['fontFamily' => 'Georgia, serif']),
    );
  }

  public function test_resolves_font_preset_var_to_concrete_family(): void {
    $typography = ['fontFamily' => 'var(--wp--preset--font-family--heading)'];
    $presets = [
      ['slug' => 'heading', 'fontFamily' => 'Inter, sans-serif', 'name' => 'Heading'],
    ];

    $this->assertSame('Inter, sans-serif', Zippio_Form_Appearance_Theme_Font::resolve_font_family($typography, $presets));
  }

  public function test_returns_empty_for_unresolved_var(): void {
    $this->assertSame(
      '',
      Zippio_Form_Appearance_Theme_Font::resolve_font_family(['fontFamily' => 'var(--wp--preset--font-family--missing)']),
    );
    $this->assertSame(
      '',
      Zippio_Form_Appearance_Theme_Font::resolve_font_family(['fontFamily' => 'var(--other)']),
    );
  }
}