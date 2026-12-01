<?php

declare(strict_types=1);

namespace Zippio\Tests;

use RuntimeException;
use Zippio_Places_Proxy;
use Zippio_Places_Proxy_Config;
use Zippio_Proxy_Install_Auth;

/**
 * @covers \Zippio_Places_Proxy
 */
final class PlacesProxyTest extends TestCase {
  private const PROXY_API_KEY = 'test-proxy-api-key-secret';

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }

    $this->ensure_proxy_classes_loaded();

    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_set_home_url('https://example.com');
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    zippio_test_reset_actions();
    zippio_test_reset_remote_post();
    zippio_test_reset_json_responses();
    zippio_test_reset_wp_die();

    $GLOBALS['zippio_test_verify_nonce'] = true;
    $_POST = [];
    $_REQUEST = [];
    $_SERVER['REMOTE_ADDR'] = '203.0.113.10';
  }

  protected function tearDown(): void {
    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_filters();
    zippio_test_reset_actions();
    zippio_test_reset_remote_post();
    zippio_test_reset_json_responses();
    zippio_test_reset_wp_die();
    unset($GLOBALS['zippio_test_verify_nonce'], $_POST, $_REQUEST, $_SERVER['REMOTE_ADDR']);

    parent::tearDown();
  }

  public function test_constructor_registers_ajax_actions_and_rate_limit_filter(): void {
    new Zippio_Places_Proxy($this->make_configured_config());

    $hooks = $GLOBALS['zippio_test_action_hooks'] ?? [];
    $filters = $GLOBALS['zippio_test_filters'] ?? [];

    $this->assertArrayHasKey('wp_ajax_zippio_places_autocomplete', $hooks);
    $this->assertArrayHasKey('wp_ajax_nopriv_zippio_places_autocomplete', $hooks);
    $this->assertArrayHasKey('wp_ajax_zippio_places_place_details', $hooks);
    $this->assertArrayHasKey('wp_ajax_nopriv_zippio_places_place_details', $hooks);
    $this->assertArrayHasKey('zippio_rate_limit', $filters);
  }

  public function test_handle_autocomplete_rejects_invalid_nonce(): void {
    $proxy = $this->init_proxy();
    $GLOBALS['zippio_test_verify_nonce'] = false;
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('wp_die called in unit test: Nonce verification failed');

    $proxy->handle_autocomplete();
  }

  public function test_handle_autocomplete_rejects_inactive_license(): void {
    zippio_test_set_option('zippio_places_settings', ['enabled' => true]);
    $proxy = new Zippio_Places_Proxy($this->make_configured_config());
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';

    $this->expect_json_error(
      static fn () => $proxy->handle_autocomplete(),
      403,
      \Zippio_License::get_premium_paused_message(),
    );
  }

  public function test_handle_autocomplete_rejects_when_places_disabled(): void {
    zippio_test_configure_active_license();
    zippio_test_set_option('zippio_places_settings', ['enabled' => false]);
    $proxy = new Zippio_Places_Proxy($this->make_configured_config());
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';

    $this->expect_json_error(
      static fn () => $proxy->handle_autocomplete(),
      403,
      'Address autocomplete is not enabled.',
    );
  }

  public function test_handle_autocomplete_returns_503_when_proxy_not_configured(): void {
    zippio_test_configure_active_license();
    zippio_test_set_option('zippio_places_settings', ['enabled' => true]);
    $proxy = new Zippio_Places_Proxy(new Zippio_Places_Proxy_Config());
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';

    $this->expect_json_error(
      static fn () => $proxy->handle_autocomplete(),
      503,
      'Address autocomplete is not available yet.',
    );
  }

  public function test_handle_autocomplete_blocks_excess_requests(): void {
    $proxy = $this->init_proxy($this->make_configured_config(max_requests: 2));
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';
    zippio_test_set_remote_post_response(['predictions' => []]);

    for ($attempt = 1; $attempt <= 2; $attempt++) {
      try {
        $proxy->handle_autocomplete();
        $this->fail('Expected wp_send_json_success on attempt '.$attempt);
      } catch (RuntimeException $exception) {
        $this->assertSame('wp_send_json_success called in unit test', $exception->getMessage());
      }

      zippio_test_reset_json_responses();
    }

    $this->expect_json_error(
      static fn () => $proxy->handle_autocomplete(),
      429,
      'Too many submissions. Please try again later.',
    );
  }

  public function test_handle_autocomplete_forwards_proxy_error_message_and_status(): void {
    $proxy = $this->init_proxy();
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';

    zippio_test_set_remote_post_response(['message' => 'Google API is not configured']);
    zippio_test_set_remote_post_status_code(503);

    $this->expect_json_error(
      static fn () => $proxy->handle_autocomplete(),
      503,
      'Google API is not configured',
    );
  }

  public function test_handle_autocomplete_forwards_request_to_proxy(): void {
    $proxy = $this->init_proxy();
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
    ]);

    zippio_test_set_remote_post_response([
      'predictions' => [
        ['description' => '123 Main St, Sydney NSW, Australia'],
      ],
    ]);

    try {
      $proxy->handle_autocomplete();
      $this->fail('Expected wp_send_json_success');
    } catch (RuntimeException $exception) {
      $this->assertSame('wp_send_json_success called in unit test', $exception->getMessage());
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);
    $this->assertSame(
      [['description' => '123 Main St, Sydney NSW, Australia']],
      $response['data']['predictions'] ?? null,
    );

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame('https://places-proxy.example.com/autocomplete', $request['url']);
    $this->assertArrayNotHasKey('Authorization', $request['args']['headers'] ?? []);
    $this->assertSame('application/json', $request['args']['headers']['Content-Type'] ?? null);
    $this->assertSame('9001', $request['args']['headers']['X-Zippio-Product-Id'] ?? null);
    $this->assertSame('12345', $request['args']['headers']['X-Zippio-Install-Id'] ?? null);
    $this->assertNotEmpty($request['args']['headers']['X-Zippio-Signature'] ?? null);

    $body = json_decode((string) ($request['args']['body'] ?? ''), true);
    $this->assertSame('123 Main St', $body['input'] ?? null);
    $this->assertSame('AU', $body['country'] ?? null);
  }

  public function test_handle_autocomplete_forwards_session_token_to_proxy_json(): void {
    $proxy = $this->init_proxy();
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';
    $_POST['session_token'] = '550e8400-e29b-41d4-a716-446655440000';

    zippio_test_set_remote_post_response(['predictions' => []]);

    try {
      $proxy->handle_autocomplete();
      $this->fail('Expected wp_send_json_success');
    } catch (RuntimeException $exception) {
      $this->assertSame('wp_send_json_success called in unit test', $exception->getMessage());
    }

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);

    $body = json_decode((string) ($request['args']['body'] ?? ''), true);
    $this->assertSame('550e8400-e29b-41d4-a716-446655440000', $body['sessionToken'] ?? null);
  }

  public function test_handle_autocomplete_sanitizes_session_token(): void {
    $proxy = $this->init_proxy();
    $this->seed_valid_nonce();
    $_POST['input'] = '123 Main St';
    $_POST['session_token'] = '550e8400-e29b-41d4-a716-446655440000!@#$%/\\';

    zippio_test_set_remote_post_response(['predictions' => []]);

    try {
      $proxy->handle_autocomplete();
      $this->fail('Expected wp_send_json_success');
    } catch (RuntimeException) {
      // expected
    }

    $request = zippio_test_get_last_remote_post();
    $body = json_decode((string) ($request['args']['body'] ?? ''), true);
    $this->assertSame('550e8400-e29b-41d4-a716-446655440000', $body['sessionToken'] ?? null);
  }

  public function test_handle_place_details_forwards_session_token_to_proxy_json(): void {
    $proxy = $this->init_proxy();
    $this->seed_valid_nonce();
    $_POST['place_id'] = 'ChIJN1t_tDeuEmsRUsoyG83frY4';
    $_POST['session_token'] = '660e8400-e29b-41d4-a716-446655440001';

    zippio_test_set_remote_post_response(['result' => ['place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4']]);

    try {
      $proxy->handle_place_details();
      $this->fail('Expected wp_send_json_success');
    } catch (RuntimeException) {
      // expected
    }

    $request = zippio_test_get_last_remote_post();
    $body = json_decode((string) ($request['args']['body'] ?? ''), true);
    $this->assertSame('660e8400-e29b-41d4-a716-446655440001', $body['sessionToken'] ?? null);
    $this->assertArrayNotHasKey('Authorization', $request['args']['headers'] ?? []);
  }

  public function test_handle_place_details_strips_api_key_from_proxy_response(): void {
    $proxy = $this->init_proxy();
    $this->seed_valid_nonce();
    $_POST['place_id'] = 'ChIJN1t_tDeuEmsRUsoyG83frY4';

    zippio_test_set_remote_post_response([
      'result' => [
        'place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4',
        'formatted_address' => '123 Main St',
        'note' => 'token: '.self::PROXY_API_KEY,
      ],
      'api_key' => self::PROXY_API_KEY,
      'proxy_api_key' => self::PROXY_API_KEY,
    ]);

    try {
      $proxy->handle_place_details();
      $this->fail('Expected wp_send_json_success');
    } catch (RuntimeException $exception) {
      $this->assertSame('wp_send_json_success called in unit test', $exception->getMessage());
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertTrue($response['success']);

    $data = $response['data'];
    $this->assertIsArray($data);
    $this->assertArrayNotHasKey('api_key', $data);
    $this->assertArrayNotHasKey('proxy_api_key', $data);
    $this->assertSame('', $data['result']['note'] ?? null);

    $encoded = wp_json_encode($data);
    $this->assertIsString($encoded);
    $this->assertStringNotContainsString(self::PROXY_API_KEY, $encoded);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame('https://places-proxy.example.com/place-details', $request['url']);
    $this->assertArrayNotHasKey('Authorization', $request['args']['headers'] ?? []);
    $this->assertNotEmpty($request['args']['headers']['X-Zippio-Signature'] ?? null);
  }

  private function ensure_proxy_classes_loaded(): void {
    if (class_exists(Zippio_Places_Proxy::class, false)) {
      return;
    }

    require_once dirname(__DIR__).'/includes/integrations/places/class-places-proxy-config.php';
    require_once dirname(__DIR__).'/includes/integrations/places/class-places-proxy.php';
  }

  private function make_configured_config(int $max_requests = 30): Zippio_Places_Proxy_Config {
    $proxy_api_key = self::PROXY_API_KEY;

    return new class($proxy_api_key, $max_requests) extends Zippio_Places_Proxy_Config {
      public function __construct(
        private string $proxy_api_key,
        private int $max_requests,
      ) {
      }

      public function get_proxy_base_url(): string {
        return 'https://places-proxy.example.com';
      }

      public function is_configured(): bool {
        return true;
      }

      public function get_rate_limit_max_requests(): int {
        return $this->max_requests;
      }
    };
  }

  private function init_proxy(?Zippio_Places_Proxy_Config $config = null): Zippio_Places_Proxy {
    zippio_test_configure_active_license();
    zippio_test_set_option('zippio_places_settings', ['enabled' => true]);

    return new Zippio_Places_Proxy($config ?? $this->make_configured_config());
  }

  private function seed_valid_nonce(): void {
    $_POST['nonce'] = 'valid-nonce';
    $_REQUEST['nonce'] = 'valid-nonce';
  }

  /**
   * @param callable(): void $callback
   */
  private function expect_json_error(callable $callback, int $expected_status, ?string $expected_message = null): void {
    try {
      $callback();
      $this->fail('Expected wp_send_json_error to be called.');
    } catch (RuntimeException $exception) {
      $this->assertSame('wp_send_json_error called in unit test', $exception->getMessage());
    }

    $response = zippio_test_get_last_json_response();
    $this->assertNotNull($response);
    $this->assertFalse($response['success']);
    $this->assertSame($expected_status, $response['status_code']);

    if ($expected_message !== null) {
      $this->assertIsArray($response['data']);
      $this->assertSame($expected_message, $response['data']['message'] ?? null);
    }
  }
}
