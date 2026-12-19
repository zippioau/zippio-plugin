<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Appearance;
use Zippio_Form_Service;
use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;

/**
 * @covers \Zippio_Form_Service::prepare_form_record_from_post
 * @covers ::zippio_parse_form_appearance_from_post
 */
final class FormServiceAppearanceTest extends TestCase {
  private \Zippio_Form_Service $form_service;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-form-service.php';

    zippio_test_reset_transients();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    $GLOBALS['zippio_test_current_user_id'] = 1;
    $_POST = [];

    $this->form_service = new \Zippio_Form_Service();
  }

  protected function tearDown(): void {
    zippio_test_reset_transients();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    unset($GLOBALS['zippio_test_current_user_id'], $_POST);

    parent::tearDown();
  }

  private function seed_valid_form_post(): void {
    $_POST['name'] = 'Contact Form';
    $_POST['fields'] = wp_json_encode([
      [
        'type' => 'text',
        'label' => 'Name',
        'variable' => 'name',
      ],
    ]) ?? '[]';
    $_POST['email'] = ['enabled' => '0'];
    $_POST['customer_email'] = ['enabled' => '0'];
    $_POST['servicem8'] = ['enabled' => '0'];
  }

  /**
   * @return array{name: string, fields: string, email: string, customer_email: string, servicem8: string, appearance: string}
   */
  private function invoke_prepare_form_record(string $error_page = 'zippio-new', int $form_id = 0): array {
    return $this->form_service->prepare_form_record_from_post($error_page, $form_id);
  }

  public function test_create_snapshots_global_defaults_when_appearance_missing_from_post(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
      'general' => [
        'maxWidth' => '720px',
        'padding' => '2rem',
        'alignment' => 'center',
      ],
    ]);

    $this->seed_valid_form_post();

    $record = $this->invoke_prepare_form_record();

    $appearance = json_decode($record['appearance'], true);
    $this->assertIsArray($appearance);
    $this->assertSame('minimal', $appearance['theme']);
    $this->assertSame('720px', $appearance['general']['maxWidth']);
    $this->assertSame('center', $appearance['general']['alignment']);
  }

  public function test_create_uses_sanitized_post_appearance_when_provided(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
    ]);

    $this->seed_valid_form_post();
    $_POST['appearance'] = wp_json_encode([
      'theme' => 'custom',
      'general' => [
        'maxWidth' => '640px',
        'padding' => '1.5rem',
        'alignment' => 'left',
      ],
      'buttons' => [
        'textTransform' => 'uppercase',
      ],
    ]);

    $record = $this->invoke_prepare_form_record();

    $appearance = json_decode($record['appearance'], true);
    $this->assertIsArray($appearance);
    $this->assertSame('custom', $appearance['theme']);
    $this->assertSame('640px', $appearance['general']['maxWidth']);
    $this->assertSame('uppercase', $appearance['buttons']['textTransform']);
  }

  public function test_update_persists_sanitized_post_appearance(): void {
    zippio_test_seed_form(1, [
      'name' => 'Existing Form',
      'appearance' => wp_json_encode([
        'theme' => 'custom',
        'general' => [
          'maxWidth' => '600px',
          'padding' => '1rem',
          'alignment' => 'left',
        ],
      ]),
    ]);

    $this->seed_valid_form_post();
    $_POST['appearance'] = wp_json_encode([
      'theme' => 'minimal',
      'general' => [
        'maxWidth' => '800px',
        'padding' => '2rem',
        'alignment' => 'right',
      ],
    ]);

    $record = $this->invoke_prepare_form_record('zippio-edit', 1);

    $appearance = json_decode($record['appearance'], true);
    $this->assertIsArray($appearance);
    $this->assertSame('minimal', $appearance['theme']);
    $this->assertSame('800px', $appearance['general']['maxWidth']);
    $this->assertSame('right', $appearance['general']['alignment']);
  }

  public function test_existing_form_appearance_unaffected_when_global_defaults_change(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
      'general' => [
        'maxWidth' => '720px',
        'padding' => '2rem',
        'alignment' => 'center',
      ],
    ]);

    $this->seed_valid_form_post();
    $create_record = $this->invoke_prepare_form_record();
    $form_id = zippio_form_repository()->insert($create_record);
    $this->assertIsInt($form_id);

    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'custom',
      'general' => [
        'maxWidth' => '900px',
        'padding' => '3rem',
        'alignment' => 'right',
      ],
    ]);

    $form = zippio_form_repository()->find_by_id($form_id);
    $this->assertNotNull($form);

    $stored = json_decode((string) $form['appearance'], true);
    $this->assertIsArray($stored);
    $this->assertSame('minimal', $stored['theme']);
    $this->assertSame('720px', $stored['general']['maxWidth']);

    $new_form_record = $this->invoke_prepare_form_record();
    $new_appearance = json_decode($new_form_record['appearance'], true);
    $this->assertIsArray($new_appearance);
    $this->assertSame('custom', $new_appearance['theme']);
    $this->assertSame('900px', $new_appearance['general']['maxWidth']);
  }

  public function test_parse_form_appearance_from_post_rejects_invalid_json(): void {
    $_POST['appearance'] = '{not-json';

    $this->assertNull(zippio_parse_form_appearance_from_post());
  }

  public function test_parse_form_appearance_from_post_returns_null_when_absent(): void {
    unset($_POST['appearance']);

    $this->assertNull(zippio_parse_form_appearance_from_post());
  }

  public function test_parse_form_appearance_from_post_rejects_empty_string(): void {
    $_POST['appearance'] = '';

    $this->assertNull(zippio_parse_form_appearance_from_post());
  }

  public function test_update_keeps_stored_brand_color_when_post_submits_invalid_brand(): void {
    zippio_test_seed_form(1, [
      'name' => 'Existing Form',
      'appearance' => wp_json_encode([
        'theme' => 'minimal',
        'brandColor' => '#E07A2F',
      ]),
    ]);

    $this->seed_valid_form_post();
    $_POST['appearance'] = wp_json_encode([
      'theme' => 'minimal',
      'brandColor' => 'not-a-color',
    ]);

    $record = $this->invoke_prepare_form_record('zippio-edit', 1);

    $appearance = json_decode($record['appearance'], true);
    $this->assertIsArray($appearance);
    $this->assertSame('#E07A2F', $appearance['brandColor']);
  }

  public function test_parse_form_appearance_from_post_keeps_stored_brand_on_form_update(): void {
    zippio_test_seed_form(3, [
      'name' => 'Branded Form',
      'appearance' => wp_json_encode([
        'theme' => 'modern',
        'brandColor' => '#12355B',
      ]),
    ]);

    $_POST['appearance'] = wp_json_encode([
      'theme' => 'modern',
      'brandColor' => 'bad',
    ]);

    $parsed = zippio_parse_form_appearance_from_post(3);

    $this->assertIsArray($parsed);
    $this->assertSame('#12355B', $parsed['brandColor']);
  }

  public function test_parse_form_appearance_from_post_sanitizes_valid_json(): void {
    $_POST['appearance'] = wp_json_encode([
      'theme' => 'custom',
      'general' => [
        'maxWidth' => '640px',
        'alignment' => 'left',
      ],
      'styles' => [
        'backgroundColor' => 'not-a-color',
      ],
    ]);

    $parsed = zippio_parse_form_appearance_from_post();

    $this->assertIsArray($parsed);
    $this->assertSame('custom', $parsed['theme']);
    $this->assertSame('640px', $parsed['general']['maxWidth']);
    $this->assertSame('left', $parsed['general']['alignment']);
    $this->assertSame('#FFFFFF', $parsed['styles']['backgroundColor']);
  }

  public function test_backslashes_in_custom_css_survive_post_save_and_reload(): void {
    $css = '.zippio-field__label::after { content: "\\2022"; }';
    $_POST['appearance'] = addslashes((string) wp_json_encode(['customCss' => $css]));

    $parsed = zippio_parse_form_appearance_from_post();
    $this->assertIsArray($parsed);
    $this->assertSame($css, $parsed['customCss']);

    $reloaded = zippio_get_form_appearance_settings((object) ['appearance' => wp_json_encode($parsed)]);
    $this->assertSame($css, $reloaded['customCss']);
  }

  public function test_update_preserves_existing_appearance_when_missing_from_post(): void {
    zippio_test_seed_form(1, [
      'name' => 'Existing Form',
      'appearance' => wp_json_encode([
        'theme' => 'custom',
        'general' => [
          'maxWidth' => '600px',
          'padding' => '1rem',
          'alignment' => 'left',
        ],
      ]),
    ]);

    $this->seed_valid_form_post();

    $record = $this->invoke_prepare_form_record('zippio-edit', 1);

    $appearance = json_decode($record['appearance'], true);
    $this->assertIsArray($appearance);
    $this->assertSame('custom', $appearance['theme']);
    $this->assertSame('600px', $appearance['general']['maxWidth']);
    $this->assertSame('left', $appearance['general']['alignment']);
  }

  public function test_wizard_form_appearance_save_copies_sanitized_defaults_on_step_10(): void {
    require_once dirname(__DIR__).'/includes/class-setup-wizard-constants.php';
    require_once dirname(__DIR__).'/includes/class-setup-wizard.php';

    Zippio_Setup_Wizard::set_current_step(10);
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD] = Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;

    zippio_maybe_sync_wizard_form_appearance_defaults((string) wp_json_encode([
      'theme' => 'modern',
      'brandColor' => '#E07A2F',
      'general' => [
        'maxWidth' => '700px',
        'alignment' => 'left',
      ],
    ]));

    $defaults = zippio_get_global_form_appearance_defaults();
    $this->assertSame('modern', $defaults['theme']);
    $this->assertSame('#E07A2F', $defaults['brandColor']);
    $this->assertSame('700px', $defaults['general']['maxWidth']);
  }

  public function test_wizard_form_appearance_save_ignores_other_steps(): void {
    require_once dirname(__DIR__).'/includes/class-setup-wizard-constants.php';
    require_once dirname(__DIR__).'/includes/class-setup-wizard.php';

    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, Zippio_Form_Appearance::get_defaults());
    Zippio_Setup_Wizard::set_current_step(9);
    $_POST[Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_FIELD] = Zippio_Setup_Wizard_Constants::WIZARD_CONTEXT_VALUE;

    zippio_maybe_sync_wizard_form_appearance_defaults((string) wp_json_encode([
      'theme' => 'custom',
      'general' => ['maxWidth' => '999px', 'alignment' => 'left'],
    ]));

    $defaults = zippio_get_global_form_appearance_defaults();
    $this->assertSame('minimal', $defaults['theme']);
    $this->assertNotSame('999px', $defaults['general']['maxWidth']);
  }

  public function test_update_preserves_empty_appearance_when_missing_from_post(): void {
    zippio_test_set_option(Zippio_Form_Appearance::OPTION_DEFAULTS, [
      'theme' => 'minimal',
      'general' => [
        'maxWidth' => '720px',
      ],
    ]);

    zippio_test_seed_form(2, [
      'name' => 'Empty Appearance Form',
      'appearance' => '',
    ]);

    $this->seed_valid_form_post();

    $record = $this->invoke_prepare_form_record('zippio-edit', 2);

    $this->assertSame('', $record['appearance']);
  }
}
