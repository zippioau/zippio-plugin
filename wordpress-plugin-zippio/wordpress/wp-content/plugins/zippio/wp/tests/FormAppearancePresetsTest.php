<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance;
use Zippio_Form_Appearance_Presets;

/**
 * @covers \Zippio_Form_Appearance_Presets
 */
final class FormAppearancePresetsTest extends TestCase {
  /**
   * @return list<string>
   */
  private function preset_top_level_keys(): array {
    return ['general', 'styles', 'fields', 'buttons', 'messages', 'customCss'];
  }

  public function test_get_minimal_returns_complete_preset_shape(): void {
    $minimal = Zippio_Form_Appearance_Presets::get_minimal();

    foreach ($this->preset_top_level_keys() as $key) {
      $this->assertArrayHasKey($key, $minimal);
    }

    $this->assertIsArray($minimal['general']);
    $this->assertIsArray($minimal['styles']);
    $this->assertIsArray($minimal['fields']);
    $this->assertIsArray($minimal['buttons']);
    $this->assertIsArray($minimal['messages']);
    $this->assertSame('', $minimal['customCss']);
    $this->assertArrayHasKey('normal', $minimal['buttons']);
    $this->assertArrayHasKey('hover', $minimal['buttons']);
    $this->assertArrayHasKey('active', $minimal['buttons']);
    $this->assertArrayHasKey('success', $minimal['messages']);
    $this->assertArrayHasKey('error', $minimal['messages']);
  }

  public function test_get_minimal_has_expected_token_values(): void {
    $minimal = Zippio_Form_Appearance_Presets::get_minimal();

    $this->assertSame('inherit', $minimal['general']['maxWidth']);
    $this->assertSame('0', $minimal['general']['padding']['top']);
    $this->assertSame('0', $minimal['general']['margin']['top']);
    $this->assertSame('auto', $minimal['general']['margin']['right']);
    $this->assertSame('left', $minimal['general']['alignment']);
    $this->assertSame('32px', $minimal['general']['buttonGap']);
    $this->assertSame('32px', $minimal['general']['messageGap']);
    $this->assertSame('#FFFFFF', $minimal['styles']['backgroundColor']);
    $this->assertSame('inherit', $minimal['styles']['fontFamily']);
    $this->assertSame('none', $minimal['styles']['boxShadow']);
    $this->assertSame('#E2E2E2', $minimal['styles']['frameBorderColor']);
    $this->assertSame('1px', $minimal['styles']['frameBorderWidth']);
    $this->assertFalse($minimal['styles']['frameBorderTop']);
    $this->assertFalse($minimal['styles']['frameBorderRight']);
    $this->assertFalse($minimal['styles']['frameBorderBottom']);
    $this->assertFalse($minimal['styles']['frameBorderLeft']);
    $this->assertSame('100%', $minimal['fields']['inputWidth']);
    $this->assertSame('auto', $minimal['fields']['inputMinWidth']);
    $this->assertSame('auto', $minimal['fields']['inputHeight']);
    $this->assertSame('#000000', $minimal['fields']['active']['borderColor']);
    $this->assertSame('#000000', $minimal['buttons']['hover']['backgroundColor']);
    $this->assertSame('none', $minimal['buttons']['textTransform']);
    $this->assertSame('4px', $minimal['buttons']['borderRadius']);
    $this->assertSame('#4CAF50', $minimal['messages']['success']['backgroundColor']);
    $this->assertSame('#F44336', $minimal['messages']['error']['backgroundColor']);
  }

  public function test_get_preset_returns_theme_specific_tokens(): void {
    $minimal = Zippio_Form_Appearance_Presets::get_minimal();
    $modern = Zippio_Form_Appearance_Presets::get_modern();
    $classic = Zippio_Form_Appearance_Presets::get_classic();

    $this->assertSame($minimal, Zippio_Form_Appearance_Presets::get_preset(Zippio_Form_Appearance::THEME_MINIMAL));
    $this->assertSame($modern, Zippio_Form_Appearance_Presets::get_preset(Zippio_Form_Appearance::THEME_MODERN));
    $this->assertSame($classic, Zippio_Form_Appearance_Presets::get_preset(Zippio_Form_Appearance::THEME_CLASSIC));
    $this->assertSame($minimal, Zippio_Form_Appearance_Presets::get_preset('neon'));
  }

  public function test_modern_and_classic_match_architecture_table(): void {
    $modern = Zippio_Form_Appearance_Presets::get_modern();
    $classic = Zippio_Form_Appearance_Presets::get_classic();

    $this->assertSame('4px', $modern['styles']['borderRadius']);
    $this->assertSame('16px', $modern['buttons']['borderRadius']);
    $this->assertSame('32px', $modern['styles']['fieldGap']);
    $this->assertSame('0 8px 24px rgba(0, 0, 0, 0.08)', $modern['styles']['boxShadow']);
    $this->assertSame('none', $modern['buttons']['textTransform']);

    $this->assertSame('4px', $classic['styles']['borderRadius']);
    $this->assertSame('20px', $classic['styles']['fieldGap']);
    $this->assertSame('none', $classic['styles']['boxShadow']);
    $this->assertFalse($classic['styles']['frameBorderTop']);
    $this->assertFalse($classic['styles']['frameBorderRight']);
    $this->assertFalse($classic['styles']['frameBorderBottom']);
    $this->assertFalse($classic['styles']['frameBorderLeft']);
    $this->assertSame('1px', $classic['styles']['frameBorderWidth']);
    $this->assertSame('uppercase', $classic['buttons']['textTransform']);
    $this->assertFalse($classic['fields']['borderTop']);
    $this->assertFalse($classic['fields']['borderRight']);
    $this->assertTrue($classic['fields']['borderBottom']);
    $this->assertFalse($classic['fields']['borderLeft']);
    $this->assertSame('1px', $classic['fields']['borderWidth']);
  }

  public function test_get_preset_settings_includes_theme_and_brand_color(): void {
    $minimal = Zippio_Form_Appearance_Presets::get_preset_settings(Zippio_Form_Appearance::THEME_MINIMAL);
    $modern = Zippio_Form_Appearance_Presets::get_preset_settings(Zippio_Form_Appearance::THEME_MODERN);

    $this->assertSame('minimal', $minimal['theme']);
    $this->assertSame('modern', $modern['theme']);
    $this->assertSame('#000000', $minimal['brandColor']);
    $this->assertSame('left', $minimal['general']['alignment']);
    $this->assertSame('none', $minimal['styles']['boxShadow']);
  }
}