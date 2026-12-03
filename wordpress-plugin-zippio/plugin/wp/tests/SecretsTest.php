<?php

declare(strict_types=1);

namespace Zippio\Tests;

final class SecretsTest extends TestCase {
  public function test_encrypt_decrypt_round_trip(): void {
    $plaintext = 'smtp-password-123!@#';

    $encrypted = \Zippio_Secrets::encrypt($plaintext);

    $this->assertNotSame($plaintext, $encrypted);
    $this->assertStringStartsWith('v2:', $encrypted);
    $this->assertTrue(\Zippio_Secrets::is_encrypted($encrypted));
    $this->assertSame($plaintext, \Zippio_Secrets::decrypt($encrypted));
  }

  public function test_is_encrypted_returns_false_for_plaintext(): void {
    $this->assertFalse(\Zippio_Secrets::is_encrypted('plain-api-key'));
    $this->assertFalse(\Zippio_Secrets::is_encrypted(''));
  }

  public function test_is_encrypted_detects_v2_prefix_only(): void {
    $this->assertFalse(\Zippio_Secrets::is_encrypted('enc:'.base64_encode('legacy-payload')));
    $this->assertTrue(\Zippio_Secrets::is_encrypted('v2:'.base64_encode('gcm-payload')));
  }

  public function test_decrypt_returns_legacy_plaintext_unchanged(): void {
    $legacy = 'legacy-servicem8-key';

    $this->assertSame($legacy, \Zippio_Secrets::decrypt($legacy));
  }

  public function test_decrypt_enc_prefix_returns_empty_and_is_not_encrypted(): void {
    $legacy_encrypted = 'enc:'.base64_encode('iv-and-ciphertext');

    $this->assertFalse(\Zippio_Secrets::is_encrypted($legacy_encrypted));
    $this->assertSame('', \Zippio_Secrets::decrypt($legacy_encrypted));
    $this->assertSame('', \Zippio_Secrets::encrypt($legacy_encrypted));
  }

  public function test_decrypt_failure_returns_empty_string(): void {
    $encrypted = \Zippio_Secrets::encrypt('secret-value');
    $tampered = substr($encrypted, 0, -4).'XXXX';

    $this->assertSame('', \Zippio_Secrets::decrypt($tampered));
  }

  public function test_decrypt_invalid_legacy_payload_returns_empty_string(): void {
    $this->assertSame('', \Zippio_Secrets::decrypt('enc:not-valid-base64!!!'));
    $this->assertSame('', \Zippio_Secrets::decrypt('enc:'.base64_encode('short')));
  }

  public function test_encrypt_empty_string_returns_empty(): void {
    $this->assertSame('', \Zippio_Secrets::encrypt(''));
    $this->assertSame('', \Zippio_Secrets::decrypt(''));
  }

  public function test_encrypt_does_not_double_encrypt(): void {
    $plaintext = 'recaptcha-secret-key';
    $encrypted_once = \Zippio_Secrets::encrypt($plaintext);
    $encrypted_twice = \Zippio_Secrets::encrypt($encrypted_once);

    $this->assertSame($encrypted_once, $encrypted_twice);
    $this->assertSame($plaintext, \Zippio_Secrets::decrypt($encrypted_twice));
  }

  public function test_encrypt_plaintext_with_enc_prefix_returns_empty(): void {
    $plaintext = 'enc:fake-secret';

    $this->assertSame('', \Zippio_Secrets::encrypt($plaintext));
    $this->assertSame('', \Zippio_Secrets::decrypt($plaintext));
  }

  public function test_encrypt_plaintext_with_v2_prefix_is_not_passthrough(): void {
    $plaintext = 'v2:not-a-real-envelope';

    $encrypted = \Zippio_Secrets::encrypt($plaintext);

    $this->assertStringStartsWith('v2:', $encrypted);
    $this->assertNotSame($plaintext, $encrypted);
    $this->assertSame($plaintext, \Zippio_Secrets::decrypt($encrypted));
  }

  public function test_settings_sanitizer_encrypts_secrets_on_save(): void {
    $license = new \Zippio_Test_Freemius_License_Stub();
    $license->expired = false;
    $license->expiration = '2027-06-15';

    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = true;
    $stub->paying = true;
    $stub->active_valid_license = true;
    $stub->can_use_premium = true;
    $stub->license = $license;
    zippio_test_set_fs_stub($stub);

    $email = \Zippio_Settings_Sanitizer::sanitize_email_settings([
      'smtp_password' => 'mail-pass',
    ]);
    $servicem8 = \Zippio_Settings_Sanitizer::sanitize_servicem8_settings([
      'api_key' => 'sm8-key',
    ]);
    $places = \Zippio_Settings_Sanitizer::sanitize_places_settings([
      'enabled' => true,
      'country' => 'AU',
    ]);
    $recaptcha = \Zippio_Settings_Sanitizer::sanitize_google_recaptcha_settings([
      'secret_key' => 'recaptcha-secret',
    ]);

    $this->assertTrue(\Zippio_Secrets::is_encrypted($email['smtp_password']));
    $this->assertSame([], $servicem8);
    $this->assertTrue($places['enabled']);
    $this->assertSame('AU', $places['country']);
    $this->assertArrayNotHasKey('api_key', $places);
    $this->assertTrue(\Zippio_Secrets::is_encrypted($recaptcha['secret_key']));

    $this->assertStringStartsWith('v2:', $email['smtp_password']);

    $this->assertSame('mail-pass', \Zippio_Secrets::decrypt($email['smtp_password']));
    $this->assertSame('recaptcha-secret', \Zippio_Secrets::decrypt($recaptcha['secret_key']));

    zippio_test_reset_fs_stub();
  }

  public function test_legacy_plaintext_migrates_on_next_settings_save(): void {
    $legacy_plaintext = 'old-plaintext-password';

    $this->assertSame($legacy_plaintext, \Zippio_Secrets::decrypt($legacy_plaintext));

    $saved = \Zippio_Settings_Sanitizer::sanitize_email_settings([
      'smtp_password' => $legacy_plaintext,
    ]);

    $this->assertTrue(\Zippio_Secrets::is_encrypted($saved['smtp_password']));
    $this->assertStringStartsWith('v2:', $saved['smtp_password']);
    $this->assertSame($legacy_plaintext, \Zippio_Secrets::decrypt($saved['smtp_password']));
  }
}