<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Proxy_Install_Auth;
use Zippio_ServiceM8_OAuth_Tokens;
use Zippio_ServiceM8_Token_Refresher;
use WP_Error;

/**
 * @covers \Zippio_ServiceM8_Token_Refresher
 */
final class ServiceM8TokenRefresherTest extends TestCase {
  private Zippio_ServiceM8_OAuth_Tokens $tokens;

  private Zippio_ServiceM8_Token_Refresher $refresher;

  protected function setUp(): void {
    parent::setUp();

    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_fs_stub();
    Zippio_Proxy_Install_Auth::reset_test_state();

    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    zippio_test_set_home_url('https://crm.example.com');
    zippio_test_configure_proxy_install_auth('https://crm.example.com');

    $this->tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $this->refresher = new Zippio_ServiceM8_Token_Refresher(new ServiceM8TokenRefresherTestProxyConfig(), $this->tokens);
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_remote_post();
    zippio_test_reset_fs_stub();
    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_set_home_url('https://example.com');
    parent::tearDown();
  }

  public function test_refresh_if_needed_skips_when_token_is_fresh(): void {
    $this->store_connected_tokens(time() + 3600);

    $this->assertTrue($this->refresher->refresh_if_needed());
    $this->assertSame([], zippio_test_get_remote_post_calls());
  }

