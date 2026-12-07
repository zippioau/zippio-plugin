<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance;

/**
 * APPEAR-004: Form editor Appearance tab PHP shell.
 *
 * @coversNothing
 */
final class FormAppearanceTabPartialTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }
  }

  /**
   * @param array<string, mixed> $appearance_settings
   * @param list<array{color: string, name: string, slug: string}>|null $appearance_theme_palette
   */
  private function render_appearance_tab(
    array $appearance_settings = [],
    ?array $appearance_theme_palette = null,
  ): string {
    if ($appearance_settings === []) {
      $appearance_settings = Zippio_Form_Appearance::get_defaults();
    }

    ob_start();
    include ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-tab.php';

    return (string) ob_get_clean();
  }

  public function test_partial_renders_six_appearance_sub_tabs(): void {
    $html = $this->render_appearance_tab();

    $sub_tabs = [
      'appearance-general',
      'appearance-labels',
      'appearance-inputs',
      'appearance-buttons',
      'appearance-messages',
      'appearance-css',
    ];

    foreach ($sub_tabs as $tab) {
      $this->assertStringContainsString('data-tab="'.$tab.'"', $html);
    }
  }

  public function test_partial_renders_preview_shell_and_hidden_appearance_input(): void {
    $html = $this->render_appearance_tab();

    $this->assertStringContainsString('id="zippio-appearance-panel"', $html);
    $this->assertStringContainsString('id="zippio-appearance-preview"', $html);
    $this->assertStringContainsString('zippio-appearance__preview-root', $html);
    $this->assertStringContainsString('name="appearance"', $html);
    $this->assertStringContainsString('id="zippio-appearance-input"', $html);
  }

  public function test_partial_renders_reset_and_generated_css_without_preset_selector(): void {
    $html = $this->render_appearance_tab();

    $this->assertStringNotContainsString('id="zippio-appearance-preset"', $html);
    $this->assertStringNotContainsString('Theme preset', $html);
    $this->assertStringContainsString('js-appearance-reset', $html);
    $this->assertStringContainsString('js-appearance-generated-css', $html);
    $this->assertStringNotContainsString('id="zippio-appearance-theme-indicator"', $html);
  }

  public function test_partial_renders_styles_label_and_group_aria_label(): void {
    $html = $this->render_appearance_tab();

    $this->assertStringContainsString('id="zippio-appearance-look-label">Styles</span>', $html);
    $this->assertStringContainsString('aria-label="Form styles and brand color"', $html);
    $this->assertStringNotContainsString('Form look and brand color', $html);
    $this->assertStringNotContainsString('data-tab="appearance-styles"', $html);
    $this->assertStringContainsString('data-appearance-field="styles.fontFamily"', $html);
    $this->assertStringContainsString('data-appearance-field="general.alignment"', $html);
  }

  public function test_partial_marks_active_look_choice_with_aria_pressed(): void {
    $settings = Zippio_Form_Appearance::get_defaults();
    $settings['theme'] = Zippio_Form_Appearance::THEME_MODERN;

    $html = $this->render_appearance_tab($settings);

    $this->assertMatchesRegularExpression(
      '/data-appearance-look="modern"[^>]*aria-pressed="true"/',
      $html,
    );
    foreach (['minimal', 'classic', 'custom'] as $look) {
      $this->assertMatchesRegularExpression(
        '/data-appearance-look="'.$look.'"[^>]*aria-pressed="false"/',
        $html,
      );
    }
  }

  public function test_partial_renders_look_choices_and_brand_color_controls(): void {
    $html = $this->render_appearance_tab();

    foreach (['minimal', 'modern', 'classic', 'custom'] as $look) {
      $this->assertStringContainsString('data-appearance-look="'.$look.'"', $html);
    }

    $this->assertStringContainsString('js-appearance-brand-picker', $html);
    $this->assertStringContainsString('js-appearance-brand-hex', $html);
    $this->assertSame(8, substr_count($html, 'js-appearance-brand-swatch'));

    foreach (\Zippio_Form_Appearance_Brand::brand_swatches() as $swatch) {
      $this->assertStringContainsString('data-brand-hex="'.$swatch.'"', $html);
    }
  }

  public function test_partial_shows_palette_empty_state_when_theme_palette_is_empty(): void {
    $html = $this->render_appearance_tab([], []);

    $this->assertStringContainsString('zippio-appearance__palette-empty', $html);
    $this->assertStringContainsString(
      'This theme has no color palette. The current color is unchanged.',
      $html,
    );
    $this->assertStringNotContainsString('js-appearance-palette-chip', $html);
  }

  public function test_partial_renders_palette_chips_for_theme_colors(): void {
    $html = $this->render_appearance_tab([], [
      ['color' => '#12355B', 'name' => 'Navy', 'slug' => 'navy'],
      ['color' => '#E07A2F', 'name' => 'Orange', 'slug' => 'orange'],
    ]);

    $this->assertSame(2, substr_count($html, 'js-appearance-palette-chip'));
    $this->assertStringContainsString('data-brand-hex="#12355B"', $html);
    $this->assertStringContainsString('Match my website', $html);
  }

  public function test_swatch_with_matching_brand_color_is_pressed(): void {
    $settings = Zippio_Form_Appearance::get_defaults();
    $settings['brandColor'] = '#E07A2F';

    $html = $this->render_appearance_tab($settings);

    $this->assertMatchesRegularExpression(
      '/data-brand-hex="#E07A2F"[^>]*aria-pressed="true"/',
      $html,
    );
  }

  public function test_partial_renders_calendar_controls_on_inputs_tab(): void {
    $html = $this->render_appearance_tab();

    $this->assertStringContainsString('>Calendar</h4>', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.backgroundColor"', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.selectedDayBackground"', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.selectedDayColor"', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.todayBackground"', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.todayColor"', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.dayHoverBackground"', $html);
    $this->assertStringContainsString('data-appearance-field="calendar.dayHoverColor"', $html);
  }

  public function test_partial_serializes_appearance_settings_into_hidden_input(): void {
    $settings = Zippio_Form_Appearance::get_defaults();
    $settings['theme'] = Zippio_Form_Appearance::THEME_MINIMAL;
    $settings['general']['maxWidth'] = '640px';

    $html = $this->render_appearance_tab($settings);

    $this->assertStringContainsString('id="zippio-appearance-input"', $html);
    $this->assertStringContainsString('640px', $html);
  }

  public function test_form_editor_places_appearance_tab_after_servicem8(): void {
    $source = (string) file_get_contents(dirname(__DIR__).'/admin/form-editor.php');

    $servicem8_include = strpos($source, "include ZIPPIO_PLUGIN_DIR.'admin/partials/form-editor/tab-servicem8.php'");
    $appearance_include = strpos($source, "include ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-tab.php'");

    $this->assertNotFalse($servicem8_include);
    $this->assertNotFalse($appearance_include);
    $this->assertLessThan($appearance_include, $servicem8_include);
    $this->assertStringContainsString(
      "include ZIPPIO_PLUGIN_DIR.'admin/partials/appearance-tab.php'",
      $source
    );
  }
}
