<?php

declare(strict_types=1);

namespace Zippio\Tests;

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
}