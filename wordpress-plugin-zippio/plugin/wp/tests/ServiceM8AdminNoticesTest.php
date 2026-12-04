<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_OAuth;
use Zippio_ServiceM8_OAuth_Tokens;

/**
 * @covers \Zippio_ServiceM8_Admin_Notices::display_servicem8_notices
 * @covers ::zippio_render_servicem8_notice
 * @covers ::zippio_servicem8_needs_reconnect_notice
 * @covers ::zippio_render_servicem8_oauth_notice
 */
final class ServiceM8AdminNoticesTest extends TestCase {
  private \Zippio_ServiceM8_Admin_Notices $notices;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-servicem8-admin-notices.php';
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth.php';

    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://oauth-proxy.test.local');
    }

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

  public function test_render_servicem8_notice_appends_install_offer_when_checkout_url_is_usable(): void {
    $this->mark_disconnected();
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    ob_start();
    zippio_render_servicem8_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('Stuck? We’ll set it up for you', $output);
    $this->assertStringContainsString('https://example.com/install', $output);
  }

  public function test_render_servicem8_notice_omits_install_offer_when_checkout_url_is_empty(): void {
    $this->mark_disconnected();
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => '',
    );

    ob_start();
    zippio_render_servicem8_notice();
    $output = (string) ob_get_clean();

    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $output);
    $this->assertStringContainsString('Reconnect', $output);
  }

  public function test_oauth_error_notice_appends_install_offer_when_checkout_url_is_usable(): void {
    $_GET[Zippio_ServiceM8_OAuth::NOTICE_ARG] = Zippio_ServiceM8_OAuth::NOTICE_ERROR;
    $_GET[Zippio_ServiceM8_OAuth::ERROR_CODE_ARG] = 'token_exchange_failed';
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    ob_start();
    zippio_render_servicem8_oauth_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('Could not complete the ServiceM8 connection handoff.', $output);
    $this->assertStringContainsString('try Connect again.', $output);
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $output);
    $this->assertStringContainsString('https://example.com/install', $output);
  }

  public function test_oauth_error_notice_omits_install_offer_when_checkout_url_is_empty(): void {
    $_GET[Zippio_ServiceM8_OAuth::NOTICE_ARG] = Zippio_ServiceM8_OAuth::NOTICE_ERROR;
    $_GET[Zippio_ServiceM8_OAuth::ERROR_CODE_ARG] = 'token_exchange_failed';
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => '',
    );

    ob_start();
    zippio_render_servicem8_oauth_notice();
    $output = (string) ob_get_clean();

    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $output);
    $this->assertStringContainsString('Could not complete the ServiceM8 connection handoff.', $output);
  }

  public function test_oauth_connected_notice_omits_install_offer(): void {
    $_GET[Zippio_ServiceM8_OAuth::NOTICE_ARG] = Zippio_ServiceM8_OAuth::NOTICE_CONNECTED;
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    ob_start();
    zippio_render_servicem8_oauth_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('ServiceM8 connected successfully.', $output);
    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $output);
  }

  public function test_oauth_disconnected_notice_omits_install_offer(): void {
    $_GET[Zippio_ServiceM8_OAuth::NOTICE_ARG] = Zippio_ServiceM8_OAuth::NOTICE_DISCONNECTED;
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    ob_start();
    zippio_render_servicem8_oauth_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('ServiceM8 disconnected.', $output);
    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $output);
  }

  private function render_servicem8_global_partial(array $connection): string {
    $servicem8_connection = $connection;

    ob_start();
    include dirname(__DIR__).'/admin/partials/settings/servicem8-global.php';

    return (string) ob_get_clean();
  }

  public function test_servicem8_global_reconnect_banner_includes_install_offer_when_url_is_usable(): void {
    $this->mark_disconnected();
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    $output = $this->render_servicem8_global_partial([
      'status' => 'error',
      'connected_at' => 0,
      'scope' => '',
    ]);

    $this->assertStringContainsString('ServiceM8 connection lost.', $output);
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $output);
    $this->assertStringContainsString('Reconnect</a>', $output);
  }

  public function test_servicem8_global_connection_error_row_includes_install_offer_when_url_is_usable(): void {
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    $output = $this->render_servicem8_global_partial([
      'status' => 'error',
      'connected_at' => 0,
      'scope' => '',
    ]);

    $this->assertStringContainsString(
      'ServiceM8 connection lost. Reconnect to resume CRM sync.',
      $output,
    );
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $output);
  }

  public function test_servicem8_global_warnings_omit_install_offer_when_checkout_url_is_empty(): void {
    $this->mark_disconnected();
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => '',
    );

    $output = $this->render_servicem8_global_partial([
      'status' => 'error',
      'connected_at' => 0,
      'scope' => '',
    ]);

    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $output);
    $this->assertStringContainsString('Reconnect</a>', $output);
  }

  public function test_servicem8_global_connected_row_omits_install_offer(): void {
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );

    $output = $this->render_servicem8_global_partial([
      'status' => 'connected',
      'connected_at' => time(),
      'scope' => 'read_staff',
    ]);

    $this->assertStringContainsString('Granted permissions: read_staff', $output);
    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $output);
  }
}