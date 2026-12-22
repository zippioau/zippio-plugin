<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers ::zippio_enqueue_theme_zia_widget
 * @covers ::zippio_theme_should_enqueue_zia_widget_dev_assets
 */
final class ThemeZiaWidgetEnqueueTest extends TestCase {
  private string $theme_root;

  protected function setUp(): void {
    parent::setUp();

    $this->theme_root = sys_get_temp_dir().'/zippio-theme-zia-'.bin2hex(random_bytes(4));
    mkdir($this->theme_root, 0777, true);

    zippio_test_reset_enqueued_assets();
    zippio_test_reset_is_admin();
    zippio_test_set_theme_root($this->theme_root);

    if (!defined('ZIPPIO_THEME_VERSION')) {
      define('ZIPPIO_THEME_VERSION', '1.2.0');
    }

    $theme_zia = dirname(__DIR__, 4).'/themes/zippio/inc/zia-widget.php';
    require_once $theme_zia;
  }

  protected function tearDown(): void {
    putenv('WORDPRESS_ENV');
    putenv('ZIPPIO_DEV_ASSETS');
    zippio_test_remove_theme_zia_widget_manifest($this->theme_root);
    zippio_test_reset_theme_root();
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_is_admin();
    $this->removeDirectory($this->theme_root);

    parent::tearDown();
  }

  private function removeDirectory(string $dir): void {
    if (!is_dir($dir)) {
      return;
    }

    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
      \RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($iterator as $item) {
      if ($item->isDir()) {
        rmdir($item->getPathname());
        continue;
      }

      unlink($item->getPathname());
    }

    rmdir($dir);
  }

  public function test_home_hero_pattern_includes_site_check_trigger(): void {
    $pattern_path = dirname(__DIR__, 4).'/themes/zippio/patterns/home-hero.php';
    $this->assertFileExists($pattern_path);

    $pattern = (string) file_get_contents($pattern_path);
    $this->assertStringContainsString('zippio-zia-site-check-trigger', $pattern);
    $this->assertStringContainsString('data-zippio-zia-open', $pattern);
    $this->assertStringContainsString('Will Zippio work on my website?', $pattern);
    $this->assertStringNotContainsString('z-call', $pattern);
  }

  public function test_enqueue_localizes_handoff_label_keys(): void {
    putenv('ZIPPIO_DEV_ASSETS=true');
    zippio_enqueue_theme_zia_widget();

    $localized = zippio_test_get_localized_scripts();
    $labels = $localized['zippio-zia-widget']['zippioZia']['labels'] ?? null;
    $this->assertIsArray($labels);

    $required = array(
      'registerInterest',
      'waitlistName',
      'waitlistBusiness',
      'waitlistEmail',
      'waitlistPhone',
      'waitlistWebsite',
      'waitlistSubmit',
      'waitlistCancel',
      'websiteQuotePrompt',
      'websiteQuoteYes',
      'websiteQuoteNo',
      'quoteCurrentWebsite',
      'quoteSubmit',
      'quoteCancel',
      'websiteQuoteNoTuneUp',
      'websiteQuoteNoTuneUpWithoutInstall',
    );

    foreach ($required as $key) {
      $this->assertArrayHasKey($key, $labels);
      $this->assertIsString($labels[$key]);
      $this->assertNotSame('', $labels[$key], "Expected non-empty label for {$key}");
    }

    $this->assertStringContainsString('when it launches', $labels['registerInterest']);
    $this->assertStringContainsString('%s', $labels['support']);
  }

  public function test_enqueue_sets_boot_diagnostics_for_site_admins(): void {
    putenv('ZIPPIO_DEV_ASSETS=true');
    $GLOBALS['zippio_test_current_user_can'] = true;
    zippio_enqueue_theme_zia_widget();

    $localized = zippio_test_get_localized_scripts();
    $this->assertTrue($localized['zippio-zia-widget']['zippioZia']['bootDiagnostics'] ?? false);
  }

  public function test_enqueue_omits_boot_diagnostics_for_visitors(): void {
    putenv('ZIPPIO_DEV_ASSETS=true');
    $GLOBALS['zippio_test_current_user_can'] = false;
    zippio_enqueue_theme_zia_widget();

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayNotHasKey('bootDiagnostics', $localized['zippio-zia-widget']['zippioZia'] ?? []);
  }

  public function test_enqueue_localizes_website_first_open_line(): void {
    putenv('ZIPPIO_DEV_ASSETS=true');
    zippio_enqueue_theme_zia_widget();

    $localized = zippio_test_get_localized_scripts();
    $line = $localized['zippio-zia-widget']['zippioZia']['firstOpenLine'] ?? '';
    $this->assertIsString($line);
    $this->assertStringContainsString('WordPress version', $line);
    $this->assertStringContainsString('At a Glance', $line);
  }

  public function test_enqueue_uses_vite_dev_assets_when_dev_assets_override_enabled(): void {
    zippio_test_seed_theme_zia_widget_manifest($this->theme_root);
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=true');

    zippio_enqueue_theme_zia_widget();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-vite-client-zia-widget', $scripts);
    $this->assertArrayHasKey('zippio-zia-widget', $scripts);
    $this->assertStringContainsString('http://localhost:8004/@vite/client', $scripts['zippio-vite-client-zia-widget']['src']);
    $this->assertStringContainsString('http://localhost:8004/src/main.ts', $scripts['zippio-zia-widget']['src']);

    $localized = zippio_test_get_localized_scripts();
    $this->assertSame(
      'http://localhost:8004/src/assets/zia.webp',
      $localized['zippio-zia-widget']['zippioZia']['photoUrl'] ?? null,
    );
    $this->assertSame('website', $localized['zippio-zia-widget']['zippioZia']['mode'] ?? null);
  }

  public function test_enqueue_uses_theme_compiled_assets_when_manifest_exists_in_development(): void {
    zippio_test_seed_theme_zia_widget_manifest($this->theme_root);
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=false');

    zippio_enqueue_theme_zia_widget();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-zia-widget', $scripts);
    $this->assertStringContainsString('/assets/zia-widget/js/main-test.js', $scripts['zippio-zia-widget']['src']);
    $this->assertArrayNotHasKey('zippio-vite-client-zia-widget', $scripts);
  }

  public function test_enqueue_uses_vite_when_manifest_missing_in_development(): void {
    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_DEV_ASSETS=false');

    zippio_enqueue_theme_zia_widget();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-vite-client-zia-widget', $scripts);
    $this->assertArrayHasKey('zippio-zia-widget', $scripts);
  }

  public function test_enqueue_skips_widget_when_manifest_missing_outside_development(): void {
    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_DEV_ASSETS=false');

    zippio_enqueue_theme_zia_widget();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayNotHasKey('zippio-zia-widget', $scripts);
    $this->assertArrayNotHasKey('zippio-vite-client-zia-widget', $scripts);
  }

  public function test_enqueue_skips_on_admin(): void {
    putenv('ZIPPIO_DEV_ASSETS=true');
    zippio_test_set_is_admin(true);

    zippio_enqueue_theme_zia_widget();

    $this->assertSame([], zippio_test_get_enqueued_scripts());
  }
}