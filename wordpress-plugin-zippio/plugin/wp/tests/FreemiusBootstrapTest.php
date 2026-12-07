<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Freemius SDK bootstrap and product wiring (FS-001).
 *
 * Full Freemius runtime is intentionally not loaded in PHPUnit. The SDK depends on
 * WordPress globals, database options, and admin context that our stub layer does not
 * provide. These tests stub fs_dynamic_init() and assert the plugin's bootstrap contract:
 * constants, subscription-only config, dev-only secret key wiring, and hook firing.
 *
 * @coversNothing
 */
final class FreemiusBootstrapTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    require_once __DIR__.'/support/freemius-bootstrap.php';
  }

  public function test_freemius_sdk_start_file_exists(): void {
    $sdk_path = dirname(__DIR__).'/freemius/start.php';

    $this->assertFileExists($sdk_path);
  }

  public function test_freemius_sdk_version_matches_version_file(): void {
    $version_path = dirname(__DIR__).'/freemius/VERSION';
    $sdk_source = file_get_contents(dirname(__DIR__).'/freemius/start.php');

    $this->assertFileExists($version_path);
    $this->assertIsString($sdk_source);

    $version = trim((string) file_get_contents($version_path));
    $this->assertNotSame('', $version);
    $this->assertStringContainsString('$this_sdk_version = \''.$version.'\'', $sdk_source);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_default_freemius_constants_when_environment_is_unset(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => false,
      'ZIPPIO_FS_PUBLIC_KEY' => false,
      'ZIPPIO_FS_SECRET_KEY' => false,
      'ZIPPIO_FS_SLUG' => false,
    ]);

    $defaults = zippio_freemius_product_defaults();

    $this->assertSame($defaults['id'], ZIPPIO_FS_ID);
    $this->assertSame($defaults['public_key'], ZIPPIO_FS_PUBLIC_KEY);
    $this->assertSame($defaults['slug'], ZIPPIO_FS_SLUG);
    $this->assertSame('', ZIPPIO_FS_SECRET_KEY);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_freemius_constants_read_from_environment(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_from_env',
      'ZIPPIO_FS_SECRET_KEY' => 'sk_from_env',
    ]);

    $this->assertSame(12345, ZIPPIO_FS_ID);
    $this->assertSame('pk_from_env', ZIPPIO_FS_PUBLIC_KEY);
    $this->assertSame('sk_from_env', ZIPPIO_FS_SECRET_KEY);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_empty_environment_values_fall_back_to_shipped_defaults(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '',
      'ZIPPIO_FS_PUBLIC_KEY' => '',
      'ZIPPIO_FS_SECRET_KEY' => '',
      'ZIPPIO_FS_SLUG' => '',
    ]);

    $defaults = zippio_freemius_product_defaults();

    $this->assertSame($defaults['id'], ZIPPIO_FS_ID);
    $this->assertSame($defaults['public_key'], ZIPPIO_FS_PUBLIC_KEY);
    $this->assertSame('', ZIPPIO_FS_SECRET_KEY);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_predefined_freemius_constants_are_not_overwritten(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_FS_ID' => '99999',
        'ZIPPIO_FS_PUBLIC_KEY' => 'pk_should_not_apply',
      ],
      [
        'ZIPPIO_FS_ID' => 42,
        'ZIPPIO_FS_PUBLIC_KEY' => 'pk_predefined',
        'ZIPPIO_FS_SLUG' => 'custom-slug',
      ],
    );

    $this->assertSame(42, ZIPPIO_FS_ID);
    $this->assertSame('pk_predefined', ZIPPIO_FS_PUBLIC_KEY);
    $this->assertSame('custom-slug', ZIPPIO_FS_SLUG);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_zippio_fs_helper_exists_and_returns_stubbed_instance(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    $this->assertTrue(function_exists('zippio_fs'));

    $instance = zippio_fs();

    $this->assertInstanceOf(\Zippio_Test_Freemius_Bootstrap_Stub::class, $instance);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_repo_defaults_are_unconfigured_without_environment(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => false,
      'ZIPPIO_FS_PUBLIC_KEY' => false,
    ]);

    $defaults = zippio_freemius_product_defaults();

    $this->assertSame(0, $defaults['id']);
    $this->assertSame('pk_PLACEHOLDER', $defaults['public_key']);
    $this->assertSame(7, $defaults['trial']['days']);
    $this->assertTrue($defaults['trial']['is_require_payment']);
    $this->assertFalse(zippio_fs_is_configured());
    $this->assertNull(zippio_fs());
    $this->assertFalse(zippio_test_was_fs_dynamic_init_called());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_zippio_fs_returns_null_when_freemius_is_unconfigured(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '0',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_PLACEHOLDER',
    ]);

    $this->assertNull(zippio_fs());
    $this->assertFalse(zippio_test_was_fs_dynamic_init_called());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_fs_dynamic_init_is_skipped_for_placeholder_public_key(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_PLACEHOLDER',
    ]);

    $this->assertNull(zippio_fs());
    $this->assertFalse(zippio_test_was_fs_dynamic_init_called());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_zippio_fs_returns_same_instance_on_subsequent_calls(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    $first = zippio_fs();
    $second = zippio_fs();

    $this->assertSame($first, $second);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_fs_dynamic_init_receives_subscription_only_product_config(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_FS_ID' => '54321',
        'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
      ],
    );

    $config = zippio_test_get_fs_config();

    $this->assertSame(54321, $config['id']);
    $this->assertSame('zippio', $config['slug']);
    $this->assertSame('zippio', $config['premium_slug']);
    $this->assertSame('plugin', $config['type']);
    $this->assertSame('pk_test_key', $config['public_key']);
    $this->assertTrue($config['is_premium']);
    $this->assertTrue($config['is_premium_only']);
    $this->assertTrue($config['has_paid_plans']);
    $this->assertTrue($config['has_premium_version']);
    $this->assertFalse($config['has_addons']);
    $this->assertFalse($config['is_org_compliant']);
    $this->assertArrayNotHasKey('wp_org_gatekeeper', $config);
    $this->assertSame('zippio', $config['menu']['slug']);
    $this->assertSame('admin.php?page=zippio', $config['menu']['first-path']);
    $this->assertTrue($config['menu']['account']);
    $this->assertTrue($config['menu']['pricing']);
    $this->assertFalse($config['menu']['contact']);
    $this->assertFalse($config['menu']['support']);
    $this->assertFalse($config['menu']['addons']);
    $this->assertFalse($config['menu']['affiliation']);
    $this->assertSame(7, $config['trial']['days']);
    $this->assertTrue($config['trial']['is_require_payment']);
    $this->assertArrayNotHasKey('secret_key', $config);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_fs_dynamic_init_includes_wp_org_gatekeeper_from_product_defaults(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_FS_ID' => '54321',
        'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
      ],
      [
        'ZIPPIO_FS_WP_ORG_GATEKEEPER' => 'gate#keeper$test',
      ],
    );

    $config = zippio_test_get_fs_config();

    $this->assertSame('gate#keeper$test', $config['wp_org_gatekeeper']);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_fs_dynamic_init_includes_secret_key_only_in_dev_mode(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_FS_ID' => '12345',
        'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
        'ZIPPIO_FS_SECRET_KEY' => 'sk_dev_only',
      ],
      [
        'WP_FS__DEV_MODE' => true,
      ],
    );

    $config = zippio_test_get_fs_config();

    $this->assertSame('sk_dev_only', $config['secret_key']);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_fs_dynamic_init_omits_secret_key_when_dev_mode_is_disabled(): void {
    zippio_test_load_main_plugin_file(
      [
        'ZIPPIO_FS_ID' => '12345',
        'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
        'ZIPPIO_FS_SECRET_KEY' => 'sk_should_not_be_passed',
      ],
      [
        'WP_FS__DEV_MODE' => false,
      ],
    );

    $config = zippio_test_get_fs_config();

    $this->assertArrayNotHasKey('secret_key', $config);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_zippio_fs_loaded_action_is_fired_on_bootstrap(): void {
    zippio_test_load_main_plugin_file();

    $hooks = array_column($GLOBALS['zippio_test_actions'] ?? [], 'hook');

    $this->assertContains('zippio_fs_loaded', $hooks);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_flexible_licensing_hooks_are_registered_on_fs_loaded(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    $this->assertTrue(function_exists('zippio_fs_register_flexible_licensing_hooks'));

    $fs = zippio_fs();
    $this->assertInstanceOf(\Zippio_Test_Freemius_Bootstrap_Stub::class, $fs);
    $this->assertArrayHasKey('redirect_on_activation', $fs->filters);
    $this->assertArrayHasKey('before_admin_menu_init', $fs->actions);
    $this->assertArrayHasKey('after_license_deactivation', $fs->actions);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_redirect_on_activation_filter_allows_core_access_after_prior_activation(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    zippio_test_set_option('zippio_license_ever_activated', true);

    $fs = zippio_fs();
    $this->assertInstanceOf(\Zippio_Test_Freemius_Bootstrap_Stub::class, $fs);

    $filter = $fs->filters['redirect_on_activation'][0] ?? null;
    $this->assertIsCallable($filter);
    $this->assertFalse($filter(true));
    $this->assertFalse($filter(false));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_redirect_on_activation_filter_blocks_fresh_install(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    $fs = zippio_fs();
    $this->assertInstanceOf(\Zippio_Test_Freemius_Bootstrap_Stub::class, $fs);

    $filter = $fs->filters['redirect_on_activation'][0] ?? null;
    $this->assertIsCallable($filter);
    $this->assertTrue($filter(true));
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_menu_restore_runs_after_freemius_admin_menu_priority(): void {
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    $this->assertSame(1000000000, ZIPPIO_FS_MENU_RESTORE_PRIORITY);
    $this->assertGreaterThan(999999999, ZIPPIO_FS_MENU_RESTORE_PRIORITY);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_main_plugin_file_constants_are_defined(): void {
    zippio_test_load_main_plugin_file();

    $this->assertSame('1.0.10', ZIPPIO_VERSION);
    $this->assertStringEndsWith('/', ZIPPIO_PLUGIN_DIR);
    $this->assertStringContainsString('/wp-content/plugins/wp/', ZIPPIO_PLUGIN_URL);
    $this->assertStringEndsWith('zippio.php', ZIPPIO_PLUGIN_FILE);
  }
}
