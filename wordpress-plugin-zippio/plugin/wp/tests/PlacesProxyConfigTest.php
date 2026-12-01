<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Places_Proxy_Config;

/**
 * @covers \Zippio_Places_Proxy_Config
 */
final class PlacesProxyConfigTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    $this->ensure_autoload_registered();
  }

  public function test_class_is_registered_in_autoload_map(): void {
    $map = zippio_class_map();

    $this->assertArrayHasKey('Zippio_Places_Proxy_Config', $map);
    $this->assertSame(
      'integrations/places/class-places-proxy-config.php',
      $map['Zippio_Places_Proxy_Config'],
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_class_loads_via_autoload(): void {
    zippio_test_load_places_proxy_config();

    $this->assertFalse(class_exists(Zippio_Places_Proxy_Config::class, false));
    $this->assertTrue(class_exists(Zippio_Places_Proxy_Config::class, true));
  }

  public function test_get_proxy_base_url_returns_empty_when_constant_undefined(): void {
    $config = new Zippio_Places_Proxy_Config();

    $this->assertSame('', $config->get_proxy_base_url());
  }

  public function test_is_configured_returns_false_when_constants_undefined(): void {
    $config = new Zippio_Places_Proxy_Config();

    $this->assertFalse($config->is_configured());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_get_proxy_base_url_reads_constant(): void {
    if (!defined('ZIPPIO_PLACES_PROXY_URL')) {
      define('ZIPPIO_PLACES_PROXY_URL', 'https://places-proxy.example.com');
    }

    require_once dirname(__DIR__).'/includes/integrations/places/class-places-proxy-config.php';

    $config = new Zippio_Places_Proxy_Config();

    $this->assertSame('https://places-proxy.example.com', $config->get_proxy_base_url());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_is_configured_returns_false_when_only_url_is_set(): void {
    if (!defined('ZIPPIO_PLACES_PROXY_URL')) {
      define('ZIPPIO_PLACES_PROXY_URL', 'https://places-proxy.example.com');
    }

    require_once dirname(__DIR__).'/includes/integrations/places/class-places-proxy-config.php';

    $config = new Zippio_Places_Proxy_Config();

    $this->assertFalse($config->is_configured());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_is_configured_returns_true_with_proxy_url_and_install_auth(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    if (!defined('ZIPPIO_PLACES_PROXY_URL')) {
      define('ZIPPIO_PLACES_PROXY_URL', 'https://places-proxy.example.com');
    }

    require_once dirname(__DIR__).'/includes/integrations/places/class-places-proxy-config.php';

    zippio_test_set_home_url('https://example.com');
    zippio_test_configure_proxy_install_auth();

    $config = new Zippio_Places_Proxy_Config();

    $this->assertTrue($config->is_configured());
  }

  public function test_get_rate_limit_max_requests_returns_expected_value(): void {
    $config = new Zippio_Places_Proxy_Config();

    $this->assertSame(30, $config->get_rate_limit_max_requests());
  }

  public function test_get_rate_limit_window_seconds_returns_expected_value(): void {
    $config = new Zippio_Places_Proxy_Config();

    $this->assertSame(60, $config->get_rate_limit_window_seconds());
  }

  private function ensure_autoload_registered(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/autoload.php';
    zippio_register_autoloader();
  }
}

/**
 * Load address autocomplete proxy config via autoload only (separate PHPUnit process).
 */
function zippio_test_load_places_proxy_config(): void {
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
