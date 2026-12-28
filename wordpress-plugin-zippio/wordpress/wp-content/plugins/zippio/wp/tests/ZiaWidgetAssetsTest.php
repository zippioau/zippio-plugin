<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Asset_Loader::should_enqueue_zia_admin_widget
 * @covers \Zippio_Asset_Loader::enqueue_admin
 * @covers \Zippio_Asset_Loader::enqueue_public
 */
final class ZiaWidgetAssetsTest extends TestCase {
  private \Zippio_Asset_Loader $loader;

  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_remote_request();
    zippio_test_reset_remote_post();
    zippio_test_reset_transients();
    \Zippio_Proxy_Install_Auth::reset_test_state();

    if (!defined('ZIPPIO_VERSION')) {
      define('ZIPPIO_VERSION', '1.0.0');
    }

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    if (!defined('ZIPPIO_PLUGIN_URL')) {
      define('ZIPPIO_PLUGIN_URL', plugin_dir_url(dirname(__DIR__).'/zippio.php'));
    }

    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_is_admin();
    zippio_test_seed_asset_manifest('admin');
    zippio_test_seed_asset_manifest('zia-widget', true);
    zippio_test_seed_asset_manifest('public', true);

    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 1,
    ]);

    $this->loader = new \Zippio_Asset_Loader();
  }

  protected function tearDown(): void {
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_enqueued_assets();
    zippio_test_reset_remote_request();
    zippio_test_reset_remote_post();
    \Zippio_Proxy_Install_Auth::reset_test_state();
    \Zippio_Asset_Loader::reset_enqueue_state();
    parent::tearDown();
  }

  public function test_should_enqueue_zia_admin_widget_on_setup_screen_when_wizard_in_progress(): void {
    $this->assertTrue(
      \Zippio_Asset_Loader::should_enqueue_zia_admin_widget('zippio_page_zippio-setup'),
    );
    $this->assertTrue(
      \Zippio_Asset_Loader::should_enqueue_zia_admin_widget('zippio_page_zippio-settings'),
    );
  }

  public function test_should_enqueue_zia_admin_widget_on_non_setup_zippio_pages_when_wizard_completed_without_sent_job(): void {
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);

    $this->assertTrue(
      \Zippio_Asset_Loader::should_enqueue_zia_admin_widget('zippio_page_zippio-setup'),
    );
    $this->assertTrue(
      \Zippio_Asset_Loader::should_enqueue_zia_admin_widget('zippio_page_zippio-settings'),
    );
  }

  public function test_enqueue_admin_localizes_licensed_true_when_connected_during_setup_without_subscription(): void {
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->trial = false;
    $stub->active_valid_license = false;
    $stub->can_use_premium = false;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertTrue($localized['zippio-zia-widget']['zippioZia']['licensed'] ?? false);
  }

  public function test_enqueue_admin_localizes_licensed_true_during_active_trial(): void {
    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;
    $license->expiration = '2027-06-15';

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = false;
    $stub->trial = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;
    zippio_test_set_fs_stub($stub);
    \Zippio_License::invalidate_cache();

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertTrue($localized['zippio-zia-widget']['zippioZia']['licensed'] ?? false);
  }

  public function test_enqueue_admin_enqueues_zia_widget_on_setup_screen_during_setup(): void {
    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-zia-widget', $scripts);

    $localized = zippio_test_get_localized_scripts();
    $this->assertArrayHasKey('zippio-zia-widget', $localized);
    $this->assertArrayHasKey('zippioZia', $localized['zippio-zia-widget']);
    $this->assertSame('zippio_zia_chat', $localized['zippio-zia-widget']['zippioZia']['ajaxAction']);
  }

  public function test_enqueue_admin_enqueues_zia_widget_on_non_setup_zippio_pages_during_setup(): void {
    $this->loader->enqueue_admin('zippio_page_zippio-settings');

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayHasKey('zippio-zia-widget', $scripts);
  }

  public function test_enqueue_admin_localizes_setup_first_open_line_for_current_wizard_step(): void {
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
      'current_step' => 1,
    ]);

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $line = $localized['zippio-zia-widget']['zippioZia']['firstOpenLine'] ?? '';
    $this->assertIsString($line);
    $this->assertStringContainsString('Welcome', $line);
  }

  public function test_enqueue_admin_localizes_after_setup_intro_played_from_site_option(): void {
    \Zippio_Zia_Chat::mark_after_setup_intro_played();

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertTrue($localized['zippio-zia-widget']['zippioZia']['afterSetupIntroPlayed'] ?? false);
    $this->assertSame(
      \Zippio_Zia_Chat::INTRO_PLAYED_AJAX_ACTION,
      $localized['zippio-zia-widget']['zippioZia']['introMarkAjaxAction'] ?? null,
    );
  }

  public function test_enqueue_admin_localizes_waitlist_offer_closed_from_site_option(): void {
    \Zippio_Zia_Chat::mark_waitlist_offer_closed();

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertTrue($localized['zippio-zia-widget']['zippioZia']['waitlistOfferClosed'] ?? false);
    $this->assertSame(
      \Zippio_Zia_Chat::WAITLIST_OFFER_CLOSED_AJAX_ACTION,
      $localized['zippio-zia-widget']['zippioZia']['waitlistCloseAjaxAction'] ?? null,
    );
  }

  public function test_enqueue_admin_localizes_after_setup_first_open_line(): void {
    zippio_test_set_option('zippio_setup_wizard', [
      'status' => \Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
      'current_step' => 11,
    ]);
    zippio_test_seed_submission_job([
      'type' => \Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
    ]);

    $this->loader->enqueue_admin('zippio_page_zippio-settings');

    $localized = zippio_test_get_localized_scripts();
    $line = $localized['zippio-zia-widget']['zippioZia']['firstOpenLine'] ?? '';
    $this->assertIsString($line);
    $this->assertSame(\Zippio_Zia_Chat::after_setup_first_open_instruction(), $line);
  }

  public function test_enqueue_admin_localizes_absolute_zia_photo_url_in_vite_dev_mode(): void {
    putenv('ZIPPIO_DEV_ASSETS=true');

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertSame(
      'http://localhost:8004/src/assets/zia.webp',
      $localized['zippio-zia-widget']['zippioZia']['photoUrl'] ?? null,
    );

    putenv('ZIPPIO_DEV_ASSETS');
  }

  public function test_enqueue_admin_localizes_hashed_photo_url_when_production_bundle_present(): void {
    putenv('ZIPPIO_DEV_ASSETS=false');
    $manifest_path = ZIPPIO_PLUGIN_DIR.'assets/zia-widget/manifest.json';
    $snapshot = $GLOBALS['zippio_test_compiled_asset_manifest_snapshots']['zia-widget'] ?? null;
    if (!is_string($snapshot) || $snapshot === '' || str_contains($snapshot, 'main-test.js')) {
      $this->markTestSkipped('Compiled zia-widget manifest missing; run make plugin-assets-build.');
    }

    zippio_test_reset_asset_manifests();
    zippio_test_restore_compiled_asset_manifests(ZIPPIO_PLUGIN_DIR);

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $photo_url = $localized['zippio-zia-widget']['zippioZia']['photoUrl'] ?? '';
    $this->assertIsString($photo_url);
    $this->assertStringContainsString('/assets/zia-widget/assets/zia-', $photo_url);
    $this->assertStringEndsWith('.webp', $photo_url);

    putenv('ZIPPIO_DEV_ASSETS');
  }

  public function test_enqueue_admin_localizes_proxy_backed_support_url(): void {
    if (defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      $this->markTestSkipped('Proxy base URL constant already defined.');
    }

    $GLOBALS['zippio_test_home_url'] = 'https://crm.example.com';
    zippio_test_define_servicem8_proxy_for_tests('https://proxy.example.com/api/external/servicem8');

    zippio_test_set_remote_request_response([
      'body' => wp_json_encode(['support_url' => 'mailto:custom@example.com']),
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertSame(
      'mailto:custom@example.com',
      $localized['zippio-zia-widget']['zippioZia']['supportUrl'],
    );
    $this->assertSame(
      'Email support',
      $localized['zippio-zia-widget']['zippioZia']['labels']['support'],
    );

    $request = zippio_test_get_last_remote_request();
    $this->assertNotNull($request);
    $this->assertSame(
      'https://proxy.example.com/api/external/proxy/zia/plugin-config',
      $request['url'],
    );
    $this->assertSame('GET', $request['args']['method'] ?? 'GET');
  }

  public function test_enqueue_admin_falls_back_when_proxy_support_url_is_unavailable(): void {
    if (defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      $this->markTestSkipped('Proxy base URL constant already defined.');
    }

    $GLOBALS['zippio_test_home_url'] = 'https://crm.example.com';
    zippio_test_define_servicem8_proxy_for_tests('https://proxy.example.com/api/external/servicem8');
    zippio_test_set_remote_request_response(new \WP_Error('http_request_failed', 'offline'));

    $this->loader->enqueue_admin('zippio_page_zippio-setup');

    $localized = zippio_test_get_localized_scripts();
    $this->assertSame(
      'mailto:support@zippio.com.au',
      $localized['zippio-zia-widget']['zippioZia']['supportUrl'],
    );
  }

  public function test_enqueue_public_does_not_enqueue_zia_widget_assets(): void {
    zippio_test_set_global_post_content('[zippio-form id="1"]');
    $this->loader->enqueue_public();

    $scripts = zippio_test_get_enqueued_scripts();
    $this->assertArrayNotHasKey('zippio-zia-widget', $scripts);
    $styles = zippio_test_get_enqueued_styles();
    foreach (array_keys($styles) as $handle) {
      $this->assertStringNotContainsString('zia-widget', $handle);
    }
  }

  public function test_resolve_vite_manifest_entry_prefers_src_main_ts(): void {
    $manifest = [
      'src/main.ts' => ['file' => 'js/main.js', 'isEntry' => true],
      'other.ts' => ['file' => 'js/other.js', 'isEntry' => true],
    ];

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $this->assertSame('src/main.ts', $resolved['key']);
    $this->assertSame('js/main.js', $resolved['entry']['file']);
  }

  public function test_resolve_vite_manifest_entry_falls_back_to_single_is_entry(): void {
    $manifest = [
      '../common/zia-widget/src/main.ts' => [
        'file' => 'js/main.js',
        'isEntry' => true,
        'css' => ['css/main.css'],
      ],
    ];

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $this->assertSame('../common/zia-widget/src/main.ts', $resolved['key']);
  }

  public function test_theme_zia_widget_manifest_supports_production_enqueue(): void {
    $manifest_path = dirname(__DIR__, 4).'/themes/zippio/assets/zia-widget/manifest.json';
    if (!is_readable($manifest_path)) {
      $this->markTestSkipped('Theme Zia widget bundle missing; run make plugin-assets-build.');
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    $this->assertIsArray($manifest);

    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $this->assertIsString($resolved['entry']['file'] ?? null);

    $base_dir = dirname($manifest_path);
    $this->assertFileExists($base_dir.'/'.$resolved['entry']['file']);

    if (!empty($resolved['entry']['css']) && is_array($resolved['entry']['css'])) {
      foreach ($resolved['entry']['css'] as $css_file) {
        $this->assertIsString($css_file);
        $this->assertFileExists($base_dir.'/'.$css_file);
      }
    }
  }

  public function test_built_theme_zia_widget_bundle_uses_relative_photo_path(): void {
    $manifest_path = dirname(__DIR__, 4).'/themes/zippio/assets/zia-widget/manifest.json';
    if (!is_readable($manifest_path)) {
      $this->markTestSkipped('Theme Zia widget bundle missing; run make plugin-assets-build.');
    }

    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    $this->assertIsArray($manifest);
    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);

    $js_path = dirname($manifest_path).'/'.$resolved['entry']['file'];
    $this->assertFileExists($js_path);
    $js = (string) file_get_contents($js_path);
    $this->assertStringNotContainsString('"/assets/zia', $js);
    $this->assertStringContainsString('assets/zia', $js);
    $this->assertStringContainsString('zippio-zia-composer__attach', $js);
    $this->assertStringContainsString('zippio-zia-waitlist', $js);
    $this->assertStringContainsString('zippio-zia-quote', $js);
  }

  public function test_zia_widget_compiled_manifest_restored_after_test_stub_reset(): void {
    $manifest_path = ZIPPIO_PLUGIN_DIR.'assets/zia-widget/manifest.json';
    $snapshot = $GLOBALS['zippio_test_compiled_asset_manifest_snapshots']['zia-widget'] ?? null;
    if (!is_string($snapshot) || $snapshot === '') {
      $this->markTestSkipped('Compiled zia-widget manifest missing; run make plugin-assets-build.');
    }

    if (str_contains($snapshot, 'main-test.js')) {
      $this->markTestSkipped('Compiled zia-widget manifest snapshot looks like a test stub.');
    }

    zippio_test_seed_asset_manifest('zia-widget', true);
    $this->assertStringContainsString('main-test.js', (string) file_get_contents($manifest_path));

    zippio_test_reset_asset_manifests();

    $this->assertFileExists($manifest_path);
    $this->assertSame($snapshot, (string) file_get_contents($manifest_path));
    $this->assertStringNotContainsString('main-test.js', $snapshot);

    $manifest = json_decode($snapshot, true);
    $this->assertIsArray($manifest);
    $resolved = zippio_resolve_vite_manifest_entry($manifest);
    $this->assertNotNull($resolved);
    $js_path = dirname($manifest_path).'/'.$resolved['entry']['file'];
    $this->assertFileExists($js_path);
  }
}