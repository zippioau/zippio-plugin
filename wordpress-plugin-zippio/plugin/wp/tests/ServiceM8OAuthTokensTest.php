<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_OAuth_Tokens;

/**
 * @covers \Zippio_ServiceM8_OAuth_Tokens
 */
final class ServiceM8OAuthTokensTest extends TestCase {
  private Zippio_ServiceM8_OAuth_Tokens $tokens;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
    $this->tokens = new Zippio_ServiceM8_OAuth_Tokens();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    parent::tearDown();
  }

  public function test_store_tokens_persists_encrypted_values(): void {
    $expires_at = time() + 3600;

    $this->assertTrue($this->tokens->store_tokens([
      'access_token' => 'access-token-plain',
      'refresh_token' => 'refresh-token-plain',
      'expires_at' => $expires_at,
      'scope' => 'read_staff read_jobs',
    ]));

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertIsArray($stored);
    $this->assertStringStartsWith('v2:', (string) ($stored['access_token'] ?? ''));
    $this->assertStringStartsWith('v2:', (string) ($stored['refresh_token'] ?? ''));
    $this->assertTrue(\Zippio_Secrets::is_encrypted((string) $stored['access_token']));
    $this->assertTrue(\Zippio_Secrets::is_encrypted((string) $stored['refresh_token']));
    $this->assertStringNotContainsString('access-token-plain', (string) wp_json_encode($stored));
    $this->assertStringNotContainsString('refresh-token-plain', (string) wp_json_encode($stored));
    $this->assertSame($expires_at, $stored['expires_at']);
    $this->assertSame('read_staff read_jobs', $stored['scope']);
    $this->assertSame('connected', $stored['status']);
    $this->assertSame('', $stored['last_error']);
    $this->assertIsInt($stored['connected_at']);
  }

  public function test_get_tokens_decrypt_round_trip(): void {
    $this->tokens->store_tokens([
      'access_token' => 'my-access-token',
      'refresh_token' => 'my-refresh-token',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);

    $this->assertSame('my-access-token', $this->tokens->get_access_token());
    $this->assertSame('my-refresh-token', $this->tokens->get_refresh_token());
  }

  public function test_get_tokens_return_empty_when_not_stored(): void {
    $this->assertSame('', $this->tokens->get_access_token());
    $this->assertSame('', $this->tokens->get_refresh_token());
  }

  public function test_store_tokens_returns_false_for_invalid_payload(): void {
    $this->assertFalse($this->tokens->store_tokens([
      'access_token' => '',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]));
    $this->assertFalse($this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => '',
      'expires_at' => time() + 3600,
    ]));
    $this->assertFalse($this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => 0,
    ]));
    $this->assertFalse(isset($GLOBALS['zippio_test_options'][Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY]));
  }

  public function test_is_connected_requires_connected_status_and_refresh_token(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $this->assertTrue($this->tokens->is_connected());

    $this->tokens->mark_disconnected('refresh_failed');

    $this->assertFalse($this->tokens->is_connected());
  }

  public function test_is_connected_is_false_when_refresh_token_missing(): void {
    zippio_test_set_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, [
      'access_token' => \Zippio_Secrets::encrypt('access'),
      'refresh_token' => '',
      'expires_at' => time() + 3600,
      'scope' => '',
      'connected_at' => time(),
      'status' => 'connected',
      'last_error' => '',
    ]);

    $this->assertFalse($this->tokens->is_connected());
  }

  public function test_is_expired_returns_true_within_skew_window(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 200,
    ]);

    $this->assertTrue($this->tokens->is_expired(300));
  }

  public function test_is_expired_returns_false_when_outside_skew_window(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $this->assertFalse($this->tokens->is_expired(300));
  }

  public function test_is_expired_returns_true_when_expires_at_missing(): void {
    zippio_test_set_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, [
      'access_token' => \Zippio_Secrets::encrypt('access'),
      'refresh_token' => \Zippio_Secrets::encrypt('refresh'),
      'status' => 'connected',
    ]);

    $this->assertTrue($this->tokens->is_expired());
  }

  public function test_is_expired_respects_custom_skew(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 600,
    ]);

    $this->assertTrue($this->tokens->is_expired(700));
    $this->assertFalse($this->tokens->is_expired(100));
  }

  public function test_is_expired_returns_true_when_already_past_expiry(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() - 60,
    ]);

    $this->assertTrue($this->tokens->is_expired());
    $this->assertTrue($this->tokens->is_expired(0));
  }

  public function test_is_expired_uses_default_skew_of_300_seconds(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 200,
    ]);

    $this->assertTrue($this->tokens->is_expired());
  }

  public function test_is_expired_clamps_negative_skew_to_zero(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 120,
    ]);

    $this->assertFalse($this->tokens->is_expired(-50));
  }

  public function test_option_key_matches_servicem8_oauth_option(): void {
    $this->assertSame('zippio_servicem8_oauth', Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY);
  }

  public function test_is_connected_is_false_when_not_stored(): void {
    $this->assertFalse($this->tokens->is_connected());
  }

  public function test_is_connected_is_false_when_status_disconnected(): void {
    zippio_test_set_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, [
      'access_token' => \Zippio_Secrets::encrypt('access'),
      'refresh_token' => \Zippio_Secrets::encrypt('refresh'),
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
      'connected_at' => time(),
      'status' => 'disconnected',
      'last_error' => 'revoked',
    ]);

    $this->assertFalse($this->tokens->is_connected());
  }

  public function test_mark_disconnected_sets_status_and_sanitized_error(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $this->assertTrue($this->tokens->mark_disconnected('refresh_failed'));

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame('disconnected', $stored['status']);
    $this->assertSame('refresh_failed', $stored['last_error']);
    $this->assertSame('access', $this->tokens->get_access_token());
    $this->assertSame('refresh', $this->tokens->get_refresh_token());
  }

  public function test_mark_disconnected_sanitizes_unsafe_error_codes(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $this->assertTrue($this->tokens->mark_disconnected('Refresh Failed!'));

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame('refreshfailed', $stored['last_error']);
  }

  public function test_mark_disconnected_empty_reason_defaults_to_unknown(): void {
    $this->assertTrue($this->tokens->mark_disconnected(''));

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame('unknown', $stored['last_error']);
  }

  public function test_mark_disconnected_on_empty_storage_creates_disconnected_record(): void {
    $this->assertTrue($this->tokens->mark_disconnected('revoked'));

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame('disconnected', $stored['status']);
    $this->assertSame('revoked', $stored['last_error']);
  }

  public function test_needs_reconnect_notice_when_disconnected_with_error(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);
    $this->tokens->mark_disconnected('refresh_failed');

    $this->assertTrue($this->tokens->needs_reconnect_notice());
    $this->assertSame('refresh_failed', $this->tokens->get_last_error());
  }

  public function test_needs_reconnect_notice_false_when_never_connected(): void {
    $this->assertFalse($this->tokens->needs_reconnect_notice());
  }

  public function test_store_tokens_sets_connected_at_on_first_connect(): void {
    $before = time();

    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertIsInt($stored['connected_at']);
    $this->assertGreaterThanOrEqual($before, $stored['connected_at']);
    $this->assertLessThanOrEqual(time(), $stored['connected_at']);
  }

  public function test_store_tokens_recovers_from_disconnect_state(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $this->tokens->mark_disconnected('revoked');

    $this->assertTrue($this->tokens->store_tokens([
      'access_token' => 'new-access',
      'refresh_token' => 'new-refresh',
      'expires_at' => time() + 3600,
    ]));

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame('connected', $stored['status']);
    $this->assertSame('', $stored['last_error']);
    $this->assertTrue($this->tokens->is_connected());
    $this->assertSame('new-access', $this->tokens->get_access_token());
  }

  public function test_store_tokens_sanitizes_scope(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff<script>alert(1)</script>',
    ]);

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame('read_staffalert(1)', $stored['scope']);
  }

  public function test_store_tokens_rejects_missing_keys_and_negative_expiry(): void {
    $this->assertFalse($this->tokens->store_tokens([]));
    $this->assertFalse($this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => -1,
    ]));
    $this->assertFalse(isset($GLOBALS['zippio_test_options'][Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY]));
  }

  public function test_get_tokens_returns_empty_for_corrupted_encrypted_value(): void {
    $encrypted = \Zippio_Secrets::encrypt('access-token');
    $tampered = substr($encrypted, 0, -1).'x';

    zippio_test_set_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, [
      'access_token' => $tampered,
      'refresh_token' => \Zippio_Secrets::encrypt('refresh-token'),
      'expires_at' => time() + 3600,
      'status' => 'connected',
    ]);

    $this->assertSame('', $this->tokens->get_access_token());
    $this->assertSame('refresh-token', $this->tokens->get_refresh_token());
  }

  public function test_get_tokens_returns_empty_when_option_is_not_array(): void {
    zippio_test_set_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, 'not-an-array');

    $this->assertSame('', $this->tokens->get_access_token());
    $this->assertSame('', $this->tokens->get_refresh_token());
    $this->assertFalse($this->tokens->is_connected());
    $this->assertTrue($this->tokens->is_expired());
  }

  public function test_store_tokens_preserves_connected_at_on_refresh(): void {
    $connected_at = time() - 86400;

    zippio_test_set_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, [
      'access_token' => \Zippio_Secrets::encrypt('old-access'),
      'refresh_token' => \Zippio_Secrets::encrypt('old-refresh'),
      'expires_at' => time() + 60,
      'scope' => 'read_staff',
      'connected_at' => $connected_at,
      'status' => 'connected',
      'last_error' => '',
    ]);

    $this->tokens->store_tokens([
      'access_token' => 'new-access',
      'refresh_token' => 'new-refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff read_jobs',
    ]);

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);

    $this->assertSame($connected_at, $stored['connected_at']);
    $this->assertSame('new-access', $this->tokens->get_access_token());
    $this->assertSame('new-refresh', $this->tokens->get_refresh_token());
    $this->assertSame('connected', $stored['status']);
    $this->assertSame('', $stored['last_error']);
  }

  public function test_clear_removes_all_oauth_data(): void {
    $this->tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
    ]);

    $this->assertTrue($this->tokens->clear());
    $this->assertFalse(isset($GLOBALS['zippio_test_options'][Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY]));
    $this->assertSame('', $this->tokens->get_access_token());
    $this->assertFalse($this->tokens->is_connected());
  }

  public function test_clear_succeeds_when_option_missing(): void {
    $this->assertTrue($this->tokens->clear());
    $this->assertFalse(isset($GLOBALS['zippio_test_options'][Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY]));
  }
}
