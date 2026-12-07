<?php

declare(strict_types=1);

namespace Zippio\Tests;

use InvalidArgumentException;
use Zippio_Form_Appearance_Brand;
use Zippio_Form_Appearance_Presets;

/**
 * @covers \Zippio_Form_Appearance_Brand
 */
final class FormAppearanceBrandTest extends TestCase {
  public function test_normalize_brand_hex_expands_and_uppercases_rgb(): void {
    $this->assertSame('#AABBCC', Zippio_Form_Appearance_Brand::normalize_brand_hex('#abc'));
    $this->assertSame('#E07A2F', Zippio_Form_Appearance_Brand::normalize_brand_hex('#E07A2F'));
  }

  public function test_normalize_brand_hex_rejects_invalid_values(): void {
    $invalid = ['', '#abcd', '#AABBCCDD', 'rgb(0, 0, 0)', 'red', 'E07A2F', '#gggggg'];
    foreach ($invalid as $value) {
      $this->assertNull(Zippio_Form_Appearance_Brand::normalize_brand_hex($value));
    }
  }

  public function test_darken_brand_hex_matches_architecture_fixtures(): void {
    $this->assertSame('#000000', Zippio_Form_Appearance_Brand::darken_brand_hex('#000000'));
    $this->assertSame('#B86427', Zippio_Form_Appearance_Brand::darken_brand_hex('#E07A2F'));
    $this->assertSame('#D1D1D1', Zippio_Form_Appearance_Brand::darken_brand_hex('#FFFFFF'));
  }

  public function test_readable_text_matches_architecture_fixtures(): void {
    $this->assertSame('#FFFFFF', Zippio_Form_Appearance_Brand::readable_text('#000000'));
    $this->assertSame('#000000', Zippio_Form_Appearance_Brand::readable_text('#FFFFFF'));
    $this->assertSame('#000000', Zippio_Form_Appearance_Brand::readable_text('#E07A2F'));
    $this->assertSame('#000000', Zippio_Form_Appearance_Brand::readable_text('#B86427'));
    $this->assertSame('#FFFFFF', Zippio_Form_Appearance_Brand::readable_text('#0F6E6E'));
  }

  public function test_apply_brand_to_preset_updates_driven_roles_only(): void {
    $before = Zippio_Form_Appearance_Presets::get_minimal();
    $after = Zippio_Form_Appearance_Brand::apply_brand_to_preset($before, '#E07A2F');

    $this->assertSame($before['styles']['borderRadius'], $after['styles']['borderRadius']);
    $this->assertSame($before['styles']['fieldGap'], $after['styles']['fieldGap']);
    $this->assertSame($before['styles']['boxShadow'], $after['styles']['boxShadow']);
    $this->assertSame($before['styles']['frameBorderColor'], $after['styles']['frameBorderColor']);
    $this->assertSame($before['messages'], $after['messages']);

    $this->assertSame('#E07A2F', $after['buttons']['normal']['backgroundColor']);
    $this->assertSame('#E07A2F', $after['buttons']['normal']['borderColor']);
    $this->assertSame('#000000', $after['buttons']['normal']['textColor']);
    $this->assertSame($before['buttons']['borderRadius'], $after['buttons']['borderRadius']);

    $this->assertSame('#B86427', $after['buttons']['hover']['backgroundColor']);
    $this->assertSame('#B86427', $after['buttons']['hover']['borderColor']);
    $this->assertSame('#000000', $after['buttons']['hover']['textColor']);

    $this->assertSame('#B86427', $after['buttons']['active']['backgroundColor']);
    $this->assertSame('#B86427', $after['buttons']['active']['borderColor']);
    $this->assertSame('#000000', $after['buttons']['active']['textColor']);

    $this->assertSame($before['fields']['borderColor'], $after['fields']['borderColor']);
    $this->assertSame('#E07A2F', $after['fields']['active']['borderColor']);
    $this->assertSame('#E07A2F', $after['fields']['active']['textColor']);
    $this->assertSame('#E07A2F', $after['calendar']['selectedDayBackground']);
    $this->assertSame('#000000', $after['calendar']['selectedDayColor']);
  }

  public function test_apply_brand_to_preset_uses_white_text_on_teal(): void {
    $preset = Zippio_Form_Appearance_Presets::get_minimal();
    $after = Zippio_Form_Appearance_Brand::apply_brand_to_preset($preset, '#0F6E6E');

    $this->assertSame('#FFFFFF', $after['buttons']['normal']['textColor']);
    $this->assertSame('#FFFFFF', $after['buttons']['hover']['textColor']);
  }

  public function test_apply_brand_to_preset_rejects_invalid_hex(): void {
    $preset = Zippio_Form_Appearance_Presets::get_minimal();
    $this->expectException(InvalidArgumentException::class);
    Zippio_Form_Appearance_Brand::apply_brand_to_preset($preset, 'red');
  }

  public function test_brand_focus_ring_for_orange_fixture(): void {
    $this->assertSame(
      'rgba(224, 122, 47, 0.35)',
      Zippio_Form_Appearance_Brand::brand_focus_ring('#E07A2F'),
    );
  }
}