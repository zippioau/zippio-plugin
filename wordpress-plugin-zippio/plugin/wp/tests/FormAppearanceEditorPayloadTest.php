<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance;
use Zippio_Form_Appearance_Presets;

/**
 * @covers ::zippio_get_global_form_appearance_defaults
 * @covers ::zippio_get_form_appearance_settings
 * @covers ::zippio_get_form_appearance_editor_payload
 * @covers ::zippio_get_form_editor_data
 */
final class FormAppearanceEditorPayloadTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
  }

  public function test_get_global_form_appearance_defaults_returns_sanitized_option(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
      'general' => [
        'alignment' => 'left',
      ],
    ]);

    $defaults = zippio_get_global_form_appearance_defaults();

    $this->assertSame('minimal', $defaults['theme']);
    $this->assertSame('left', $defaults['general']['alignment']);
    $this->assertSame('inherit', $defaults['general']['maxWidth']);
  }

  public function test_get_global_form_appearance_defaults_falls_back_when_option_is_invalid(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, 'invalid');

    $defaults = zippio_get_global_form_appearance_defaults();

    $this->assertSame(Zippio_Form_Appearance::get_defaults(), $defaults);
  }

  public function test_get_form_appearance_settings_returns_global_defaults_without_form(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'custom',
      'general' => [
        'alignment' => 'left',
      ],
    ]);

    $settings = zippio_get_form_appearance_settings(null);

    $this->assertSame('custom', $settings['theme']);
    $this->assertSame('left', $settings['general']['alignment']);
  }

  public function test_get_form_appearance_settings_decodes_and_sanitizes_form_appearance(): void {
    $form = (object) [
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'general' => [
          'maxWidth' => '600px',
          'alignment' => 'left',
        ],
        'styles' => [
          'textColor' => '#111111',
          'backgroundColor' => 'not-a-color',
        ],
      ]),
    ];

    $settings = zippio_get_form_appearance_settings($form);

    $this->assertSame('minimal', $settings['theme']);
    $this->assertSame('600px', $settings['general']['maxWidth']);
    $this->assertSame('left', $settings['general']['alignment']);
    $this->assertSame('#111111', $settings['styles']['textColor']);
    $this->assertSame('#FFFFFF', $settings['styles']['backgroundColor']);
  }

  public function test_get_form_appearance_settings_falls_back_when_form_appearance_is_invalid_json(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'custom',
    ]);

    $form = (object) [
      'appearance' => '{invalid-json',
    ];

    $settings = zippio_get_form_appearance_settings($form);

    $this->assertSame('minimal', $settings['theme']);
  }

  public function test_get_form_appearance_settings_falls_back_when_form_appearance_is_empty(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
      'general' => [
        'maxWidth' => '999px',
      ],
    ]);

    $form = (object) [
      'appearance' => '',
    ];

    $settings = zippio_get_form_appearance_settings($form);

    $this->assertSame('minimal', $settings['theme']);
    $this->assertNotSame('999px', $settings['general']['maxWidth']);
  }

  public function test_get_form_appearance_editor_payload_includes_defaults_and_appearance(): void {
    $form = (object) [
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
          'maxWidth' => '640px',
        ],
      ]),
    ];

    $payload = zippio_get_form_appearance_editor_payload($form);

    $this->assertSame(Zippio_Form_Appearance::get_defaults(), $payload['defaults']);
    $this->assertSame(zippio_get_global_form_appearance_defaults(), $payload['globalDefaults']);
    $this->assertSame('minimal', $payload['appearance']['theme']);
    $this->assertSame('640px', $payload['appearance']['general']['maxWidth']);

    $this->assertArrayNotHasKey('presets', $payload);
    $this->assertArrayHasKey('themePalette', $payload);
    $this->assertIsArray($payload['themePalette']);
    $this->assertArrayHasKey('themeFontFamily', $payload);
    $this->assertIsString($payload['themeFontFamily']);
    $this->assertArrayHasKey('formFields', $payload);
    $this->assertSame('Name', $payload['formFields'][0]['label']);
  }

  public function test_zippio_get_theme_color_palette_reads_fixture_and_omits_default_origin(): void {
    $fixture = [
      'theme' => [
        ['color' => '#12355B', 'name' => 'Navy', 'slug' => 'navy'],
      ],
      'default' => [
        ['color' => '#FFFFFF', 'name' => 'White', 'slug' => 'white'],
      ],
    ];

    $this->assertSame(
      [['color' => '#12355B', 'name' => 'Navy', 'slug' => 'navy']],
      zippio_get_theme_color_palette($fixture),
    );
  }

  public function test_get_form_editor_data_includes_appearance_for_new_form(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
    ]);

    $data = zippio_get_form_editor_data(null);

    $this->assertArrayHasKey('appearance', $data);
    $this->assertSame('minimal', $data['appearance']['theme']);
    $this->assertSame('', $data['name']);
    $this->assertSame([], $data['fields']);
  }

  public function test_get_form_editor_data_includes_form_specific_appearance(): void {
    $form = (object) [
      'name' => 'Styled Form',
      'fields' => '[]',
      'email' => '{}',
      'customer_email' => '{}',
      'servicem8' => '{}',
      'appearance' => wp_json_encode([
        'theme' => 'custom',
        'buttons' => [
          'textTransform' => 'uppercase',
        ],
      ]),
    ];

    $data = zippio_get_form_editor_data($form);

    $this->assertSame('Styled Form', $data['name']);
    $this->assertSame('custom', $data['appearance']['theme']);
    $this->assertSame('uppercase', $data['appearance']['buttons']['textTransform']);
  }
}
