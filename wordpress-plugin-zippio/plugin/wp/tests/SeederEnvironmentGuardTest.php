<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Seeder;
use ReflectionMethod;
use RuntimeException;

/**
 * Development-only guard for the Zippio seeder command.
 *
 * @covers \Zippio_Seeder::__invoke
 * @covers \Zippio_Seeder::is_allowed_environment
 */
final class SeederEnvironmentGuardTest extends TestCase {
  private const DEMO_FORM_NAME = 'Demo Contact Form';

  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_options();
    zippio_test_reset_wpdb();
    zippio_test_reset_wp_cli();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_wpdb();
    zippio_test_reset_wp_cli();
    parent::tearDown();
  }

  public function test_is_allowed_environment_allows_development_without_force(): void {
    if (!defined('WORDPRESS_ENV')) {
      define('WORDPRESS_ENV', 'development');
    }

    $this->assertTrue($this->invoke_is_allowed_environment([]));
  }

  public function test_is_allowed_environment_allows_force_override(): void {
    $this->assertTrue($this->invoke_is_allowed_environment(['force' => true]));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_is_allowed_environment_blocks_when_wordpress_env_is_undefined(): void {
    $this->assertFalse($this->invoke_is_allowed_environment([]));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   * @define WORDPRESS_ENV=production
   */
  public function test_is_allowed_environment_blocks_in_production_without_force(): void {
    $this->assertFalse($this->invoke_is_allowed_environment([]));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_invoke_refuses_when_wordpress_env_is_undefined(): void {
    $seeder = new Zippio_Seeder();

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('WP_CLI::error: Seeder refuses to run unless WORDPRESS_ENV is "development". Use --force to override.');

    $seeder([], []);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   * @define WORDPRESS_ENV=production
   */
  public function test_invoke_refuses_in_production_without_force(): void {
    $seeder = new Zippio_Seeder();

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('WP_CLI::error: Seeder refuses to run unless WORDPRESS_ENV is "development". Use --force to override.');

    $seeder([], []);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   * @define WORDPRESS_ENV=production
   */
  public function test_invoke_runs_in_production_with_force(): void {
    $seeder = new Zippio_Seeder();
    $seeder([], ['force' => true]);

    $form = $this->find_demo_form();
    $this->assertSame(self::DEMO_FORM_NAME, $form['name']);
    $this->assertNotNull(\WP_CLI::$last_success);
    $this->assertStringContainsString('Seeded plugin settings and demo form', \WP_CLI::$last_success);
  }

  /**
   * @param array<string, mixed> $assoc_args
   */
  private function invoke_is_allowed_environment(array $assoc_args): bool {
    $seeder = new Zippio_Seeder();
    $method = new ReflectionMethod(Zippio_Seeder::class, 'is_allowed_environment');

    /** @var bool $allowed */
    $allowed = $method->invoke($seeder, $assoc_args);

    return $allowed;
  }

  /**
   * @return array<string, mixed>
   */
  private function find_demo_form(): array {
    foreach (zippio_form_repository()->find_all() as $form) {
      if (($form['name'] ?? '') === self::DEMO_FORM_NAME) {
        return $form;
      }
    }

    $this->fail('Demo form was not seeded.');
  }
}
