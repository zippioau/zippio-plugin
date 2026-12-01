<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Admin_Settings;
use Zippio_Form_Appearance;

/**
 * @covers \Zippio_Admin_Settings
 */
final class AdminSettingsTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_registered_settings();
    zippio_test_reset_actions();
  }

  public function test_register_settings_registers_form_appearance_defaults(): void {
    $settings = new Zippio_Admin_Settings();
    $settings->register_settings();

    $appearance = $this->find_registered_setting(Zippio_Form_Appearance::OPTION_DEFAULTS);

    $this->assertNotNull($appearance);
    $this->assertSame(Zippio_Admin_Settings::SETTINGS_GROUP, $appearance['option_group']);
    $this->assertSame('array', $appearance['args']['type']);
    $this->assertSame(Zippio_Form_Appearance::get_defaults(), $appearance['args']['default']);
    $this->assertSame(
      [Zippio_Form_Appearance::class, 'sanitize_global_defaults'],
      $appearance['args']['sanitize_callback'],
    );
  }

  public function test_constructor_registers_appearance_defaults_on_admin_init(): void {
    new Zippio_Admin_Settings();

    do_action('admin_init');

    $option_names = array_column(zippio_test_get_registered_settings(), 'option_name');

    $this->assertContains(Zippio_Form_Appearance::OPTION_DEFAULTS, $option_names);
  }

  public function test_preserve_settings_option_when_not_posted_keeps_other_options_on_partial_save(): void {
    zippio_test_set_is_admin(true);
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'NZ',
    ]);
    zippio_test_set_option('zippio_google_recaptcha_settings', [
      'enabled' => true,
      'public_key' => 'site-key',
      'secret_key' => 'v2:stored',
    ]);

    $_POST = [
      'action' => 'update',
      'option_page' => Zippio_Admin_Settings::SETTINGS_GROUP,
      'zippio_places_settings' => [
        'enabled' => '1',
        'country' => 'AU',
      ],
    ];

    $recaptcha_preserved = Zippio_Admin_Settings::preserve_settings_option_when_not_posted(
      'zippio_google_recaptcha_settings',
      null,
      get_option('zippio_google_recaptcha_settings'),
    );

    $this->assertSame(
      [
        'enabled' => true,
        'public_key' => 'site-key',
        'secret_key' => 'v2:stored',
      ],
      $recaptcha_preserved,
    );

    unset($_POST);
  }

  public function test_registered_appearance_defaults_sanitize_callback_sanitizes_input(): void {
    $settings = new Zippio_Admin_Settings();
    $settings->register_settings();

    $appearance = $this->find_registered_setting(Zippio_Form_Appearance::OPTION_DEFAULTS);
    $this->assertNotNull($appearance);

    $callback = $appearance['args']['sanitize_callback'];
    $this->assertIsCallable($callback);

    $result = $callback([
      'theme' => 'minimal',
      'general' => [
        'alignment' => 'left',
      ],
    ]);

    $this->assertSame('minimal', $result['theme']);
    $this->assertSame('left', $result['general']['alignment']);
  }

  /**
   * @return array{option_group: string, option_name: string, args: array<string, mixed>}|null
   */
  private function find_registered_setting(string $option_name): ?array {
    foreach (zippio_test_get_registered_settings() as $entry) {
      if ($entry['option_name'] === $option_name) {
        return $entry;
      }
    }

    return null;
  }
}