  public function test_refresh_if_needed_exchanges_refresh_token_within_skew_window(): void {
    $this->store_connected_tokens(time() + 200);

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'rotated-access',
        'refresh_token' => 'rotated-refresh',
        'expires_in' => 3600,
        'scope' => 'read_staff read_jobs',
      ],
    ]);

    $this->assertTrue($this->refresher->refresh_if_needed());

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame('https://proxy.test/oauth/refresh', $request['url']);
    $this->assertArrayNotHasKey('Authorization', $request['args']['headers']);
    $this->assertNotEmpty($request['args']['headers']['X-Zippio-Signature'] ?? null);
    $this->assertSame('{"refresh_token":"stored-refresh"}', $request['args']['body']);

    $this->assertSame('rotated-access', $this->tokens->get_access_token());
    $this->assertSame('rotated-refresh', $this->tokens->get_refresh_token());
    $this->assertFalse($this->tokens->is_expired(300));
  }

  public function test_refresh_tokens_rotates_both_tokens_and_reschedules_cron(): void {
    $expires_at = time() + 120;
    $this->store_connected_tokens($expires_at);

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'new-access',
        'refresh_token' => 'new-refresh',
        'expires_in' => 3600,
        'scope' => 'read_staff',
      ],
    ]);

    $this->assertTrue($this->refresher->refresh_tokens());
    $this->assertSame('new-access', $this->tokens->get_access_token());
    $this->assertSame('new-refresh', $this->tokens->get_refresh_token());

    $events = zippio_test_get_scheduled_events();
    $this->assertCount(1, $events);
    $this->assertSame(Zippio_ServiceM8_Token_Refresher::CRON_HOOK, $events[0]['hook']);
    $this->assertFalse($events[0]['recurring'] ?? true);
    $this->assertGreaterThanOrEqual(time() + 3600 - 300 - 5, $events[0]['timestamp']);
    $this->assertLessThanOrEqual(time() + 3600 - 300 + 5, $events[0]['timestamp']);
  }

  public function test_refresh_failure_marks_disconnected_and_unschedules_cron(): void {
    $this->store_connected_tokens(time() + 120);
    Zippio_ServiceM8_Token_Refresher::schedule_next_refresh();

    zippio_test_set_remote_post_status_code(401);

    $this->assertFalse($this->refresher->refresh_tokens());
    $this->assertFalse($this->tokens->is_connected());

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);
    $this->assertSame('disconnected', $stored['status']);
    $this->assertSame('refresh_failed', $stored['last_error']);
    $this->assertSame([], zippio_test_get_scheduled_events());
  }

  public function test_refresh_failure_maps_invalid_grant_reason(): void {
    $this->store_connected_tokens(time() + 120);

    zippio_test_set_remote_post_response([
      'error' => 'invalid_grant',
      'error_description' => 'Token has been revoked',
    ]);
    zippio_test_set_remote_post_status_code(400);

    $this->assertFalse($this->refresher->refresh_tokens());

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);
    $this->assertSame('invalid_grant', $stored['last_error']);
    $this->assertTrue($this->tokens->needs_reconnect_notice());
  }

  public function test_concurrent_refresh_attempts_do_not_corrupt_tokens(): void {
    $this->store_connected_tokens(time() + 120);
    set_transient(Zippio_ServiceM8_Token_Refresher::LOCK_TRANSIENT, '1', 30);

    $this->assertTrue($this->refresher->refresh_tokens());
    $this->assertSame([], zippio_test_get_remote_post_calls());
    $this->assertSame('stored-access', $this->tokens->get_access_token());
    $this->assertSame('stored-refresh', $this->tokens->get_refresh_token());
    $this->assertTrue($this->tokens->is_connected());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_handle_cron_leaves_tokens_connected_when_app_not_configured(): void {
    $this->store_connected_tokens(time() + 180);

    Zippio_ServiceM8_Token_Refresher::handle_cron();

    $this->assertSame('stored-access', $this->tokens->get_access_token());
    $this->assertTrue($this->tokens->is_connected());
    $this->assertSame([], zippio_test_get_remote_post_calls());
  }

  public function test_handle_cron_unschedules_when_disconnected(): void {
    wp_schedule_event(
      time(),
      Zippio_ServiceM8_Token_Refresher::FALLBACK_CRON_RECURRENCE,
      Zippio_ServiceM8_Token_Refresher::CRON_HOOK,
    );

    Zippio_ServiceM8_Token_Refresher::handle_cron();

    $this->assertSame([], zippio_test_get_scheduled_events());
  }

  public function test_schedule_next_refresh_falls_back_to_recurring_when_single_event_fails(): void {
    $this->store_connected_tokens(time() + 3600);

    add_filter(
      'zippio_test_schedule_single_event_result',
      static fn (): bool => false,
    );

    Zippio_ServiceM8_Token_Refresher::schedule_next_refresh();

    $events = zippio_test_get_scheduled_events();
    $this->assertCount(1, $events);
    $this->assertSame(Zippio_ServiceM8_Token_Refresher::CRON_HOOK, $events[0]['hook']);
    $this->assertSame(Zippio_ServiceM8_Token_Refresher::FALLBACK_CRON_RECURRENCE, $events[0]['recurrence']);
  }

  public function test_get_valid_access_token_refreshes_before_returning_token(): void {
    $this->store_connected_tokens(time() + 120);

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'inline-access',
        'refresh_token' => 'inline-refresh',
        'expires_in' => 3600,
        'scope' => 'read_staff',
      ],
    ]);

    $this->assertSame('inline-access', $this->refresher->get_valid_access_token());
  }

  public function test_refresh_tokens_returns_false_on_wp_error(): void {
    $this->store_connected_tokens(time() + 120);
    zippio_test_set_remote_post_error(new WP_Error('http_request_failed', 'failed'));

    $this->assertFalse($this->refresher->refresh_tokens());
    $this->assertFalse($this->tokens->is_connected());
  }

  public function test_refresh_tokens_reconnects_after_transient_refresh_failure(): void {
    $this->store_connected_tokens(time() + 120);
    $this->tokens->mark_disconnected('refresh_failed');

    zippio_test_set_remote_post_response([
      'data' => [
        'access_token' => 'recovered-access',
        'refresh_token' => 'recovered-refresh',
        'expires_in' => 3600,
        'scope' => 'read_staff',
      ],
    ]);

    $this->assertTrue($this->refresher->refresh_tokens());
    $this->assertTrue($this->tokens->is_connected());
    $this->assertSame('recovered-access', $this->tokens->get_access_token());
  }

  public function test_zippio_schedule_servicem8_token_refresh_cron_schedules_when_connected(): void {
    $this->store_connected_tokens(time() + 3600);

    zippio_schedule_servicem8_token_refresh_cron();

    $events = zippio_test_get_scheduled_events();
    $this->assertCount(1, $events);
    $this->assertSame(Zippio_ServiceM8_Token_Refresher::CRON_HOOK, $events[0]['hook']);
  }

  private function store_connected_tokens(int $expires_at): void {
    $this->tokens->store_tokens([
      'access_token' => 'stored-access',
      'refresh_token' => 'stored-refresh',
      'expires_at' => $expires_at,
      'scope' => 'read_staff',
    ]);
  }
}

final class ServiceM8TokenRefresherTestProxyConfig extends \Zippio_ServiceM8_OAuth_Proxy_Config {
  public function is_configured(): bool {
    return true;
  }

  public function get_proxy_base_url(): string {
    return 'https://proxy.test';
  }
}
