<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_OAuth_Config;

/**
 * @covers \Zippio_ServiceM8_OAuth_Config
 */
final class ServiceM8OAuthConfigTest extends TestCase {
  public function test_get_scopes_returns_required_space_delimited_scopes(): void {
    zippio_test_load_oauth_config();

    $config = new Zippio_ServiceM8_OAuth_Config();

    $this->assertSame(
      'read_staff read_job_categories read_customers manage_customers read_jobs create_jobs read_job_contacts manage_job_contacts manage_schedule manage_attachments',
      $config->get_scopes(),
    );
  }

  public function test_get_scopes_lists_each_required_scope_once(): void {
    zippio_test_load_oauth_config();

    $config = new Zippio_ServiceM8_OAuth_Config();
    $scopes = explode(' ', $config->get_scopes());

    $this->assertSame([
      'read_staff',
      'read_job_categories',
      'read_customers',
      'manage_customers',
      'read_jobs',
      'create_jobs',
      'read_job_contacts',
      'manage_job_contacts',
      'manage_schedule',
      'manage_attachments',
    ], $scopes);
    $this->assertSame($scopes, array_unique($scopes));
  }

  public function test_get_token_url_returns_servicem8_token_endpoint(): void {
    zippio_test_load_oauth_config();

    $config = new Zippio_ServiceM8_OAuth_Config();

    $this->assertSame('https://go.servicem8.com/oauth/access_token', $config->get_token_url());
  }

  public function test_public_api_exposes_only_scopes_and_token_url(): void {
    zippio_test_load_oauth_config();

    $config = new Zippio_ServiceM8_OAuth_Config();
    $public_methods = array_map(
      static fn (\ReflectionMethod $method): string => $method->getName(),
      (new \ReflectionClass(Zippio_ServiceM8_OAuth_Config::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
    );

    sort($public_methods);

    $this->assertSame(['get_scopes', 'get_token_url'], $public_methods);
  }
}

/**
 * Load OAuth config class in a PHPUnit process.
 */
function zippio_test_load_oauth_config(): void {
  if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
  }

  require_once __DIR__.'/stubs/wordpress.php';
  require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-config.php';
}
