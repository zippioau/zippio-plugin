<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Setup_Wizard;

/**
 * Setup wizard platform gate — constants, metadata, and version checks.
 *
 * @coversNothing
 */
final class SetupWizardPlatformTest extends TestCase {
  private string $plugin_main_file;

  protected function setUp(): void {
    parent::setUp();
    $this->plugin_main_file = dirname(__DIR__).'/zippio.php';
  }

  private function setUpForBootstrapEnvTests(): void {
    require_once __DIR__.'/support/freemius-bootstrap.php';
  }

  /**
   * @return array{wordpress: string, php: string}
   */
  private function minimum_versions_from_plugin_source(): array {
    $source = file_get_contents($this->plugin_main_file);
    $this->assertIsString($source);
    $this->assertMatchesRegularExpression(
      "/define\\('ZIPPIO_MIN_WORDPRESS_VERSION',\\s*'([^']+)'\\)/",
      $source,
    );
    $this->assertMatchesRegularExpression(
      "/define\\('ZIPPIO_MIN_PHP_VERSION',\\s*'([^']+)'\\)/",
      $source,
    );
    preg_match(
      "/define\\('ZIPPIO_MIN_WORDPRESS_VERSION',\\s*'([^']+)'\\)/",
      $source,
      $wp_matches,
    );
    preg_match(
      "/define\\('ZIPPIO_MIN_PHP_VERSION',\\s*'([^']+)'\\)/",
      $source,
      $php_matches,
    );

    return [
      'wordpress' => $wp_matches[1],
      'php' => $php_matches[1],
    ];
  }

  private function extract_plugin_docblock_header(string $field): string {
    $source = file_get_contents($this->plugin_main_file);
    $this->assertIsString($source);

    $pattern = '/^\s*\*\s*'.preg_quote($field, '/').':\s*(.+)$/m';
    $this->assertMatchesRegularExpression($pattern, $source);
    preg_match($pattern, $source, $matches);

    return trim($matches[1]);
  }

  public function test_plugin_header_requires_at_least_matches_minimum_constant(): void {
    $minimums = $this->minimum_versions_from_plugin_source();
    $this->assertSame(
      $minimums['wordpress'],
      $this->extract_plugin_docblock_header('Requires at least'),
    );
  }

  public function test_plugin_header_requires_php_matches_minimum_constant(): void {
    $minimums = $this->minimum_versions_from_plugin_source();
    $this->assertSame(
      $minimums['php'],
      $this->extract_plugin_docblock_header('Requires PHP'),
    );
  }

  public function test_plugin_header_tested_up_to_stays_7_1(): void {
    $this->assertSame('7.1', $this->extract_plugin_docblock_header('Tested up to'));
  }

  public function test_minimum_constants_match_readme_requires_fields(): void {
    $minimums = $this->minimum_versions_from_plugin_source();
    $readme = file_get_contents(dirname(__DIR__).'/readme.txt');
    $this->assertIsString($readme);

    $this->assertMatchesRegularExpression(
      '/^Requires at least:\s*'.preg_quote($minimums['wordpress'], '/').'\s*$/m',
      $readme,
    );
    $this->assertMatchesRegularExpression(
      '/^Requires PHP:\s*'.preg_quote($minimums['php'], '/').'\s*$/m',
      $readme,
    );
  }

  public function test_main_plugin_source_contains_no_hard_coded_install_checkout_url(): void {
    $source = file_get_contents($this->plugin_main_file);
    $this->assertIsString($source);
    $this->assertDoesNotMatchRegularExpression(
      "/define\\('ZIPPIO_INSTALL_CHECKOUT_URL',\\s*'https?:\\/\\//",
      $source,
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_defaults_to_empty_when_environment_is_unset(): void {
    $this->setUpForBootstrapEnvTests();
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => false,
    ]);

    $this->assertSame('', ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_defaults_to_empty_when_environment_is_empty(): void {
    $this->setUpForBootstrapEnvTests();
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => '',
    ]);

    $this->assertSame('', ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_defaults_to_empty_when_environment_is_whitespace_only(): void {
    $this->setUpForBootstrapEnvTests();
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => "  \t\n  ",
    ]);

    $this->assertSame('', ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_install_checkout_url_reads_trimmed_environment_value(): void {
    $this->setUpForBootstrapEnvTests();
    zippio_test_load_main_plugin_file([
      'ZIPPIO_INSTALL_CHECKOUT_URL' => "  https://example.com/install  \n",
    ]);

    $this->assertSame('https://example.com/install', ZIPPIO_INSTALL_CHECKOUT_URL);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_predefined_install_checkout_url_constant_is_not_overwritten(): void {
    $this->setUpForBootstrapEnvTests();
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
   * @param list<array{platform: string, detected: string, required: string}> $failures
   * @param list<array{platform: string, detected: string, required: string}> $expected
   */
  private function assert_platform_failures(array $failures, array $expected): void {
    $this->assertSame($expected, $failures);
  }

  public function test_platform_failures_reports_wordpress_only_when_wordpress_is_older(): void {
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.1', '8.2.12');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'wordpress',
        'detected' => '6.7.1',
        'required' => '6.7.2',
      ],
    ]);
  }

  public function test_platform_failures_reports_php_only_when_php_is_older(): void {
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.2', '8.1.32');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'php',
        'detected' => '8.1.32',
        'required' => '8.2',
      ],
    ]);
  }

  public function test_platform_failures_lists_wordpress_before_php_when_both_fail(): void {
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.1', '8.1.32');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'wordpress',
        'detected' => '6.7.1',
        'required' => '6.7.2',
      ],
      [
        'platform' => 'php',
        'detected' => '8.1.32',
        'required' => '8.2',
      ],
    ]);
  }

  /**
   * @return array<string, array{0: string, 1: string}>
   */
  public static function supportedPlatformVersionProvider(): array {
    return [
      'minimum patch versions' => ['6.7.2', '8.2'],
      'php patch' => ['6.7.2', '8.2.0'],
      'php newer patch' => ['6.7.2', '8.2.12'],
      'newer pair' => ['7.1', '8.3.0'],
    ];
  }

  /**
   * @dataProvider supportedPlatformVersionProvider
   */
  public function test_platform_failures_returns_empty_for_supported_versions(
    string $wordpress,
    string $php,
  ): void {
    $this->assertSame([], Zippio_Setup_Wizard::platform_failures($wordpress, $php));
  }

  public function test_platform_failures_rejects_wordpress_prerelease_below_minimum(): void {
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.2-RC1', '8.2');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'wordpress',
        'detected' => '6.7.2-RC1',
        'required' => '6.7.2',
      ],
    ]);
  }

  public function test_platform_failures_with_no_arguments_uses_host_versions(): void {
    $this->assertSame([], Zippio_Setup_Wizard::platform_failures());
  }
}