<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Environment-backed constants in zippio.php (task-1 bootstrap contract).
 *
 * @coversNothing
 */
final class PluginBootstrapEnvTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    require_once __DIR__.'/support/freemius-bootstrap.php';
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_servicem8_oauth_proxy_base_url_constant_is_defined_on_bootstrap(): void {
    zippio_test_load_main_plugin_file();

    $this->assertTrue(defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL'));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_servicem8_oauth_proxy_base_url_defaults_to_empty_when_environment_is_unset(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' => false,
    ]);

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame(
      $defaults['servicem8_oauth_proxy_base_url'],
      ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL,
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_servicem8_oauth_proxy_base_url_reads_from_environment(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' => 'https://oauth-proxy.test.local',
    ]);

    $this->assertSame('https://oauth-proxy.test.local', ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_empty_environment_value_for_oauth_proxy_base_url_stays_empty(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' => '',
    ]);

    $this->assertSame('', ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_predefined_oauth_proxy_base_url_constant_is_not_overwritten(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' => 'https://from-env.example.com',
      ],
      [
        'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' => 'https://predefined.example.com',
      ],
    );

    $this->assertSame('https://predefined.example.com', ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_bootstrap_does_not_define_legacy_proxy_shared_secret_constants(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_SERVICEM8_OAUTH_HMAC_SECRET' => 'hmac-from-env',
      'ZIPPIO_SERVICEM8_OAUTH_API_KEY' => 'api-key-from-env',
      'ZIPPIO_PROXY_GOOGLE_API_KEY' => 'google-api-key-from-env',
    ]);

    $this->assertFalse(defined('ZIPPIO_SERVICEM8_OAUTH_HMAC_SECRET'));
    $this->assertFalse(defined('ZIPPIO_SERVICEM8_OAUTH_API_KEY'));
    $this->assertFalse(defined('ZIPPIO_PROXY_GOOGLE_API_KEY'));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_places_proxy_url_constant_is_defined_on_bootstrap(): void {
    zippio_test_load_main_plugin_file();

    $this->assertTrue(defined('ZIPPIO_PLACES_PROXY_URL'));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_places_proxy_url_defaults_to_empty_when_environment_is_unset(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_PLACES_PROXY_URL' => false,
    ]);

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame($defaults['places_proxy_url'], ZIPPIO_PLACES_PROXY_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_places_proxy_url_reads_from_environment(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_PLACES_PROXY_URL' => 'https://places-proxy.test.local/api/external/proxy/google',
    ]);

    $this->assertSame(
      'https://places-proxy.test.local/api/external/proxy/google',
      ZIPPIO_PLACES_PROXY_URL,
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_empty_environment_value_for_places_proxy_url_stays_empty(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_PLACES_PROXY_URL' => '',
    ]);

    $this->assertSame('', ZIPPIO_PLACES_PROXY_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_predefined_places_proxy_url_constant_is_not_overwritten(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_PLACES_PROXY_URL' => 'https://from-env.example.com/api/external/proxy/google',
      ],
      [
        'ZIPPIO_PLACES_PROXY_URL' => 'https://predefined.example.com/api/external/proxy/google',
      ],
    );

    $this->assertSame(
      'https://predefined.example.com/api/external/proxy/google',
      ZIPPIO_PLACES_PROXY_URL,
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_bootstrap_does_not_define_servicem8_client_credentials_from_environment(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_SERVICEM8_CLIENT_ID' => 'client-from-env',
      'ZIPPIO_SERVICEM8_CLIENT_SECRET' => 'secret-from-env',
    ]);

    $this->assertFalse(defined('ZIPPIO_SERVICEM8_CLIENT_ID'));
    $this->assertFalse(defined('ZIPPIO_SERVICEM8_CLIENT_SECRET'));
  }

  public function test_main_plugin_bootstrap_does_not_reference_servicem8_client_credential_constants(): void {
    $source = file_get_contents(dirname(__DIR__).'/zippio.php');

    $this->assertIsString($source);
    $this->assertStringNotContainsString('ZIPPIO_SERVICEM8_CLIENT_ID', $source);
    $this->assertStringNotContainsString('ZIPPIO_SERVICEM8_CLIENT_SECRET', $source);
  }

  public function test_proxy_product_defaults_repo_placeholders_are_empty(): void {
    if (!defined('ABSPATH')) {
      define('ABSPATH', '/tmp/wordpress/');
    }

    require_once dirname(__DIR__).'/includes/proxy-product-config.php';

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame('', $defaults['servicem8_oauth_proxy_base_url']);
    $this->assertSame('', $defaults['places_proxy_url']);
    $this->assertSame('', $defaults['install_checkout_url']);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_proxy_url_constants_match_product_defaults_when_environment_is_unset(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' => false,
      'ZIPPIO_PLACES_PROXY_URL' => false,
    ]);

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame(
      $defaults['servicem8_oauth_proxy_base_url'],
      ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL,
    );
    $this->assertSame($defaults['places_proxy_url'], ZIPPIO_PLACES_PROXY_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_constant_is_defined_on_bootstrap(): void {
    zippio_test_load_main_plugin_file();

    $this->assertTrue(defined('ZIPPIO_INSTALL_CHECKOUT_URL'));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_defaults_to_empty_when_environment_is_unset(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => false,
    ]);

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame($defaults['install_checkout_url'], ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_reads_trimmed_environment_value(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => "  https://example.com/install  \n",
    ]);

    $this->assertSame('https://example.com/install', ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_empty_environment_value_for_install_checkout_url_uses_shipped_default(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => '',
    ]);

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame($defaults['install_checkout_url'], ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_whitespace_environment_value_for_install_checkout_url_uses_shipped_default(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => "  \t\n  ",
    ]);

    $defaults = zippio_proxy_product_defaults();

    $this->assertSame($defaults['install_checkout_url'], ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_predefined_install_checkout_url_constant_is_not_overwritten(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_INSTALL_CHECKOUT_URL' => 'https://from-env.example.com/install',
      ],
      [
        'ZIPPIO_INSTALL_CHECKOUT_URL' => 'https://predefined.example.com/install',
      ],
    );

    $this->assertSame('https://predefined.example.com/install', ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_uses_shipped_product_default_when_environment_is_unset(): void {
    require_once __DIR__.'/support/proxy-product-shipped-default-stub.php';

    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => false,
    ]);

    $this->assertSame('https://shipped-default.test/install', ZIPPIO_INSTALL_CHECKOUT_URL);
  }
}
