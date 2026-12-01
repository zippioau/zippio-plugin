<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * Premium feature gating (address autocomplete, ServiceM8, proxy install auth).
 *
 * @covers \Zippio_Settings_Sanitizer
 * @covers \Zippio_CRM_Factory
 * @covers \Zippio_Submission_Queue
 * @covers \Zippio_ServiceM8_Admin_Ajax
 * @covers \Zippio_Proxy_Install_Auth
 * @covers \Zippio_ServiceM8_OAuth_Proxy_Config
 * @covers \Zippio_Places_Proxy_Config
 */
final class LicenseGatingTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    \Zippio_License::invalidate_cache();
    \Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_home_url();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_json_responses();
    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST['nonce'] = 'test-nonce';
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    \Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_home_url();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_json_responses();
    unset($GLOBALS['zippio_test_current_user_can'], $GLOBALS['zippio_test_verify_nonce'], $_POST['nonce']);
    parent::tearDown();
  }

  private function configure_active_license(): void {
    zippio_test_configure_active_license();
  }

  public function test_sanitize_places_forces_disabled_when_license_inactive(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
    ]);

    $result = \Zippio_Settings_Sanitizer::sanitize_places_settings([
      'enabled' => '1',
      'country' => 'US',
    ]);

    $this->assertFalse($result['enabled']);
    $this->assertSame('AU', $result['country']);
    $this->assertArrayNotHasKey('api_key', $result);
  }

  public function test_sanitize_places_preserves_existing_when_post_empty_and_license_inactive(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'NZ',
    ]);

    $result = \Zippio_Settings_Sanitizer::sanitize_places_settings([]);

    $this->assertFalse($result['enabled']);
    $this->assertSame('NZ', $result['country']);
    $this->assertArrayNotHasKey('api_key', $result);
  }

  public function test_sanitize_places_allows_enabled_when_license_active(): void {
    $this->configure_active_license();

    $result = \Zippio_Settings_Sanitizer::sanitize_places_settings([
      'enabled' => '1',
      'country' => 'US',
    ]);

    $this->assertTrue($result['enabled']);
    $this->assertSame('US', $result['country']);
    $this->assertArrayNotHasKey('api_key', $result);
  }

  public function test_zippio_setting_is_enabled_for_places(): void {
    $this->assertTrue(zippio_setting_is_enabled(['enabled' => '1']));
    $this->assertFalse(zippio_setting_is_enabled(['enabled' => false]));
    $this->assertFalse(zippio_setting_is_enabled([]));
  }

  public function test_sanitize_servicem8_preserves_existing_settings_when_license_inactive(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('stored-sm8-key'),
    ]);

    $result = \Zippio_Settings_Sanitizer::sanitize_servicem8_settings([
      'api_key' => 'new-sm8-key',
    ]);

    $this->assertSame('stored-sm8-key', \Zippio_Secrets::decrypt($result['api_key']));
  }

  public function test_sanitize_servicem8_ignores_form_input_when_license_active(): void {
    $this->configure_active_license();
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('stored-sm8-key'),
    ]);

    $result = \Zippio_Settings_Sanitizer::sanitize_servicem8_settings([
      'api_key' => 'active-sm8-key',
    ]);

    $this->assertSame('stored-sm8-key', \Zippio_Secrets::decrypt($result['api_key']));
  }

  public function test_crm_factory_returns_null_for_servicem8_when_license_inactive(): void {
    $form = [
      'servicem8' => ['enabled' => true],
    ];

    $this->assertNull(\Zippio_CRM_Factory::create_for_form($form));
  }

  public function test_submission_queue_skips_enqueue_when_license_inactive(): void {
    $result = \Zippio_Submission_Queue::enqueue_servicem8(
      1,
      ['email' => 'user@example.com'],
      ['servicem8' => ['enabled' => true]],
    );

    $this->assertTrue($result['success']);
    $this->assertFalse($result['queued']);
    $this->assertSame([], zippio_test_get_scheduled_events());
  }

  public function test_servicem8_admin_ajax_rejects_load_staffs_when_license_inactive(): void {
    $ajax = new \Zippio_ServiceM8_Admin_Ajax();

    try {
      $ajax->load_job_staffs();
      $this->fail('Expected wp_send_json_error to be called.');
    } catch (\RuntimeException $exception) {
      $this->assertSame('wp_send_json_error called in unit test', $exception->getMessage());
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(
      'ServiceM8 requires an active subscription on this domain.',
      $response['data']['message'],
    );
    $this->assertSame(403, $response['status_code']);
  }

  public function test_servicem8_admin_ajax_rejects_load_categories_when_license_inactive(): void {
    $ajax = new \Zippio_ServiceM8_Admin_Ajax();

    try {
      $ajax->load_job_categories();
      $this->fail('Expected wp_send_json_error to be called.');
    } catch (\RuntimeException $exception) {
      $this->assertSame('wp_send_json_error called in unit test', $exception->getMessage());
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame(
      'ServiceM8 requires an active subscription on this domain.',
      $response['data']['message'],
    );
    $this->assertSame(403, $response['status_code']);
  }

  public function test_submission_queue_enqueues_when_license_active(): void {
    $this->configure_active_license();

    $result = \Zippio_Submission_Queue::enqueue_servicem8(
      7,
      ['email' => 'active@example.com'],
      ['servicem8' => ['enabled' => true]],
    );

    $this->assertTrue($result['success']);
    $this->assertTrue($result['queued']);
    $this->assertSame([], zippio_test_get_scheduled_events());
    $this->assertCount(1, zippio_test_get_submission_jobs());

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertFalse($request['args']['blocking']);
    $this->assertSame('zippio_process_submission', $request['args']['body']['action']);
  }

  public function test_crm_factory_returns_handler_when_license_active(): void {
    $this->configure_active_license();

    $handler = \Zippio_CRM_Factory::create_for_form([
      'servicem8' => ['enabled' => true],
    ]);

    $this->assertInstanceOf(\Zippio_ServiceM8_Handler::class, $handler);
  }

  public function test_proxy_install_auth_blocks_headers_when_license_inactive(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    zippio_test_configure_proxy_install_auth_expired();

    $headers = \Zippio_Proxy_Install_Auth::build_request_headers('POST', '/oauth/exchange', '{}');

    $this->assertInstanceOf(\WP_Error::class, $headers);
    $this->assertSame('zippio_license_inactive', $headers->get_error_code());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_servicem8_proxy_connect_url_empty_when_license_inactive(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
      define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', 'https://proxy.example.com/api/external/servicem8');
    }

    require_once dirname(__DIR__).'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';

    zippio_test_configure_proxy_install_auth_expired('https://crm.example.com');

    $config = new \Zippio_ServiceM8_OAuth_Proxy_Config();
    $this->assertTrue($config->is_configured());

    $connect_url = $config->get_connect_url('https://crm.example.com/wp-admin/admin.php?page=zippio-settings');

    $this->assertSame('', $connect_url);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_places_proxy_configured_but_license_blocks_install_auth_headers(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    if (!defined('ZIPPIO_PLACES_PROXY_URL')) {
      define('ZIPPIO_PLACES_PROXY_URL', 'https://places-proxy.example.com');
    }

    require_once dirname(__DIR__).'/includes/integrations/places/class-places-proxy-config.php';

    zippio_test_configure_proxy_install_auth_expired();

    $config = new \Zippio_Places_Proxy_Config();
    $this->assertTrue($config->is_configured());

    $headers = \Zippio_Proxy_Install_Auth::build_request_headers('POST', '/autocomplete', '{}');

    $this->assertInstanceOf(\WP_Error::class, $headers);
    $this->assertSame('zippio_license_inactive', $headers->get_error_code());
  }
}
