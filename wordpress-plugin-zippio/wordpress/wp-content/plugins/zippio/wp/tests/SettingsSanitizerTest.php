<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Settings_Sanitizer;

/**
 * @covers \Zippio_Settings_Sanitizer
 */
final class SettingsSanitizerTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    \Zippio_License::invalidate_cache();
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_reset_settings_errors();
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_reset_settings_errors();
    parent::tearDown();
  }

  public function test_sanitize_email_settings_returns_empty_array_for_non_array_input(): void {
    $this->assertSame([], Zippio_Settings_Sanitizer::sanitize_email_settings('invalid'));
  }

  public function test_sanitize_email_settings_normalizes_multi_address_to_list(): void {
    $result = Zippio_Settings_Sanitizer::sanitize_email_settings([
      'to' => 'b@example.com , a@example.com, b@example.com',
    ]);

    $this->assertSame('b@example.com, a@example.com', $result['to']);
  }

  public function test_sanitize_email_settings_preserves_existing_to_when_list_has_invalid_segment(): void {
    zippio_test_set_option('zippio_email_settings', [
      'to' => 'kept@example.com',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_email_settings([
      'to' => 'valid@example.com, not-valid',
    ]);

    $this->assertSame('kept@example.com', $result['to']);
    $errors = zippio_test_get_settings_errors();
    $this->assertCount(1, $errors);
    $this->assertSame('zippio_invalid_recipient_to', $errors[0]['code']);
  }

  public function test_sanitize_email_settings_sanitizes_addresses_and_boolean_flags(): void {
    $result = Zippio_Settings_Sanitizer::sanitize_email_settings([
      'from' => ' sender@example.com ',
      'fromName' => '<script>Sender</script>',
      'to' => 'admin@example.com',
      'use_smtp' => '1',
      'smtp_encryption' => 'tls',
      'smtp_port' => '587',
    ]);

    $this->assertSame('sender@example.com', $result['from']);
    $this->assertSame('Sender', $result['fromName']);
    $this->assertSame('admin@example.com', $result['to']);
    $this->assertTrue($result['use_smtp']);
    $this->assertSame('tls', $result['smtp_encryption']);
    $this->assertSame(587, $result['smtp_port']);
  }

  public function test_sanitize_email_settings_defaults_invalid_smtp_port_and_encryption(): void {
    $result = Zippio_Settings_Sanitizer::sanitize_email_settings([
      'smtp_port' => 0,
      'smtp_encryption' => 'invalid',
      'use_smtp' => true,
    ]);

    $this->assertSame(465, $result['smtp_port']);
    $this->assertSame('ssl', $result['smtp_encryption']);
    $this->assertSame('', $result['smtp_host']);
    $this->assertSame('', $result['smtp_username']);
  }

  public function test_sanitize_email_settings_preserves_existing_smtp_password_when_blank(): void {
    zippio_test_set_option('zippio_email_settings', [
      'smtp_password' => 'v2:existing',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_email_settings([
      'smtp_password' => '',
    ]);

    $this->assertSame('v2:existing', $result['smtp_password']);
  }

  public function test_sanitize_servicem8_settings_preserves_existing_when_license_gated(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => 'v2:stored-key',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_servicem8_settings([
      'api_key' => 'new-key',
    ]);

    $this->assertSame('v2:stored-key', $result['api_key']);
  }

  public function test_sanitize_servicem8_settings_ignores_form_input_with_active_license(): void {
    zippio_test_configure_active_license();
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => 'v2:stored-key',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_servicem8_settings([
      'api_key' => 'fresh-key',
    ]);

    $this->assertSame('v2:stored-key', $result['api_key']);
  }

  public function test_sanitize_servicem8_settings_returns_empty_array_when_option_missing(): void {
    $this->assertSame([], Zippio_Settings_Sanitizer::sanitize_servicem8_settings([]));
  }

  public function test_sanitize_places_settings_sanitizes_country_code(): void {
    zippio_test_configure_active_license();

    $result = Zippio_Settings_Sanitizer::sanitize_places_settings([
      'enabled' => true,
      'country' => 'nz',
    ]);

    $this->assertTrue($result['enabled']);
    $this->assertSame('NZ', $result['country']);
    $this->assertArrayNotHasKey('api_key', $result);
  }

  public function test_sanitize_places_settings_rejects_invalid_country_code(): void {
    zippio_test_configure_active_license();

    $result = Zippio_Settings_Sanitizer::sanitize_places_settings([
      'country' => 'new-zealand',
    ]);

    $this->assertSame('', $result['country']);
  }

  public function test_sanitize_google_recaptcha_settings_preserves_keys_for_non_array_input(): void {
    zippio_test_set_option('zippio_google_recaptcha_settings', [
      'enabled' => true,
      'public_key' => 'site-key',
      'secret_key' => 'v2:stored',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_google_recaptcha_settings('bad');

    $this->assertFalse($result['enabled']);
    $this->assertSame('site-key', $result['public_key']);
    $this->assertSame('v2:stored', $result['secret_key']);
  }

  public function test_sanitize_email_settings_accepts_changes_with_expired_license(): void {
    zippio_test_configure_expired_license();

    $result = Zippio_Settings_Sanitizer::sanitize_email_settings([
      'from' => 'sender@example.com',
      'to' => 'admin@example.com',
      'use_smtp' => '1',
    ]);

    $this->assertSame('sender@example.com', $result['from']);
    $this->assertSame('admin@example.com', $result['to']);
    $this->assertTrue($result['use_smtp']);
    $this->assertTrue(\Zippio_License::can_configure_email_settings());
    $this->assertFalse(\Zippio_License::is_subscription_active());
  }

  public function test_sanitize_servicem8_settings_preserves_existing_key_when_expired_license(): void {
    zippio_test_configure_expired_license();
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => 'v2:stored-key',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_servicem8_settings([
      'api_key' => 'new-key',
    ]);

    $this->assertSame('v2:stored-key', $result['api_key']);
    $this->assertFalse(\Zippio_License::can_use_servicem8());
  }

  public function test_sanitize_places_settings_gated_when_expired_license(): void {
    zippio_test_configure_expired_license();
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'US',
    ]);

    $result = Zippio_Settings_Sanitizer::sanitize_places_settings([
      'enabled' => true,
      'country' => 'nz',
    ]);

    $this->assertFalse($result['enabled']);
    $this->assertSame('US', $result['country']);
    $this->assertArrayNotHasKey('api_key', $result);
    $this->assertFalse(\Zippio_License::can_use_places());
  }
}
