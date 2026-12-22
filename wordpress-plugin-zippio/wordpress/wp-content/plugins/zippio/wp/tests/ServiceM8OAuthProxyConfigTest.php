<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Proxy_Install_Auth;
use Zippio_ServiceM8_OAuth_Proxy_Config;
use WP_Error;

/**
 * @covers \Zippio_ServiceM8_OAuth_Proxy_Config
 */
final class ServiceM8OAuthProxyConfigTest extends TestCase {
  private const PROXY_BASE = 'https://proxy.example.com/api/external/servicem8';

  private const INSTALL_SECRET = 'fs-install-secret-for-tests';

  private const INSTALL_ID = '12345';

  private const INSTALL_UID = 'a1b2c3d4e5f6789012345678abcdef01';

  protected function setUp(): void {
    parent::setUp();

    $this->ensure_autoload_registered();
    zippio_test_reset_remote_post();
    zippio_test_reset_filters();
    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    $GLOBALS['zippio_test_home_url'] = 'https://crm.example.com';
  }

  protected function tearDown(): void {
    zippio_test_reset_remote_post();
    zippio_test_reset_filters();
    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    unset($GLOBALS['zippio_test_home_url']);
    parent::tearDown();
  }

  public function test_class_is_registered_in_autoload_map(): void {
    $map = zippio_class_map();

    $this->assertArrayHasKey('Zippio_ServiceM8_OAuth_Proxy_Config', $map);
    $this->assertSame(
      'integrations/servicem8/class-servicem8-oauth-proxy-config.php',
      $map['Zippio_ServiceM8_OAuth_Proxy_Config'],
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_class_loads_via_autoload(): void {
    zippio_test_load_servicem8_oauth_proxy_config();

    $this->assertTrue(class_exists(Zippio_ServiceM8_OAuth_Proxy_Config::class, true));
  }

  public function test_is_configured_returns_false_when_constants_undefined(): void {
    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertFalse($config->is_configured());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_is_configured_returns_false_when_only_base_url_is_set(): void {
    zippio_test_define_servicem8_proxy_base_url(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertFalse($config->is_configured());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_is_configured_returns_true_with_install_auth_only(): void {
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', self::PROXY_BASE);
    }

    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_configure_proxy_install_auth('https://crm.example.com');

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertTrue($config->is_configured());
    $this->assertSame(self::PROXY_BASE, $config->get_proxy_base_url());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_get_connect_url_returns_empty_when_not_configured(): void {
    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertSame('', $config->get_connect_url('https://crm.example.com/wp-admin/admin.php?page=settings'));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_get_connect_url_builds_signed_query_without_double_slashes(): void {
    $this->define_production_install_auth();
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', self::PROXY_BASE.'/');
    }
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    $return_url = 'https://crm.example.com/wp-admin/admin.php?page=zippio-settings&tab=crm';
    $timestamp = 1_700_000_000;
    add_filter(
      'zippio_servicem8_oauth_connect_timestamp',
      static fn (): int => $timestamp,
    );

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();
    $connect_url = $config->get_connect_url($return_url);

    $this->assertStringStartsWith(rtrim(self::PROXY_BASE, '/').'/oauth/connect?', $connect_url);
    $this->assertStringNotContainsString('//oauth', $connect_url);

    $query = [];
    parse_str((string) parse_url($connect_url, PHP_URL_QUERY), $query);

    $this->assertSame($return_url, $query['return_url'] ?? '');
    $this->assertSame('https://crm.example.com', $query['site_url'] ?? '');
    $this->assertSame((string) $timestamp, $query['ts'] ?? '');
    $this->assertSame(self::INSTALL_ID, $query['install_id'] ?? '');
    $this->assertSame(self::INSTALL_UID, $query['install_uid'] ?? '');

    $canonical = Zippio_Proxy_Install_Auth::build_canonical_string(
      'GET',
      '/oauth/connect',
      '',
      $timestamp,
      self::INSTALL_ID,
      'https://crm.example.com',
    );
    $expected_sig = Zippio_Proxy_Install_Auth::sign_canonical_string($canonical, self::INSTALL_SECRET);
    $this->assertSame($expected_sig, $query['sig'] ?? '');

    $query_part = (string) parse_url($connect_url, PHP_URL_QUERY);
    $site_url_pos = strpos($query_part, '&site_url=');
    $this->assertNotFalse($site_url_pos);
    $encoded_return_url = substr($query_part, strlen('return_url='), $site_url_pos - strlen('return_url='));
    $this->assertStringNotContainsString(
      '&',
      $encoded_return_url,
      'return_url must be URL-encoded in the connect query string',
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_get_connect_url_uses_install_auth_signing(): void {
    $this->define_production_install_auth();
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    $return_url = 'https://crm.example.com/wp-admin/admin.php?page=zippio-settings&tab=crm';
    $timestamp = 1_700_000_002;
    add_filter(
      'zippio_servicem8_oauth_connect_timestamp',
      static fn (): int => $timestamp,
    );

    $connect_url = (new Zippio_ServiceM8_OAuth_Proxy_Config())->get_connect_url($return_url);
    $query = [];
    parse_str((string) parse_url($connect_url, PHP_URL_QUERY), $query);

    $this->assertSame(self::INSTALL_ID, $query['install_id'] ?? '');
    $this->assertSame(self::INSTALL_UID, $query['install_uid'] ?? '');

    $canonical = Zippio_Proxy_Install_Auth::build_canonical_string(
      'GET',
      '/oauth/connect',
      '',
      $timestamp,
      self::INSTALL_ID,
      'https://crm.example.com',
    );
    $expected_sig = Zippio_Proxy_Install_Auth::sign_canonical_string($canonical, self::INSTALL_SECRET);
    $this->assertSame($expected_sig, $query['sig'] ?? '');
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_exchange_handoff_posts_install_auth_headers_and_maps_tokens(): void {
    $this->define_production_install_auth();
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'access-from-handoff',
        'refresh_token' => 'refresh-from-handoff',
        'expires_in' => 3600,
        'token_type' => 'Bearer',
      ],
    ]);

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();
    $tokens = $config->exchange_handoff('handoff-code-123');

    $this->assertNotNull($tokens);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $headers = $request['args']['headers'];
    $this->assertArrayNotHasKey('Authorization', $headers);
    $this->assertSame(self::INSTALL_ID, $headers['X-Zippio-Install-Id'] ?? '');
    $this->assertSame(self::INSTALL_UID, $headers['X-Zippio-Install-Uid'] ?? '');

    $body = '{"handoff":"handoff-code-123"}';
    $timestamp = (int) ($headers['X-Zippio-Timestamp'] ?? 0);
    $canonical = Zippio_Proxy_Install_Auth::build_canonical_string(
      'POST',
      '/oauth/exchange',
      $body,
      $timestamp,
      self::INSTALL_ID,
      'https://crm.example.com',
    );
    $this->assertSame(
      Zippio_Proxy_Install_Auth::sign_canonical_string($canonical, self::INSTALL_SECRET),
      $headers['X-Zippio-Signature'] ?? '',
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_exchange_handoff_uses_docker_internal_proxy_base_for_local_traefik_url(): void {
    $local_base = 'http://localhost:8200/api/external/servicem8';
    $this->define_proxy_constants($local_base);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'access-from-handoff',
        'refresh_token' => 'refresh-from-handoff',
        'expires_in' => 3600,
        'token_type' => 'Bearer',
      ],
    ]);

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();
    $this->assertNotNull($config->exchange_handoff('handoff-code-123'));

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame(
      'http://zippio-proxy-api/api/external/servicem8/oauth/exchange',
      $request['url'],
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_get_connect_url_uses_browser_proxy_base_for_docker_internal_hostname(): void {
    $this->define_proxy_constants('http://zippio-proxy-api/api/external/servicem8');
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    add_filter(
      'zippio_servicem8_oauth_connect_timestamp',
      static fn (): int => 1_700_000_000,
    );

    $connect_url = (new Zippio_ServiceM8_OAuth_Proxy_Config())->get_connect_url(
      'https://crm.example.com/wp-admin/admin.php?page=zippio-setup-wizard',
    );

    $this->assertStringStartsWith(
      'http://localhost:8200/api/external/servicem8/oauth/connect?',
      $connect_url,
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_exchange_handoff_skips_request_when_license_inactive_in_production_mode(): void {
    $GLOBALS['zippio_test_suppress_log_errors'] = true;

    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', self::PROXY_BASE);
    }

    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_configure_proxy_install_auth_expired('https://crm.example.com');

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();
    $tokens = $config->exchange_handoff('handoff-code');

    $this->assertNull($tokens);
    $this->assertSame([], zippio_test_get_remote_post_calls());
  }

  public function test_exchange_handoff_returns_null_for_empty_handoff(): void {
    $this->define_proxy_constants(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertNull($config->exchange_handoff(''));
    $this->assertSame([], zippio_test_get_remote_post_calls());
  }

  public function test_exchange_handoff_returns_null_on_wp_error(): void {
    $this->define_proxy_constants(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_error(new WP_Error('http_request_failed', 'Connection refused'));

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertNull($config->exchange_handoff('handoff-code'));
  }

  public function test_exchange_handoff_returns_null_on_http_error(): void {
    $this->define_proxy_constants(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_response(['message' => 'invalid_handoff']);
    zippio_test_set_remote_post_status_code(400);

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertNull($config->exchange_handoff('bad-handoff'));
  }

  public function test_exchange_handoff_returns_null_when_token_fields_missing(): void {
    $this->define_proxy_constants(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'only-access',
        'expires_in' => 3600,
      ],
    ]);

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertNull($config->exchange_handoff('handoff-code'));
  }

  public function test_refresh_tokens_posts_install_auth_headers_and_maps_scope(): void {
    $this->define_production_install_auth();
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'rotated-access',
        'refresh_token' => 'rotated-refresh',
        'expires_in' => 7200,
        'scope' => 'read_jobs read_staff',
      ],
    ]);

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();
    $tokens = $config->refresh_tokens('stored-refresh');

    $this->assertNotNull($tokens);
    $this->assertSame('rotated-access', $tokens['access_token']);
    $this->assertSame('rotated-refresh', $tokens['refresh_token']);
    $this->assertSame('read_jobs read_staff', $tokens['scope']);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame(self::PROXY_BASE.'/oauth/refresh', $request['url']);
    $this->assertSame('{"refresh_token":"stored-refresh"}', $request['args']['body']);
    $headers = $request['args']['headers'];
    $this->assertArrayNotHasKey('Authorization', $headers);
    $this->assertSame(self::INSTALL_ID, $headers['X-Zippio-Install-Id'] ?? '');
  }

  public function test_refresh_tokens_returns_null_for_empty_refresh_token(): void {
    $this->define_proxy_constants(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertNull($config->refresh_tokens(''));
    $this->assertSame([], zippio_test_get_remote_post_calls());
  }

  public function test_refresh_tokens_returns_null_when_response_lacks_token_fields(): void {
    $this->define_proxy_constants(self::PROXY_BASE);
    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_set_remote_post_response(['error' => 'invalid_refresh_token']);

    $config = new Zippio_ServiceM8_OAuth_Proxy_Config();

    $this->assertNull($config->refresh_tokens('stored-refresh'));
  }

  private function ensure_autoload_registered(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/autoload.php';
    zippio_register_autoloader();
  }

  private function define_proxy_constants(string $base_url): void {
    zippio_test_define_servicem8_proxy_for_tests($base_url, 'https://crm.example.com');
  }

  private function define_production_install_auth(): void {
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', self::PROXY_BASE);
    }

    zippio_test_configure_proxy_install_auth(
      'https://crm.example.com',
      [
        'install_id' => self::INSTALL_ID,
        'install_uid' => self::INSTALL_UID,
        'install_secret' => self::INSTALL_SECRET,
      ],
    );
  }
}

/**
 * Load ServiceM8 OAuth proxy config via autoload only (separate PHPUnit process).
 */
function zippio_test_load_servicem8_oauth_proxy_config(): void {
  if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
  }

  require_once __DIR__.'/stubs/wordpress.php';

  if (!defined('ZIPPIO_PLUGIN_DIR')) {
    define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
  }

  require_once dirname(__DIR__).'/includes/autoload.php';
  zippio_register_autoloader();
}
