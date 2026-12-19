<?php

declare(strict_types=1);

namespace Zippio\Tests;

use RuntimeException;

/**
 * Admin page access gating for fresh install vs post-deactivation (LIC-004).
 *
 * @covers \Zippio_Admin_Access
 */
final class AdminAccessGatingTest extends TestCase {
  /** @var list<string> */
  private const GATED_SETTINGS_OPTIONS = [
    'zippio_email_settings',
    'zippio_servicem8_settings',
    'zippio_places_settings',
    'zippio_google_recaptcha_settings',
  ];

  protected function setUp(): void {
    parent::setUp();

    require_once dirname(__DIR__).'/includes/class-admin-access.php';

    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    $GLOBALS['zippio_test_current_user_can'] = true;
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    unset($GLOBALS['zippio_test_current_user_can']);
    parent::tearDown();
  }

  private function configure_fresh_install(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);
  }

  private function configure_post_deactivation_state(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    $this->configure_fresh_install();
  }

  public function test_fresh_install_blocks_core_admin_access_for_forms_and_settings(): void {
    $this->configure_fresh_install();

    $this->assertTrue(\Zippio_Admin_Access::requires_activation_gate());
    $this->assertFalse(\Zippio_Admin_Access::can_access_core_admin());
    $this->assertTrue(\Zippio_Admin_Access::is_settings_license_only());
    $this->assertTrue(\Zippio_Admin_Access::can_access_settings_tab('license'));
    $this->assertFalse(\Zippio_Admin_Access::can_access_settings_tab('email'));
    $this->assertFalse(\Zippio_Admin_Access::can_access_settings_tab('servicem8'));
  }

  public function test_fresh_install_enforce_page_access_redirects_away_from_forms(): void {
    $this->configure_fresh_install();

    try {
      \Zippio_Admin_Access::enforce_page_access(require_core_access: true);
      $this->fail('Expected redirect when core admin access is gated.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called in unit test:', $exception->getMessage());
      $this->assertStringContainsString(
        'page='.\Zippio_Admin_Access::PAGE_FORMS,
        $exception->getMessage(),
      );
    }
  }

  public function test_fresh_install_settings_page_allows_license_tab_only(): void {
    $this->configure_fresh_install();

    try {
      \Zippio_Admin_Access::enforce_page_access(require_core_access: false);
    } catch (RuntimeException $exception) {
      $this->fail('License-only settings page must not redirect: '.$exception->getMessage());
    }

    $this->assertTrue(\Zippio_Admin_Access::can_access_settings_tab('license'));
    $this->assertFalse(\Zippio_Admin_Access::can_access_settings_tab('form-settings'));
  }

  public function test_post_deactivation_allows_core_admin_access_for_forms_and_settings(): void {
    $this->configure_post_deactivation_state();

    $this->assertFalse(\Zippio_Admin_Access::requires_activation_gate());
    $this->assertTrue(\Zippio_Admin_Access::can_access_core_admin());
    $this->assertFalse(\Zippio_Admin_Access::is_settings_license_only());
    $this->assertTrue(\Zippio_Admin_Access::can_access_settings_tab('email'));
    $this->assertTrue(\Zippio_Admin_Access::can_access_settings_tab('servicem8'));
  }

  public function test_post_deactivation_enforce_page_access_does_not_redirect(): void {
    $this->configure_post_deactivation_state();

    try {
      \Zippio_Admin_Access::enforce_page_access(require_core_access: true);
      \Zippio_Admin_Access::enforce_page_access(require_core_access: false);
    } catch (RuntimeException $exception) {
      $this->fail('Post-deactivation admin pages must remain accessible: '.$exception->getMessage());
    }

    $this->assertFalse(\Zippio_Admin_Access::requires_activation_gate());
    $this->assertTrue(\Zippio_Admin_Access::can_access_core_admin());
  }

  public function test_fresh_install_blocks_gated_settings_saves(): void {
    $this->configure_fresh_install();
    \Zippio_Admin_Access::register_settings_save_guards();

    foreach (self::GATED_SETTINGS_OPTIONS as $option_name) {
      $this->assertArrayHasKey(
        'pre_update_option_'.$option_name,
        $GLOBALS['zippio_test_filters'] ?? [],
        'Expected save guard for '.$option_name,
      );
    }

    $old_value = ['to' => 'old@example.com'];
    $new_value = ['to' => 'new@example.com'];

    $result = apply_filters(
      'pre_update_option_zippio_email_settings',
      $new_value,
      $old_value,
      'zippio_email_settings',
    );

    $this->assertSame($old_value, $result);
  }

  public function test_post_deactivation_allows_gated_settings_saves(): void {
    $this->configure_post_deactivation_state();
    \Zippio_Admin_Access::register_settings_save_guards();

    foreach (self::GATED_SETTINGS_OPTIONS as $option_name) {
      $this->assertArrayNotHasKey(
        'pre_update_option_'.$option_name,
        $GLOBALS['zippio_test_filters'] ?? [],
        'Save guard must not be registered for '.$option_name,
      );
    }

    $old_value = ['to' => 'old@example.com'];
    $new_value = ['to' => 'new@example.com'];

    $result = apply_filters(
      'pre_update_option_zippio_email_settings',
      $new_value,
      $old_value,
      'zippio_email_settings',
    );

    $this->assertSame($new_value, $result);
  }

  public function test_enforce_page_access_rejects_users_without_manage_options(): void {
    $GLOBALS['zippio_test_current_user_can'] = false;
    $this->configure_post_deactivation_state();

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    \Zippio_Admin_Access::enforce_page_access(require_core_access: true);
  }

  public function test_get_activation_redirect_url_points_to_forms_on_fresh_install(): void {
    $this->configure_fresh_install();

    $url = \Zippio_Admin_Access::get_activation_redirect_url();

    $this->assertStringContainsString('page='.\Zippio_Admin_Access::PAGE_FORMS, $url);
    $this->assertStringNotContainsString(\Zippio_Admin_Access::PAGE_SETTINGS, $url);
  }

  public function test_maybe_redirect_for_activation_allows_setup_wizard_page(): void {
    $this->configure_fresh_install();
    $this->assertTrue(\Zippio_Admin_Access::requires_activation_gate());

    $_GET['page'] = \Zippio_Admin_Access::PAGE_SETUP_WIZARD;

    try {
      \Zippio_Admin_Access::maybe_redirect_for_activation();
    } catch (RuntimeException $exception) {
      $this->fail('Setup wizard page must not trigger activation redirect: '.$exception->getMessage());
    }

    $_GET['page'] = \Zippio_Admin_Access::PAGE_EDIT_FORM;

    try {
      \Zippio_Admin_Access::maybe_redirect_for_activation();
      $this->fail('Expected redirect when activation gate is active.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called in unit test:', $exception->getMessage());
      $this->assertStringContainsString(
        'page='.\Zippio_Admin_Access::PAGE_FORMS,
        $exception->getMessage(),
      );
    }

    unset($_GET['page']);
  }
}
