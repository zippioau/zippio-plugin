<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \zippio_admin_settings_has_errors
 */
final class AdminSettingsNoticesTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_settings_errors();
  }

  protected function tearDown(): void {
    zippio_test_reset_settings_errors();
    parent::tearDown();
  }

  public function test_admin_settings_has_errors_false_when_empty(): void {
    $this->assertFalse(zippio_admin_settings_has_errors());
  }

  public function test_admin_settings_has_errors_true_after_add_settings_error(): void {
    add_settings_error('zippio_email_settings', 'code', 'Invalid', 'error');
    $this->assertTrue(zippio_admin_settings_has_errors());
  }

  public function test_admin_settings_has_errors_ignores_success_type_by_default(): void {
    add_settings_error('zippio_email_settings', 'code', 'OK', 'updated');
    $this->assertFalse(zippio_admin_settings_has_errors());
  }

  public function test_settings_page_renders_settings_errors_helper(): void {
    $source = (string) file_get_contents(dirname(__DIR__).'/includes/class-admin-menu.php');
    $this->assertStringContainsString('zippio_render_admin_settings_api_notices', $source);
    $this->assertStringNotContainsString('Settings saved!</p></div>', $source);
  }

  public function test_setup_wizard_renders_settings_errors(): void {
    $notices = (string) file_get_contents(dirname(__DIR__).'/admin/partials/setup-wizard/step-notices.php');
    $wizard = (string) file_get_contents(dirname(__DIR__).'/includes/class-setup-wizard.php');
    $this->assertStringContainsString('settings_errors(', $notices);
    $this->assertStringContainsString('zippio_admin_settings_has_errors', $wizard);
  }
}