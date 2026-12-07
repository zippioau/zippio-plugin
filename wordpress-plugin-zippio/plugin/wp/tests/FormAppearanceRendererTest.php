<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance;
use Zippio_Form_Appearance_Renderer;
use Zippio_Shortcode;

/**
 * @covers \Zippio_Form_Appearance_Renderer
 */
final class FormAppearanceRendererTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    if (!defined('ZIPPIO_PLUGIN_URL')) {
      define('ZIPPIO_PLUGIN_URL', 'https://example.com/wp-content/plugins/zippio/');
    }

    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.0');
    }

    require_once dirname(__DIR__).'/includes/class-form-appearance-renderer.php';
    require_once dirname(__DIR__).'/includes/class-shortcode.php';

    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    Zippio_Form_Appearance_Renderer::reset_enqueue_state();
    \Zippio_Asset_Loader::reset_enqueue_state();
  }

  protected function tearDown(): void {
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    Zippio_Form_Appearance_Renderer::reset_enqueue_state();
    \Zippio_Asset_Loader::reset_enqueue_state();

    parent::tearDown();
  }

  public function test_get_form_appearance_decodes_stored_form_settings(): void {
    zippio_test_seed_form(7, [
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'general' => [
          'maxWidth' => '640px',
        ],
      ]),
    ]);

    $appearance = Zippio_Form_Appearance_Renderer::get_form_appearance(7);

    $this->assertSame('minimal', $appearance['theme']);
    $this->assertSame('640px', $appearance['general']['maxWidth']);
  }

  public function test_get_form_appearance_falls_back_to_minimal_defaults_when_missing(): void {
    zippio_test_seed_form(8, [
      'appearance' => null,
    ]);

    $appearance = Zippio_Form_Appearance_Renderer::get_form_appearance(8);

    $this->assertSame(Zippio_Form_Appearance::get_defaults(), $appearance);
  }

  public function test_get_form_appearance_ignores_global_defaults(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'custom',
      'general' => [
        'maxWidth' => '900px',
      ],
    ]);

    zippio_test_seed_form(9, [
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'general' => [
          'maxWidth' => '700px',
        ],
      ]),
    ]);

    $appearance = Zippio_Form_Appearance_Renderer::get_form_appearance(9);

    $this->assertSame('minimal', $appearance['theme']);
    $this->assertSame('700px', $appearance['general']['maxWidth']);
    $this->assertNotSame('900px', $appearance['general']['maxWidth']);
  }

  public function test_render_container_attributes_includes_theme_class_and_css_vars(): void {
    $settings = Zippio_Form_Appearance::get_defaults();
    $attributes = Zippio_Form_Appearance_Renderer::render_container_attributes($settings, 42);

    $this->assertStringContainsString('class="zippio-container zippio-theme-custom"', $attributes);
    $this->assertStringContainsString('data-form-id="42"', $attributes);
    $this->assertStringNotContainsString('style=', $attributes);
    $this->assertStringNotContainsString('--zippio-container-max-width', $attributes);
    $this->assertStringNotContainsString('--zippio-button-hover-bg', $attributes);
  }

  public function test_render_container_attributes_applies_optional_extra_style(): void {
    $settings = Zippio_Form_Appearance::get_defaults();
    $attributes = Zippio_Form_Appearance_Renderer::render_container_attributes($settings, 42, 'display:none;');

    $this->assertStringContainsString('style="display:none"', $attributes);
  }

  public function test_generate_css_matches_admin_output_shape(): void {
    $settings = Zippio_Form_Appearance::get_defaults();
    $css = Zippio_Form_Appearance_Renderer::generate_css($settings, 42);

    $this->assertStringContainsString('/* Theme: minimal (zippio-theme-minimal) */', $css);
    $this->assertStringContainsString('.zippio-container[data-form-id="42"] {', $css);
    $this->assertStringContainsString('  --zippio-container-max-width: inherit !important;', $css);
    $this->assertStringContainsString('  --zippio-container-margin: 0 auto 0 auto !important;', $css);
    $this->assertStringContainsString('  --zippio-input-width: 100% !important;', $css);
    $this->assertStringContainsString('  --zippio-input-min-width: auto !important;', $css);
    $this->assertStringContainsString('  --zippio-input-height: auto !important;', $css);
    $this->assertStringContainsString('  --zippio-button-width: 100% !important;', $css);
    $this->assertStringContainsString('  --zippio-button-min-width: auto !important;', $css);
    $this->assertStringContainsString('  --zippio-button-height: auto !important;', $css);
    $this->assertStringContainsString('  --zippio-fields-button-gap: 32px !important;', $css);
    $this->assertStringContainsString('  --zippio-button-message-gap: 32px !important;', $css);
    $this->assertStringContainsString('  --zippio-message-error-border: #F44336 !important;', $css);
  }

  public function test_settings_to_css_vars_uses_general_margin(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'general' => [
        'margin' => [
          'top' => '24px',
          'right' => '32px',
          'bottom' => '24px',
          'left' => '32px',
        ],
        'alignment' => 'left',
      ],
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('24px 32px 24px 32px', $vars['--zippio-container-margin']);
  }

  public function test_settings_to_css_vars_reflects_brand_color_on_preset(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'minimal',
      'brandColor' => '#E07A2F',
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('#E07A2F', $vars['--zippio-button-bg']);
    $this->assertSame('#B86427', $vars['--zippio-button-hover-bg']);
    $this->assertSame('#E2E2E2', $vars['--zippio-fields-border-color']);
    $this->assertSame('#E07A2F', $vars['--zippio-input-active-border-color']);
    $this->assertSame('#E07A2F', $vars['--zippio-input-active-color']);
    $this->assertSame('#E07A2F', $vars['--zippio-calendar-day-selected-background']);
    $this->assertSame('#000000', $vars['--zippio-calendar-day-selected-color']);
  }

  public function test_settings_to_css_vars_uses_brand_for_calendar_selected_day_on_preset(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'minimal',
      'brandColor' => '#E07A2F',
      'calendar' => [
        'selectedDayBackground' => '#123456',
        'selectedDayColor' => '#FFFFFF',
      ],
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('#E07A2F', $vars['--zippio-calendar-day-selected-background']);
    $this->assertSame('#000000', $vars['--zippio-calendar-day-selected-color']);
  }

  public function test_settings_to_css_vars_splits_container_and_input_message_radius(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'modern',
      'brandColor' => '#E07A2F',
      'styles' => [
        'borderRadius' => '4px',
      ],
      'buttons' => [
        'borderRadius' => '16px',
        'normal' => [
          'backgroundColor' => '#E07A2F',
          'textColor' => '#000000',
          'borderColor' => '#E07A2F',
        ],
      ],
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('4px', $vars['--zippio-container-border-radius']);
    $this->assertSame('16px', $vars['--zippio-input-border-radius']);
    $this->assertSame('16px', $vars['--zippio-message-border-radius']);
  }

  public function test_settings_to_css_vars_preserves_legacy_hover_without_brand_color(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'minimal',
      'buttons' => [
        'hover' => [
          'backgroundColor' => '#FFA220',
          'textColor' => '#FFFFFF',
          'borderColor' => '#FFA220',
        ],
        'active' => [
          'backgroundColor' => '#FFA220',
          'textColor' => '#FFFFFF',
          'borderColor' => '#FFA220',
        ],
      ],
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('#FFA220', $vars['--zippio-button-hover-bg']);
    $this->assertSame('inherit', $vars['--zippio-container-font-family']);
  }

  public function test_settings_to_css_vars_uses_inherit_for_preset_themes(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'minimal',
      'styles' => [
        'fontFamily' => '-apple-system,BlinkMacSystemFont,sans-serif',
      ],
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('inherit', $vars['--zippio-container-font-family']);
  }

  public function test_settings_to_css_vars_keeps_custom_theme_font_family(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'theme' => 'custom',
      'styles' => [
        'fontFamily' => 'Comic Sans MS, cursive',
      ],
    ]);

    $vars = Zippio_Form_Appearance_Renderer::settings_to_css_vars($settings);

    $this->assertSame('Comic Sans MS, cursive', $vars['--zippio-container-font-family']);
  }

  public function test_scope_custom_css_prefixes_selectors_with_form_container(): void {
    $scoped = Zippio_Form_Appearance_Renderer::scope_custom_css(
      '.zippio-submit { background-color: #123456; }',
      15
    );

    $this->assertSame(
      '.zippio-container[data-form-id="15"] .zippio-submit { background-color: #123456 !important; }',
      trim($scoped)
    );
  }

  public function test_scope_custom_css_scopes_container_root_without_descendant_combinator(): void {
    $scoped = Zippio_Form_Appearance_Renderer::scope_custom_css(
      '.zippio-container { color: red; }',
      15
    );

    $this->assertSame(
      '.zippio-container[data-form-id="15"] { color: red !important; }',
      trim($scoped)
    );
  }

  public function test_scope_custom_css_scopes_rules_inside_grouping_at_rules(): void {
    $scoped = Zippio_Form_Appearance_Renderer::scope_custom_css(
      "/* mobile */\n@media (max-width: 600px) { .zippio-submit { width: 100%; } }\n.zippio-input { color: red; }",
      15
    );

    $this->assertSame(
      "@media (max-width: 600px) {\n.zippio-container[data-form-id=\"15\"] .zippio-submit { width: 100% !important; }\n}\n"
        .'.zippio-container[data-form-id="15"] .zippio-input { color: red !important; }',
      $scoped
    );
  }

  public function test_scope_custom_css_keeps_non_grouping_at_rules_unscoped(): void {
    $scoped = Zippio_Form_Appearance_Renderer::scope_custom_css(
      '@keyframes pulse { from { opacity: 0; } to { opacity: 1; } } .zippio-submit { animation: pulse 1s; }',
      15
    );

    $this->assertSame(
      "@keyframes pulse { from { opacity: 0; } to { opacity: 1; } }\n"
        .'.zippio-container[data-form-id="15"] .zippio-submit { animation: pulse 1s !important; }',
      $scoped
    );
  }

  public function test_enqueue_form_styles_appends_scoped_custom_css(): void {
    $settings = Zippio_Form_Appearance::sanitize_settings([
      'customCss' => '.zippio-submit { color: red; }',
    ]);

    Zippio_Form_Appearance_Renderer::enqueue_form_styles($settings, 21);

    $inline_styles = zippio_test_get_inline_styles();
    $this->assertArrayHasKey('zippio-form-appearance-21', $inline_styles);
    $this->assertNotEmpty($inline_styles['zippio-form-appearance-21']);

    $css = implode("\n", $inline_styles['zippio-form-appearance-21']);
    $this->assertStringContainsString('.zippio-container[data-form-id="21"] {', $css);
    $this->assertStringContainsString('/* Additional CSS */', $css);
    $this->assertStringContainsString('.zippio-container[data-form-id="21"] .zippio-submit { color: red !important; }', $css);
  }

  public function test_shortcode_output_uses_form_specific_appearance(): void {
    zippio_test_seed_asset_manifest('public', true);
    zippio_test_seed_form(30, [
      'fields' => wp_json_encode([
        [
          'type' => 'text',
          'label' => 'Name',
          'variable' => 'name',
        ],
      ]),
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'general' => [
          'maxWidth' => '620px',
        ],
      ]),
    ]);

    $shortcode = (new \ReflectionClass(Zippio_Shortcode::class))->newInstanceWithoutConstructor();
    $html = $shortcode->render_form(['id' => 30]);

    $this->assertIsString($html);
    $this->assertStringContainsString('class="zippio-container zippio-theme-custom"', $html);
    $this->assertStringContainsString('data-form-id="30"', $html);
    $this->assertStringNotContainsString('--zippio-container-max-width', $html);

    $inline_styles = zippio_test_get_inline_styles();
    $this->assertArrayHasKey('zippio-form-appearance-30', $inline_styles);
    $enqueued_css = implode("\n", $inline_styles['zippio-form-appearance-30']);
    $this->assertStringContainsString('.zippio-container[data-form-id="30"]', $enqueued_css);
    $this->assertStringContainsString('--zippio-container-max-width: 620px !important;', $enqueued_css);
  }
}
