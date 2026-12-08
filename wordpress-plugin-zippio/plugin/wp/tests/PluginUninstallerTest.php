<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once __DIR__.'/support/plugin-uninstaller-test-helpers.php';
require_once dirname(__DIR__).'/includes/class-plugin-uninstaller.php';

/**
 * Plugin uninstall cleanup via Freemius after_uninstall hook.
 *
 * @covers \Zippio_Plugin_Uninstaller
 */
final class PluginUninstallerTest extends TestCase {
  private ?string $temp_upload_dir = null;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_actions();
    zippio_test_reset_fs_stub();
    zippio_test_install_uninstall_wpdb();
    $this->remove_temp_upload_dir();
  }

  protected function tearDown(): void {
    $this->remove_temp_upload_dir();
    zippio_test_reset_wpdb();
    zippio_test_reset_actions();
    zippio_test_reset_fs_stub();
    parent::tearDown();
  }

  public function test_uninstall_drops_all_plugin_tables(): void {
    \Zippio_Plugin_Uninstaller::uninstall();

    $drop_tables = zippio_test_get_uninstall_drop_tables();

    $this->assertSame(
      [
        'wp_zippio_forms',
        'wp_zippio_servicem8_job_staffs',
        'wp_zippio_servicem8_job_categories',
        'wp_zippio_submission_jobs',
        'wp_zippio_slot_holds',
      ],
      $drop_tables,
    );
  }

  public function test_uninstall_deletes_zippio_options(): void {
    \Zippio_Plugin_Uninstaller::uninstall();

    $patterns = zippio_test_get_uninstall_option_delete_patterns();

    $this->assertContains('zippio_%', $patterns);
  }

  public function test_uninstall_deletes_transient_option_patterns(): void {
    \Zippio_Plugin_Uninstaller::uninstall();

    $patterns = zippio_test_get_uninstall_option_delete_patterns();

    $this->assertSame(
      [
        'zippio_%',
        '_transient_zippio_rl_%',
        '_transient_timeout_zippio_rl_%',
        '_transient_zippio_form_validation_error_%',
        '_transient_timeout_zippio_form_validation_error_%',
        '_transient_zippio_sm8_job_%',
        '_transient_timeout_zippio_sm8_job_%',
      ],
      $patterns,
    );
  }

  public function test_uninstall_removes_temp_upload_directory_and_files(): void {
    $temp_dir = $this->create_temp_upload_dir();
    $first_file = $temp_dir.'upload.txt';
    $second_file = $temp_dir.'nested.txt';

    file_put_contents($first_file, 'upload-data');
    file_put_contents($second_file, 'more-data');

    \Zippio_Plugin_Uninstaller::uninstall();

    $this->assertFileDoesNotExist($first_file);
    $this->assertFileDoesNotExist($second_file);
    $this->assertDirectoryDoesNotExist(rtrim($temp_dir, '/'));
  }

  public function test_uninstall_succeeds_when_temp_directory_does_not_exist(): void {
    \Zippio_Plugin_Uninstaller::uninstall();

    $this->assertCount(5, zippio_test_get_uninstall_drop_tables());
    $this->assertCount(7, zippio_test_get_uninstall_option_delete_patterns());
  }

  public function test_uninstall_can_run_twice_without_error(): void {
    \Zippio_Plugin_Uninstaller::uninstall();
    $first = zippio_test_get_uninstall_drop_tables();

    \Zippio_Plugin_Uninstaller::uninstall();
    $all = zippio_test_get_uninstall_drop_tables();

    $this->assertCount(5, $first);
    $this->assertCount(10, $all);
    $this->assertSame($first, array_slice($all, 5));
  }

  public function test_register_hook_listens_on_zippio_fs_loaded(): void {
    \Zippio_Plugin_Uninstaller::register_hook();

    $callbacks = $this->flatten_action_callbacks('zippio_fs_loaded');

    $this->assertContains(
      [\Zippio_Plugin_Uninstaller::class, 'register_freemius_hook'],
      $callbacks,
    );
  }

  public function test_register_freemius_hook_skips_when_freemius_is_unavailable(): void {
    $this->boot_uninstaller_fs_stub();
    unset($GLOBALS['zippio_fs']);

    \Zippio_Plugin_Uninstaller::register_freemius_hook();

    $this->assertNull(zippio_fs());
  }

  public function test_register_freemius_hook_registers_after_uninstall_when_freemius_available(): void {
    $this->boot_uninstaller_fs_stub();
    $fs = new \Zippio_Test_Freemius_Action_Stub();
    zippio_test_set_fs_stub($fs);

    \Zippio_Plugin_Uninstaller::register_freemius_hook();

    $this->assertArrayHasKey('after_uninstall', $fs->registered_actions);
    $this->assertSame(
      [[\Zippio_Plugin_Uninstaller::class, 'uninstall']],
      $fs->registered_actions['after_uninstall'],
    );
  }

  public function test_fs_loaded_hook_wires_after_uninstall_when_freemius_available(): void {
    $this->boot_uninstaller_fs_stub();
    $fs = new \Zippio_Test_Freemius_Action_Stub();
    zippio_test_set_fs_stub($fs);

    \Zippio_Plugin_Uninstaller::register_hook();
    do_action('zippio_fs_loaded');

    $this->assertArrayHasKey('after_uninstall', $fs->registered_actions);
    $this->assertSame(
      [[\Zippio_Plugin_Uninstaller::class, 'uninstall']],
      $fs->registered_actions['after_uninstall'],
    );
  }

  public function test_fs_loaded_hook_does_not_wire_after_uninstall_when_freemius_unavailable(): void {
    $this->boot_uninstaller_fs_stub();
    unset($GLOBALS['zippio_fs']);

    \Zippio_Plugin_Uninstaller::register_hook();
    do_action('zippio_fs_loaded');

    $this->assertNull(zippio_fs());
  }

  public function test_after_uninstall_callback_runs_cleanup(): void {
    $this->boot_uninstaller_fs_stub();
    $fs = new \Zippio_Test_Freemius_Action_Stub();
    zippio_test_set_fs_stub($fs);

    \Zippio_Plugin_Uninstaller::register_freemius_hook();

    $callbacks = $fs->registered_actions['after_uninstall'] ?? [];
    $this->assertCount(1, $callbacks);

    $temp_dir = $this->create_temp_upload_dir();
    $file = $temp_dir.'cleanup.txt';
    file_put_contents($file, 'cleanup');

    ($callbacks[0])();

    $this->assertFileDoesNotExist($file);
    $this->assertDirectoryDoesNotExist(rtrim($temp_dir, '/'));
    $this->assertSame(
      [
        'wp_zippio_forms',
        'wp_zippio_servicem8_job_staffs',
        'wp_zippio_servicem8_job_categories',
        'wp_zippio_submission_jobs',
        'wp_zippio_slot_holds',
      ],
      zippio_test_get_uninstall_drop_tables(),
    );
  }

  public function test_uninstall_php_exists_and_guards_on_wp_uninstall_constant(): void {
    $path = dirname(__DIR__).'/uninstall.php';
    $this->assertFileExists($path);
    $contents = (string) file_get_contents($path);
    $this->assertStringContainsString('WP_UNINSTALL_PLUGIN', $contents);
    $this->assertStringContainsString('Zippio_Plugin_Uninstaller::uninstall()', $contents);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_uninstall_php_drops_tables_without_freemius_class(): void {
    zippio_test_install_uninstall_wpdb();
    if (!defined('WP_UNINSTALL_PLUGIN')) {
      define('WP_UNINSTALL_PLUGIN', 'zippio/zippio.php');
    }

    require_once __DIR__.'/support/freemius-bootstrap.php';
    zippio_test_stub_fs_dynamic_init();
    if (!defined('ZIPPIO_FS_SKIP_SDK')) {
      define('ZIPPIO_FS_SKIP_SDK', true);
    }

    require dirname(__DIR__).'/uninstall.php';

    $this->assertSame(
      [
        'wp_zippio_forms',
        'wp_zippio_servicem8_job_staffs',
        'wp_zippio_servicem8_job_categories',
        'wp_zippio_submission_jobs',
        'wp_zippio_slot_holds',
      ],
      zippio_test_get_uninstall_drop_tables(),
    );
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_uninstall_php_fires_freemius_uninstall_hook_before_cleanup(): void {
    if (!class_exists('Freemius', false)) {
      require_once __DIR__.'/support/uninstall-freemius-stub.php';
    }

    zippio_test_install_uninstall_wpdb();
    if (!defined('WP_UNINSTALL_PLUGIN')) {
      define('WP_UNINSTALL_PLUGIN', 'zippio/zippio.php');
    }

    require_once __DIR__.'/support/freemius-bootstrap.php';
    zippio_test_stub_fs_dynamic_init();
    if (!defined('ZIPPIO_FS_SKIP_SDK')) {
      define('ZIPPIO_FS_SKIP_SDK', true);
    }

    zippio_test_reset_actions();
    require dirname(__DIR__).'/uninstall.php';

    $hook = 'uninstall_'.WP_UNINSTALL_PLUGIN;
    $callbacks = [];
    foreach ($GLOBALS['zippio_test_action_hooks'][$hook] ?? [] as $priority_callbacks) {
      foreach ($priority_callbacks as $callback) {
        $callbacks[] = $callback;
      }
    }

    $this->assertContains(['Freemius', '_uninstall_plugin_hook'], $callbacks);
    $this->assertSame(1, \Freemius::$uninstall_hook_calls);
    $this->assertCount(5, zippio_test_get_uninstall_drop_tables());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_plugin_bootstrap_registers_uninstaller_on_fs_loaded(): void {
    require_once __DIR__.'/support/freemius-bootstrap.php';
    zippio_test_load_main_plugin_file([
      'ZIPPIO_FS_ID' => '12345',
      'ZIPPIO_FS_PUBLIC_KEY' => 'pk_test_key',
    ]);

    $callbacks = [];
    foreach ($GLOBALS['zippio_test_action_hooks']['zippio_fs_loaded'] ?? [] as $priority_callbacks) {
      foreach ($priority_callbacks as $callback) {
        $callbacks[] = $callback;
      }
    }

    $this->assertContains(
      [\Zippio_Plugin_Uninstaller::class, 'register_freemius_hook'],
      $callbacks,
    );
  }

  private function boot_uninstaller_fs_stub(): void {
    zippio_test_define_zippio_fs();
  }

  /**
   * @return array<int, callable>
   */
  private function flatten_action_callbacks(string $hook): array {
    $callbacks = [];

    foreach ($GLOBALS['zippio_test_action_hooks'][$hook] ?? [] as $priority_callbacks) {
      foreach ($priority_callbacks as $callback) {
        $callbacks[] = $callback;
      }
    }

    return $callbacks;
  }

  private function create_temp_upload_dir(): string {
    $upload = wp_upload_dir();
    $temp_dir = trailingslashit($upload['basedir']).'zippio-temp/';

    if (!is_dir($temp_dir)) {
      mkdir($temp_dir, 0777, true);
    }

    $this->temp_upload_dir = $temp_dir;

    return $temp_dir;
  }

  private function remove_temp_upload_dir(): void {
    $upload = wp_upload_dir();
    $temp_dir = trailingslashit($upload['basedir']).'zippio-temp';
    $this->remove_directory_tree($temp_dir);
    $this->temp_upload_dir = null;
  }

  private function remove_directory_tree(string $dir): void {
    if (!is_dir($dir)) {
      return;
    }

    $items = scandir($dir);
    if (!is_array($items)) {
      return;
    }

    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }

      $path = $dir.'/'.$item;
      if (is_dir($path)) {
        $this->remove_directory_tree($path);
      } elseif (is_file($path)) {
        unlink($path);
      }
    }

    rmdir($dir);
  }
}

