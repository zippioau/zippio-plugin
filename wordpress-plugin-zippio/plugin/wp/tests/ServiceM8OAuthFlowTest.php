<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Admin_Access;
use Zippio_ServiceM8_OAuth;
use Zippio_ServiceM8_OAuth_Tokens;
use RuntimeException;

/**
 * @covers \Zippio_ServiceM8_OAuth
 */
final class ServiceM8OAuthFlowTest extends TestCase {
  private const PROXY_BASE = 'https://proxy.test/api/servicem8';

  private const PROXY_HMAC_SECRET = 'proxy-hmac-secret';

  private const PROXY_API_KEY = 'proxy-api-key';

  private const CONNECT_TIMESTAMP = 1_700_000_000;

  private Zippio_ServiceM8_OAuth $oauth;

  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_transients();
    zippio_test_reset_remote_post();
    zippio_test_reset_password_counter();
    zippio_test_reset_options();
    zippio_test_reset_actions();
    zippio_test_reset_filters();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_fs_stub();

    $GLOBALS['zippio_test_current_user_id'] = 1;
    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_GET = [];
    $_POST = [];
    $_REQUEST = [];
  }

  private function init_oauth(?\Zippio_ServiceM8_OAuth_Proxy_Config $proxy_config = null): void {
    zippio_test_load_oauth_flow();
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    \Zippio_License::invalidate_cache();
    $GLOBALS['zippio_test_home_url'] = 'https://crm.example.com';
    $stub = zippio_test_configure_active_license();
    $stub->site_url = 'https://crm.example.com';
    \Zippio_License::invalidate_cache();
    $GLOBALS['zippio_test_suppress_log_errors'] = true;
    add_filter(
      'zippio_servicem8_oauth_connect_timestamp',
      static fn (): int => self::CONNECT_TIMESTAMP,
    );

    $this->oauth = new Zippio_ServiceM8_OAuth(
      $proxy_config ?? new ServiceM8OAuthFlowTestProxyConfig(),
    );
  }

  protected function tearDown(): void {
    zippio_test_reset_transients();
    zippio_test_reset_remote_post();
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_reset_actions();
    zippio_test_reset_filters();
    zippio_test_reset_scheduled_events();
    \Zippio_License::invalidate_cache();
    unset(
      $GLOBALS['zippio_test_current_user_id'],
      $GLOBALS['zippio_test_current_user_can'],
      $GLOBALS['zippio_test_verify_nonce'],
      $GLOBALS['zippio_test_home_url'],
      $GLOBALS['zippio_test_suppress_log_errors'],
      $_GET,
      $_POST,
      $_REQUEST,
    );

    parent::tearDown();
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_registers_admin_post_hooks_for_connect_and_disconnect_only(): void {
    $this->init_oauth();
    $hooks = $GLOBALS['zippio_test_action_hooks'] ?? [];

    $this->assertArrayHasKey('admin_post_zippio_servicem8_oauth_connect', $hooks);
    $this->assertArrayHasKey('admin_post_zippio_servicem8_oauth_disconnect', $hooks);
    $this->assertArrayNotHasKey('admin_post_zippio_servicem8_oauth_callback', $hooks);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_registers_allowed_redirect_hosts_filter(): void {
    $this->init_oauth();
    $filters = $GLOBALS['zippio_test_filters'] ?? [];

    $this->assertArrayHasKey('allowed_redirect_hosts', $filters);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_allow_proxy_redirect_host_adds_proxy_host(): void {
    $this->init_oauth();

    $hosts = apply_filters('allowed_redirect_hosts', ['wordpress.org']);

    $this->assertContains('proxy.test', $hosts);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_with_wizard_return_uses_setup_wizard_return_url(): void {
    $this->init_oauth();
    $_REQUEST['_wpnonce'] = 'valid-nonce';
    $_GET[Zippio_ServiceM8_OAuth::RETURN_TO_ARG] = Zippio_ServiceM8_OAuth::RETURN_TO_WIZARD;
    $_GET[Zippio_ServiceM8_OAuth::RETURN_STEP_ARG] = '8';

    try {
      $this->oauth->handle_connect();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringStartsWith(self::PROXY_BASE.'/oauth/connect?', $redirect_url);

      $query = [];
      parse_str((string) parse_url($redirect_url, PHP_URL_QUERY), $query);

      $return_url = $query['return_url'] ?? '';
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_SETUP_WIZARD, $return_url);
      $this->assertStringContainsString('step=8', $return_url);
      $this->assertStringContainsString(
        Zippio_ServiceM8_OAuth::NOTICE_ARG.'='.Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
        $return_url,
      );
    }
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_redirects_to_wizard_when_return_context_stored(): void {
    $this->init_oauth();
    $this->store_wizard_oauth_return_context(8);

    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'handoff-code-123',
    ];

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'new-access-token',
        'refresh_token' => 'new-refresh-token',
        'expires_in' => 3600,
        'scope' => 'read_staff read_jobs',
      ],
    ]);

    try {
      $this->oauth->maybe_complete_connect_handoff();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_SETUP_WIZARD, $redirect_url);
      $this->assertStringContainsString('step=8', $redirect_url);
      $this->assertStringContainsString('servicem8_oauth=connected', $redirect_url);
      $this->assertStringNotContainsString('tab=crm', $redirect_url);
    }
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_redirects_to_signed_proxy_connect_url(): void {
    $this->init_oauth();
    $_REQUEST['_wpnonce'] = 'valid-nonce';

    try {
      $this->oauth->handle_connect();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringStartsWith(self::PROXY_BASE.'/oauth/connect?', $redirect_url);
      $this->assertStringNotContainsString(self::PROXY_HMAC_SECRET, $redirect_url);
      $this->assertStringNotContainsString(self::PROXY_API_KEY, $redirect_url);

      $query = [];
      parse_str((string) parse_url($redirect_url, PHP_URL_QUERY), $query);

      $return_url = $query['return_url'] ?? '';
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_SETTINGS, $return_url);
      $this->assertStringContainsString('tab=crm', $return_url);
      $this->assertStringContainsString(
        Zippio_ServiceM8_OAuth::NOTICE_ARG.'='.Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
        $return_url,
      );
      $this->assertSame('https://crm.example.com', $query['site_url'] ?? null);
      $this->assertSame((string) self::CONNECT_TIMESTAMP, $query['ts'] ?? null);
      $this->assertSame('12345', $query['install_id'] ?? null);
      $this->assertSame('a1b2c3d4e5f6789012345678abcdef01', $query['install_uid'] ?? null);

      $canonical = \Zippio_Proxy_Install_Auth::build_canonical_string(
        'GET',
        '/oauth/connect',
        '',
        self::CONNECT_TIMESTAMP,
        '12345',
        'https://crm.example.com',
      );
      $this->assertSame(
        \Zippio_Proxy_Install_Auth::sign_canonical_string($canonical, 'fs-install-secret-for-tests'),
        $query['sig'] ?? null,
      );
    }
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_rejects_unauthorized_users(): void {
    $this->init_oauth();
    $GLOBALS['zippio_test_current_user_can'] = false;
    $_REQUEST['_wpnonce'] = 'valid-nonce';

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    $this->oauth->handle_connect();
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_rejects_invalid_nonce(): void {
    $this->init_oauth();
    $GLOBALS['zippio_test_verify_nonce'] = false;
    $_REQUEST['_wpnonce'] = 'invalid-nonce';

    $this->expect_oauth_error_redirect(
      fn () => $this->oauth->handle_connect(),
      'nonce_failed',
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_rejects_missing_nonce(): void {
    $this->init_oauth();

    $this->expect_oauth_error_redirect(
      fn () => $this->oauth->handle_connect(),
      'nonce_failed',
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_rejects_inactive_license(): void {
    $this->init_oauth();
    zippio_test_reset_fs_stub();
    $_REQUEST['_wpnonce'] = 'valid-nonce';

    try {
      $this->oauth->handle_connect();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('servicem8_oauth_error=license_inactive', $redirect_url);
    }
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_connect_rejects_unconfigured_proxy(): void {
    $this->init_oauth(new ServiceM8OAuthFlowTestUnconfiguredProxyConfig());
    $_REQUEST['_wpnonce'] = 'valid-nonce';

    try {
      $this->oauth->handle_connect();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('servicem8_oauth_error=not_configured', $redirect_url);
    }
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_exchanges_handoff_stores_tokens_and_redirects(): void {
    $this->init_oauth();
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-sm8-key'),
    ]);

    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'handoff-code-123',
    ];

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'new-access-token',
        'refresh_token' => 'new-refresh-token',
        'expires_in' => 3600,
        'scope' => 'read_staff read_jobs',
      ],
    ]);

    try {
      $this->oauth->maybe_complete_connect_handoff();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_SETTINGS, $redirect_url);
      $this->assertStringContainsString('tab=crm', $redirect_url);
      $this->assertStringContainsString('servicem8_oauth=connected', $redirect_url);
      $this->assertStringNotContainsString('handoff=', $redirect_url);
    }

    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $this->assertTrue($tokens->is_connected());
    $this->assertSame('new-access-token', $tokens->get_access_token());
    $this->assertSame('new-refresh-token', $tokens->get_refresh_token());

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame(self::PROXY_BASE.'/oauth/exchange', $request['url']);
    $headers = $request['args']['headers'];
    $this->assertArrayNotHasKey('Authorization', $headers);
    $this->assertSame('12345', $headers['X-Zippio-Install-Id'] ?? '');
    $this->assertSame('a1b2c3d4e5f6789012345678abcdef01', $headers['X-Zippio-Install-Uid'] ?? '');
    $this->assertSame('{"handoff":"handoff-code-123"}', $request['args']['body']);

    $settings = get_option('zippio_servicem8_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);

    $events = zippio_test_get_scheduled_events();
    $this->assertCount(1, $events);
    $this->assertSame(\Zippio_ServiceM8_Token_Refresher::CRON_HOOK, $events[0]['hook']);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_noops_without_connected_notice_and_handoff(): void {
    $this->init_oauth();

    $this->oauth->maybe_complete_connect_handoff();

    $this->assertNull(zippio_test_get_last_remote_post());
    $this->assertFalse((new Zippio_ServiceM8_OAuth_Tokens())->is_connected());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_skips_without_manage_options(): void {
    $this->init_oauth();
    $GLOBALS['zippio_test_current_user_can'] = false;
    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'handoff-code-123',
    ];

    $this->oauth->maybe_complete_connect_handoff();

    $this->assertNull(zippio_test_get_last_remote_post());
    $this->assertFalse((new Zippio_ServiceM8_OAuth_Tokens())->is_connected());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_rejects_inactive_license(): void {
    $this->init_oauth();
    zippio_test_reset_fs_stub();
    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'handoff-code-123',
    ];

    $this->expect_oauth_error_redirect(
      fn () => $this->oauth->maybe_complete_connect_handoff(),
      'license_inactive',
    );

    $this->assertNull(zippio_test_get_last_remote_post());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_rejects_unconfigured_proxy(): void {
    $this->init_oauth(new ServiceM8OAuthFlowTestUnconfiguredProxyConfig());
    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'handoff-code-123',
    ];

    $this->expect_oauth_error_redirect(
      fn () => $this->oauth->maybe_complete_connect_handoff(),
      'not_configured',
    );

    $this->assertNull(zippio_test_get_last_remote_post());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_rejects_failed_exchange(): void {
    $this->init_oauth();
    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'bad-handoff',
    ];

    zippio_test_set_remote_post_error(new \WP_Error('http_request_failed', 'Network error'));

    $this->expect_oauth_error_redirect(
      fn () => $this->oauth->maybe_complete_connect_handoff(),
      'token_exchange_failed',
    );

    $this->assertFalse((new Zippio_ServiceM8_OAuth_Tokens())->is_connected());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_maybe_complete_connect_handoff_rejects_invalid_token_payload(): void {
    $this->init_oauth();
    $_GET = [
      Zippio_ServiceM8_OAuth::NOTICE_ARG => Zippio_ServiceM8_OAuth::NOTICE_CONNECTED,
      Zippio_ServiceM8_OAuth::HANDOFF_ARG => 'handoff-code-123',
    ];

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'only-access-token',
        'expires_in' => 3600,
      ],
    ]);

    $this->expect_oauth_error_redirect(
      fn () => $this->oauth->maybe_complete_connect_handoff(),
      'token_exchange_failed',
    );

    $this->assertFalse((new Zippio_ServiceM8_OAuth_Tokens())->is_connected());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_disconnect_clears_tokens_and_redirects_disconnected(): void {
    $this->init_oauth();
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $_POST['_wpnonce'] = 'valid-nonce';
    $_REQUEST['_wpnonce'] = 'valid-nonce';

    try {
      $this->oauth->handle_disconnect();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('servicem8_oauth=disconnected', $redirect_url);
    }

    $this->assertFalse($tokens->is_connected());
    $this->assertFalse(isset($GLOBALS['zippio_test_options'][Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY]));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_disconnect_rejects_invalid_nonce_with_wp_die(): void {
    $this->init_oauth();
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $GLOBALS['zippio_test_verify_nonce'] = false;
    $_POST['_wpnonce'] = 'invalid-nonce';
    $_REQUEST['_wpnonce'] = 'invalid-nonce';

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test: Security check failed');

    $this->oauth->handle_disconnect();

    $this->assertTrue($tokens->is_connected());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_disconnect_rejects_missing_nonce_with_wp_die(): void {
    $this->init_oauth();

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test: Security check failed');

    $this->oauth->handle_disconnect();
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_disconnect_rejects_unauthorized_users(): void {
    $this->init_oauth();
    $GLOBALS['zippio_test_current_user_can'] = false;
    $_POST['_wpnonce'] = 'valid-nonce';
    $_REQUEST['_wpnonce'] = 'valid-nonce';

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test');

    $this->oauth->handle_disconnect();
  }

  /**
   * @param callable(): void $callback
   */
  private function expect_oauth_error_redirect(callable $callback, string $error_code): void {
    try {
      $callback();
      $this->fail('Expected redirect exception');
    } catch (RuntimeException $exception) {
      $redirect_url = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('servicem8_oauth=error', $redirect_url);
      $this->assertStringContainsString('servicem8_oauth_error='.$error_code, $redirect_url);
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_SETTINGS, $redirect_url);
      $this->assertStringContainsString('tab=crm', $redirect_url);
    }
  }

  private function extract_redirect_url(RuntimeException $exception): string {
    $message = $exception->getMessage();
    $prefix = 'wp_redirect called in unit test: ';

    $this->assertStringStartsWith($prefix, $message);

    return substr($message, strlen($prefix));
  }

  private function store_wizard_oauth_return_context(int $step): void {
    $user_id = (int) ($GLOBALS['zippio_test_current_user_id'] ?? 0);
    $token = 'wizard-return-test-token';
    $signature = hash_hmac(
      'sha256',
      wp_json_encode([$user_id, $step, $token]) ?: '',
      wp_salt('auth'),
    );

    set_transient(
      Zippio_ServiceM8_OAuth::RETURN_CONTEXT_TRANSIENT_PREFIX.$user_id,
      [
        'payload' => [
          'return_to' => Zippio_ServiceM8_OAuth::RETURN_TO_WIZARD,
          'step' => $step,
          'token' => $token,
        ],
        'signature' => $signature,
      ],
      900,
    );
  }
}

final class ServiceM8OAuthFlowTestProxyConfig extends \Zippio_ServiceM8_OAuth_Proxy_Config {
  private const PROXY_BASE = 'https://proxy.test/api/servicem8';

  public function is_configured(): bool {
    return true;
  }

  public function get_proxy_base_url(): string {
    return self::PROXY_BASE;
  }
}

final class ServiceM8OAuthFlowTestUnconfiguredProxyConfig extends \Zippio_ServiceM8_OAuth_Proxy_Config {
  public function is_configured(): bool {
    return false;
  }
}

function zippio_test_load_oauth_flow(): void {
  if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
  }

  require_once __DIR__.'/stubs/wordpress.php';
  require_once dirname(__DIR__).'/includes/class-admin-access.php';
  require_once dirname(__DIR__).'/includes/class-setup-wizard-constants.php';
  require_once dirname(__DIR__).'/includes/class-license.php';
  require_once dirname(__DIR__).'/includes/class-proxy-install-auth.php';
  require_once dirname(__DIR__).'/includes/class-secrets.php';
  require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-tokens.php';
  require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';
  require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-migration.php';
  require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-token-refresher.php';
  require_once __DIR__.'/stubs/freemius.php';
  require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth.php';
}
