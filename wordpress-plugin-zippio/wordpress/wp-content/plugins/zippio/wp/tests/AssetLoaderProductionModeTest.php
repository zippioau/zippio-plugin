<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Asset loader prefers compiled manifest assets when present (release ZIP installs).
 * Vite dev URLs are used only when ZIPPIO_DEV_ASSETS is enabled or no manifest exists.
 *
 * @covers \Zippio_Asset_Loader::enqueue_public
 * @covers \Zippio_Asset_Loader::enqueue_admin
 */
final class AssetLoaderProductionModeTest extends TestCase {
  private \Zippio_Asset_Loader $loader;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.0');
    }

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    if (!defined('ZIPPIO_PLUGIN_URL')) {
      define('ZIPPIO_PLUGIN_URL', plugin_dir_url(dirname(__DIR__).'/zippio.php'));
    }

    zippio_test_reset_enqueued_assets();
    zippio_test_reset_actions();
    \Zippio_Asset_Loader::reset_enqueue_state();
    zippio_test_seed_asset_manifest('public');
    zippio_test_seed_asset_manifest('admin');
    zippio_test_seed_asset_manifest('zia-widget', true);
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $this->loader = new \Zippio_Asset_Loader();
  }

  protected function tearDown(): void {
    putenv('WORDPRESS_ENV');
    putenv('ZIPPIO_DEV_ASSETS');
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_actions();
    \Zippio_Asset_Loader::reset_enqueue_state();
    parent::tearDown();
  }

  public function test_enqueue_public_uses_vite_dev_assets_when_dev_assets_override_enabled(): void {
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=true');

    \Zippio_Asset_Loader::request_public_assets();
    $this->loader->enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-vite-client-public', $scripts);
    $this->assertArrayHasKey('zippio-public', $scripts);
    $this->assertStringContainsString('http://localhost:8003/@vite/client', $scripts['zippio-vite-client-public']['src']);
    $this->assertStringContainsString('http://localhost:8003/src/main.ts', $scripts['zippio-public']['src']);
  }

  public function test_enqueue_admin_uses_vite_dev_assets_when_dev_assets_override_enabled(): void {
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=true');

    $this->loader->enqueue_admin('zippio-settings');

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-vite-client-admin', $scripts);
    $this->assertArrayHasKey('zippio-admin', $scripts);
    $this->assertStringContainsString('http://localhost:8002/@vite/client', $scripts['zippio-vite-client-admin']['src']);
    $this->assertStringContainsString('http://localhost:8002/src/main.ts', $scripts['zippio-admin']['src']);
  }

  public function test_enqueue_public_uses_compiled_assets_when_manifest_exists_even_in_development(): void {
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=false');

    \Zippio_Asset_Loader::request_public_assets();
    $this->loader->enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-public', $scripts);
    $this->assertStringContainsString('/assets/public/js/main-test.js', $scripts['zippio-public']['src']);
    $this->assertArrayNotHasKey('zippio-vite-client-public', $scripts);
  }

  public function test_enqueue_admin_uses_compiled_assets_when_manifest_exists_even_in_development(): void {
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=false');

    $this->loader->enqueue_admin('zippio-settings');

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-admin', $scripts);
    $this->assertStringContainsString('/assets/admin/js/main-test.js', $scripts['zippio-admin']['src']);
    $this->assertArrayNotHasKey('zippio-vite-client-admin', $scripts);
  }

  public function test_enqueue_public_uses_compiled_assets_when_not_in_development(): void {
    putenv('WORDPRESS_ENV=production');

    \Zippio_Asset_Loader::request_public_assets();
    $this->loader->enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-public', $scripts);
    $this->assertStringContainsString('/assets/public/js/main-test.js', $scripts['zippio-public']['src']);
    $this->assertArrayNotHasKey('zippio-vite-client-public', $scripts);
  }

  public function test_enqueue_admin_uses_compiled_assets_when_not_in_development(): void {
    putenv('WORDPRESS_ENV=production');

    $this->loader->enqueue_admin('zippio-settings');

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-admin', $scripts);
    $this->assertStringContainsString('/assets/admin/js/main-test.js', $scripts['zippio-admin']['src']);
    $this->assertArrayNotHasKey('zippio-vite-client-admin', $scripts);
  }
}
