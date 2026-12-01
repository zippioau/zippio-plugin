<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Admin license notice display and page gating (FS-006).
 *
 * @covers \Zippio_Admin_Notices::display_license_notices
 */
final class AdminLicenseNoticeTest extends TestCase {
  private \Zippio_Admin_Notices $notices;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-admin-notices.php';

    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_home_url();
    zippio_test_reset_options();
    $GLOBALS['zippio_test_current_user_can'] = true;
    $_GET = [];

    $this->notices = new \Zippio_Admin_Notices();
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_home_url();
    zippio_test_reset_options();
    unset($GLOBALS['zippio_test_current_user_can'], $_GET);
    parent::tearDown();
  }

  private function configure_unregistered_license(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);
  }

  private function capture_notice_output(): string {
    ob_start();
    $this->notices->display_license_notices();

    return (string) ob_get_clean();
  }

  public function test_display_license_notices_skips_without_manage_options(): void {
    $GLOBALS['zippio_test_current_user_can'] = false;
    $this->configure_unregistered_license();
    $_GET['page'] = 'zippio-settings';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_display_license_notices_skips_on_non_plugin_admin_pages(): void {
    $this->configure_unregistered_license();
    $_GET['page'] = 'posts';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_display_license_notices_skips_when_page_empty(): void {
    $this->configure_unregistered_license();

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_display_license_notices_shows_on_zippio_pages(): void {
    $this->configure_unregistered_license();
    $_GET['page'] = 'zippio-account';

    $output = $this->capture_notice_output();

    $this->assertStringContainsString(
      'Activate your license to enable Zippio integrations.',
      $output,
    );
    $this->assertStringContainsString('notice-error', $output);
    $this->assertStringContainsString('Activate license', $output);
    $this->assertStringNotContainsString('notice-warning', $output);
  }

  public function test_display_license_notices_skips_inline_plugin_pages(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    zippio_test_configure_expired_license();
    $_GET['page'] = 'zippio';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_render_license_notice_outputs_premium_paused_message(): void {
    zippio_test_configure_expired_license();
    $_GET['page'] = 'zippio';

    ob_start();
    zippio_render_license_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString(
      \Zippio_License::get_premium_paused_message(),
      $output,
    );
    $this->assertStringContainsString('notice-warning', $output);
  }

  public function test_display_license_notices_hidden_when_subscription_active(): void {
    zippio_test_configure_active_license();
    $_GET['page'] = 'zippio-forms';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_display_license_notices_shows_warning_after_deactivation(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    $this->configure_unregistered_license();
    $_GET['page'] = 'zippio-account';

    $output = $this->capture_notice_output();

    $this->assertStringContainsString(
      \Zippio_License::get_premium_paused_message(),
      $output,
    );
    $this->assertStringContainsString('notice-warning', $output);
    $this->assertStringNotContainsString('notice-error', $output);
    $this->assertStringContainsString('Reactivate license', $output);
    $this->assertStringNotContainsString('Activate your license to enable Zippio integrations.', $output);
    $this->assertStringContainsString('page=zippio', $output);
  }

  public function test_display_license_notices_shows_expired_warning_for_registered_site(): void {
    zippio_test_configure_expired_license();
    $_GET['page'] = 'zippio-account';

    $output = $this->capture_notice_output();

    $this->assertStringContainsString(
      \Zippio_License::get_premium_paused_message(),
      $output,
    );
    $this->assertStringContainsString('notice-warning', $output);
    $this->assertStringNotContainsString('notice-error', $output);
    $this->assertStringContainsString('Renew subscription', $output);
    $this->assertStringNotContainsString('Activate your license to enable Zippio integrations.', $output);
  }

  public function test_integration_status_icon_shows_unavailable_when_premium_gated(): void {
    zippio_test_configure_expired_license();

    ob_start();
    zippio_render_integration_status_icon(
      ['enabled' => true],
      'ServiceM8',
      [],
      true,
    );
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('&#10007;', $output);
    $this->assertStringContainsString('unavailable — active subscription required', $output);
    $this->assertStringNotContainsString('&#10003;', $output);
  }
}
