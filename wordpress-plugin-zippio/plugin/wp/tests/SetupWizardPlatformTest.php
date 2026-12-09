<?php

declare(strict_types=1);

namespace Zippio\Tests;

use RuntimeException;
use Zippio_Admin_Access;
use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;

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

  public function test_plugin_header_tested_up_to_matches_readme(): void {
    $readme = file_get_contents(dirname(__DIR__).'/readme.txt');
    $this->assertIsString($readme);
    $this->assertMatchesRegularExpression(
      '/^Tested up to:\s*'.preg_quote($this->extract_plugin_docblock_header('Tested up to'), '/').'\s*$/m',
      $readme,
    );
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
    $minimums = $this->minimum_versions_from_plugin_source();
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.1', $minimums['php'].'.12');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'wordpress',
        'detected' => '6.7.1',
        'required' => $minimums['wordpress'],
      ],
    ]);
  }

  public function test_platform_failures_reports_php_only_when_php_is_older(): void {
    $minimums = $this->minimum_versions_from_plugin_source();
    $failures = Zippio_Setup_Wizard::platform_failures($minimums['wordpress'], '8.1.32');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'php',
        'detected' => '8.1.32',
        'required' => $minimums['php'],
      ],
    ]);
  }

  public function test_platform_failures_lists_wordpress_before_php_when_both_fail(): void {
    $minimums = $this->minimum_versions_from_plugin_source();
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.1', '8.1.32');
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'wordpress',
        'detected' => '6.7.1',
        'required' => $minimums['wordpress'],
      ],
      [
        'platform' => 'php',
        'detected' => '8.1.32',
        'required' => $minimums['php'],
      ],
    ]);
  }

  /**
   * @return array<string, array{0: string, 1: string}>
   */
  public static function supportedPlatformVersionProvider(): array {
    $minimums = self::minimumVersionsFromPluginFile();

    return [
      'minimum patch versions' => [$minimums['wordpress'], $minimums['php']],
      'php patch' => [$minimums['wordpress'], $minimums['php'].'.0'],
      'php newer patch' => [$minimums['wordpress'], $minimums['php'].'.12'],
      'newer pair' => ['7.2', '8.6.0'],
    ];
  }

  /**
   * @return array{wordpress: string, php: string}
   */
  private static function minimumVersionsFromPluginFile(): array {
    $source = file_get_contents(dirname(__DIR__).'/zippio.php');
    if (!is_string($source)) {
      throw new RuntimeException('Could not read zippio.php for version constants.');
    }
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

  private function supportedPhpPatch(): string {
    $minimums = $this->minimum_versions_from_plugin_source();

    return $minimums['php'].'.0';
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
    $minimums = $this->minimum_versions_from_plugin_source();
    $failures = Zippio_Setup_Wizard::platform_failures('6.7.2-RC1', $minimums['php']);
    $this->assert_platform_failures($failures, [
      [
        'platform' => 'wordpress',
        'detected' => '6.7.2-RC1',
        'required' => $minimums['wordpress'],
      ],
    ]);
  }

  public function test_platform_failures_with_no_arguments_uses_host_versions(): void {
    $minimums = $this->minimum_versions_from_plugin_source();
    add_filter(
      'zippio_setup_wizard_wordpress_version',
      static function () use ($minimums): string {
        return $minimums['wordpress'];
      },
    );
    add_filter(
      'zippio_setup_wizard_php_version',
      static function () use ($minimums): string {
        return $minimums['php'];
      },
    );

    $this->assertSame([], Zippio_Setup_Wizard::platform_failures());
  }

  private function configure_wizard_render_fixture(int $step): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_fs_stub();
    zippio_test_set_is_admin(true);
    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);

    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => $step,
        'max_step_reached' => $step,
        'skipped_steps' => [],
        'form_id' => null,
        'quote_page_id' => null,
      ],
      false,
    );
  }

  private function render_setup_wizard_template(?string $wordpress = null, ?string $php = null): string {
    if ($wordpress !== null) {
      add_filter(
        'zippio_setup_wizard_wordpress_version',
        static fn (): string => $wordpress,
      );
    }

    if ($php !== null) {
      add_filter(
        'zippio_setup_wizard_php_version',
        static fn (): string => $php,
      );
    }

    ob_start();
    try {
      include dirname(__DIR__).'/admin/setup-wizard.php';
    } finally {
      $html = (string) ob_get_clean();
    }

    return $html;
  }

  public function test_blocked_render_shows_notice_without_step_navigation(): void {
    $this->configure_wizard_render_fixture(4);
    $html = $this->render_setup_wizard_template('6.7.1', '8.2.12');

    $this->assertStringContainsString('Zippio Setup', $html);
    $this->assertStringContainsString(
      'WordPress 6.7.1 is installed. Zippio requires WordPress 6.7.2 or newer.',
      $html,
    );
    $this->assertStringContainsString('notice notice-error', $html);
    $this->assertStringContainsString(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS, $html);
    $this->assertStringNotContainsString('data-zippio-wizard-action="continue"', $html);
    $this->assertStringNotContainsString('data-zippio-wizard-progress', $html);
    $this->assertStringNotContainsString('Step 4 of', $html);
  }

  public function test_blocked_render_shows_exit_on_final_step(): void {
    $this->configure_wizard_render_fixture(Zippio_Setup_Wizard_Constants::STEP_MAX);
    $html = $this->render_setup_wizard_template('6.7.1', '8.2.12');

    $this->assertStringContainsString('Exit setup', $html);
    $this->assertStringContainsString(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS, $html);
  }

  public function test_supported_render_keeps_wizard_actions_on_first_step(): void {
    $this->configure_wizard_render_fixture(Zippio_Setup_Wizard_Constants::STEP_MIN);
    $minimums = $this->minimum_versions_from_plugin_source();
    $html = $this->render_setup_wizard_template($minimums['wordpress'], $this->supportedPhpPatch());

    $this->assertStringNotContainsString('notice notice-error', $html);
    $this->assertStringContainsString('data-zippio-wizard-action="continue"', $html);
    $this->assertStringContainsString('data-zippio-wizard-action="skip"', $html);
    $this->assertStringContainsString('data-zippio-wizard-progress', $html);
  }

  public function test_checkout_link_renders_when_filter_url_is_https(): void {
    $this->configure_wizard_render_fixture(3);
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );
    $html = $this->render_setup_wizard_template('6.7.1', '8.2.12');

    $this->assertStringContainsString('https://example.com/install', $html);
    $this->assertStringContainsString('target="_blank"', $html);
    $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $html);
    $this->assertStringNotContainsString('zippio-setup-wizard__install-offer', $html);
    $this->assertStringNotContainsString('Step 3 of', $html);
    $this->assertSame(1, substr_count($html, 'Stuck? We’ll set it up for you'));
  }

  public function test_supported_step_shows_install_offer_in_footer_below_actions(): void {
    $this->configure_wizard_render_fixture(Zippio_Setup_Wizard_Constants::STEP_MIN);
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );
    $minimums = $this->minimum_versions_from_plugin_source();
    $html = $this->render_setup_wizard_template($minimums['wordpress'], $this->supportedPhpPatch());

    $this->assertStringContainsString('zippio-setup-wizard__footer', $html);
    $this->assertStringContainsString('zippio-setup-wizard__install-offer', $html);
    $this->assertStringContainsString('https://example.com/install', $html);
    $this->assertStringContainsString('target="_blank"', $html);
    $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    $this->assertStringContainsString('Step 1 of', $html);
    $this->assertStringContainsString('data-zippio-wizard-action="continue"', $html);
    $this->assertSame(1, substr_count($html, 'Stuck? We’ll set it up for you'));
    $this->assertMatchesRegularExpression(
      '/zippio-setup-wizard__footer[\s\S]*zippio-setup-wizard__actions[\s\S]*zippio-setup-wizard__install-offer/',
      $html,
    );
  }

  public function test_supported_step_shows_install_offer_for_http_url(): void {
    $this->configure_wizard_render_fixture(Zippio_Setup_Wizard_Constants::STEP_MIN);
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'http://example.com/install',
    );
    $minimums = $this->minimum_versions_from_plugin_source();
    $html = $this->render_setup_wizard_template($minimums['wordpress'], $this->supportedPhpPatch());

    $this->assertStringContainsString('http://example.com/install', $html);
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $html);
  }

  public function test_supported_step_omits_install_offer_when_checkout_url_is_invalid(): void {
    $this->configure_wizard_render_fixture(Zippio_Setup_Wizard_Constants::STEP_MIN);
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'javascript:alert(1)',
    );
    $minimums = $this->minimum_versions_from_plugin_source();
    $html = $this->render_setup_wizard_template($minimums['wordpress'], $this->supportedPhpPatch());

    $this->assertStringNotContainsString('zippio-setup-wizard__install-offer', $html);
    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $html);
    $this->assertStringContainsString('Step 1 of', $html);
    $this->assertStringContainsString('data-zippio-wizard-action="continue"', $html);
  }

  public function test_supported_step_omits_install_offer_when_checkout_url_is_empty(): void {
    $this->configure_wizard_render_fixture(Zippio_Setup_Wizard_Constants::STEP_MIN);
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => '',
    );
    $minimums = $this->minimum_versions_from_plugin_source();
    $html = $this->render_setup_wizard_template($minimums['wordpress'], $this->supportedPhpPatch());

    $this->assertStringNotContainsString('zippio-setup-wizard__install-offer', $html);
    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $html);
    $this->assertStringContainsString('Step 1 of', $html);
    $this->assertStringContainsString('data-zippio-wizard-action="continue"', $html);
  }

  /**
   * @return array<string, string>
   */
  public static function invalidInstallCheckoutUrlProvider(): array {
    return [
      'empty' => [''],
      'whitespace' => ["  \n  "],
      'javascript' => ['javascript:alert(1)'],
      'ftp' => ['ftp://example.com/install'],
      'scheme-relative' => ['//example.com/install'],
      'not a url' => ['not a url'],
    ];
  }

  /**
   * @dataProvider invalidInstallCheckoutUrlProvider
   */
  public function test_install_checkout_offer_link_returns_empty_for_invalid_url(string $url): void {
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => $url,
    );

    $this->assertSame('', zippio_install_checkout_offer_link());
  }

  public function test_install_checkout_offer_link_returns_anchor_for_https_url(): void {
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'https://example.com/install',
    );
    $link = zippio_install_checkout_offer_link();

    $this->assertStringContainsString('href="https://example.com/install"', $link);
    $this->assertStringContainsString('target="_blank"', $link);
    $this->assertStringContainsString('rel="noopener noreferrer"', $link);
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $link);
  }

  public function test_install_checkout_offer_link_returns_anchor_for_http_url(): void {
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'http://example.com/install',
    );
    $link = zippio_install_checkout_offer_link();

    $this->assertStringContainsString('href="http://example.com/install"', $link);
    $this->assertStringContainsString('Stuck? We’ll set it up for you', $link);
  }

  public function test_checkout_link_omitted_for_invalid_url(): void {
    $this->configure_wizard_render_fixture(3);
    add_filter(
      'zippio_setup_wizard_install_checkout_url',
      static fn (): string => 'not a url',
    );
    $html = $this->render_setup_wizard_template('6.7.1', '8.2.12');

    $this->assertStringContainsString(
      'WordPress 6.7.1 is installed. Zippio requires WordPress 6.7.2 or newer.',
      $html,
    );
    $this->assertStringContainsString('notice notice-error', $html);
    $this->assertStringNotContainsString('<a', $html);
    $this->assertStringNotContainsString('Stuck? We’ll set it up for you', $html);
  }

  private function snapshot_wizard_state(): array {
    return Zippio_Setup_Wizard::get_state();
  }

  public function test_skip_step_leaves_state_unchanged_when_platform_blocked(): void {
    $this->configure_wizard_render_fixture(4);
    zippio_test_set_is_admin(true);
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_SKIP_STEP);
    add_filter('zippio_setup_wizard_wordpress_version', static fn (): string => '6.7.1');

    $before = $this->snapshot_wizard_state();

    try {
      Zippio_Setup_Wizard::handle_skip_step();
      $this->fail('Expected redirect when platform is blocked.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect called', $exception->getMessage());
    }

    $this->assertSame($before, $this->snapshot_wizard_state());
  }

  public function test_dismiss_still_works_when_platform_blocked(): void {
    $this->configure_wizard_render_fixture(4);
    zippio_test_set_is_admin(true);
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_DISMISS);
    add_filter('zippio_setup_wizard_wordpress_version', static fn (): string => '6.7.1');

    try {
      Zippio_Setup_Wizard::handle_dismiss();
      $this->fail('Expected redirect after dismiss.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString(Zippio_Admin_Access::PAGE_FORMS, $exception->getMessage());
    }

    $this->assertSame(
      Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
      Zippio_Setup_Wizard::get_state()['status'],
    );
  }
}