<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_OAuth_Tokens;

/**
 * @covers \Zippio_ServiceM8_Admin_Notices::display_servicem8_notices
 * @covers ::zippio_render_servicem8_notice
 * @covers ::zippio_servicem8_needs_reconnect_notice
 * @covers ::zippio_servicem8_needs_legacy_api_key_notice
 */
final class ServiceM8AdminNoticesTest extends TestCase {
  private \Zippio_ServiceM8_Admin_Notices $notices;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-servicem8-admin-notices.php';

    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_configure_active_license();
    $GLOBALS['zippio_test_current_user_can'] = true;
    $_GET = [];

    $this->notices = new \Zippio_ServiceM8_Admin_Notices();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    unset($GLOBALS['zippio_test_current_user_can'], $_GET);
    parent::tearDown();
  }

  private function mark_disconnected(): void {
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);
    $tokens->mark_disconnected('refresh_failed');
  }

  private function capture_notice_output(): string {
    ob_start();
    $this->notices->display_servicem8_notices();

    return (string) ob_get_clean();
  }

  public function test_notice_hidden_when_connected(): void {
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);
    $_GET['page'] = 'zippio-forms';

    $this->assertSame('', $this->capture_notice_output());
    $this->assertFalse(zippio_servicem8_needs_reconnect_notice());
  }

  public function test_notice_shows_on_zippio_pages_when_disconnected(): void {
    $this->mark_disconnected();
    $_GET['page'] = 'zippio-forms';

    $output = $this->capture_notice_output();

    $this->assertStringContainsString('ServiceM8 connection lost.', $output);
    $this->assertStringContainsString('notice-warning', $output);
    $this->assertStringContainsString('is-dismissible', $output);
    $this->assertStringContainsString('Reconnect', $output);
    $this->assertStringContainsString('page=zippio-settings', $output);
  }

  public function test_notice_skips_without_manage_options(): void {
    $this->mark_disconnected();
    $GLOBALS['zippio_test_current_user_can'] = false;
    $_GET['page'] = 'zippio-forms';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_notice_skips_on_inline_plugin_pages(): void {
    $this->mark_disconnected();
    $_GET['page'] = 'zippio-settings';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_render_servicem8_notice_outputs_reconnect_link(): void {
    $this->mark_disconnected();

    ob_start();
    zippio_render_servicem8_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('ServiceM8 connection lost.', $output);
    $this->assertStringContainsString('to resume CRM sync.', $output);
    $this->assertStringContainsString('page=zippio-settings', $output);
  }

  public function test_notice_shows_legacy_api_key_migration_on_zippio_pages(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-sm8-key'),
    ]);
    $_GET['page'] = 'zippio-forms';

    $output = $this->capture_notice_output();

    $this->assertStringContainsString('ServiceM8 now uses OAuth.', $output);
    $this->assertStringContainsString('Connect to ServiceM8', $output);
    $this->assertStringContainsString('tab=crm', $output);
    $this->assertTrue(zippio_servicem8_needs_legacy_api_key_notice());
  }

  public function test_legacy_migration_notice_hidden_after_oauth_connect(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-sm8-key'),
    ]);
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);
    $_GET['page'] = 'zippio-forms';

    $this->assertFalse(zippio_servicem8_needs_legacy_api_key_notice());
    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_reconnect_notice_takes_priority_over_legacy_migration_notice(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-sm8-key'),
    ]);
    $this->mark_disconnected();
    $_GET['page'] = 'zippio-forms';

    $output = $this->capture_notice_output();

    $this->assertStringContainsString('ServiceM8 connection lost.', $output);
    $this->assertStringNotContainsString('ServiceM8 now uses OAuth.', $output);
  }
}
