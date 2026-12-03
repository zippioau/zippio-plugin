<?php

defined('ABSPATH') || exit;

class Zippio_Secrets {
  private const PREFIX_V1 = 'enc:';
  private const PREFIX_V2 = 'v2:';
  private const CIPHER_V2 = 'aes-256-gcm';
  private const GCM_TAG_LENGTH = 16;

  public static function encrypt(string $plaintext): string {
    if ($plaintext === '') {
      return '';
    }

    if (str_starts_with($plaintext, self::PREFIX_V1)) {
      return '';
    }

    if (self::is_valid_v2_envelope($plaintext)) {
      return $plaintext;
    }

    return self::encrypt_v2($plaintext);
  }

  public static function decrypt(string $ciphertext): string {
    if ($ciphertext === '') {
      return '';
    }

    if (str_starts_with($ciphertext, self::PREFIX_V1)) {
      return '';
    }

    if (str_starts_with($ciphertext, self::PREFIX_V2)) {
      return self::decrypt_v2($ciphertext);
    }

    return $ciphertext;
  }

  public static function is_encrypted(string $value): bool {
    return str_starts_with($value, self::PREFIX_V2);
  }

  private static function is_valid_v2_envelope(string $value): bool {
    if (!str_starts_with($value, self::PREFIX_V2)) {
      return false;
    }

    $encoded = substr($value, strlen(self::PREFIX_V2));
    $payload = base64_decode($encoded, true);
    if ($payload === false) {
      return false;
    }

    $iv_length = openssl_cipher_iv_length(self::CIPHER_V2);
    if ($iv_length === false) {
      return false;
    }

    $minimum_length = $iv_length + self::GCM_TAG_LENGTH + 1;

    return strlen($payload) >= $minimum_length;
  }

  private static function encrypt_v2(string $plaintext): string {
    $iv_length = openssl_cipher_iv_length(self::CIPHER_V2);
    if ($iv_length === false) {
      self::log_failure('encrypt', 'Unable to determine GCM IV length');

      return '';
    }

    $iv = random_bytes($iv_length);
    $tag = '';
    $encrypted = openssl_encrypt(
      $plaintext,
      self::CIPHER_V2,
      self::get_key(),
      OPENSSL_RAW_DATA,
      $iv,
      $tag,
      '',
      self::GCM_TAG_LENGTH
    );

    if ($encrypted === false || $tag === '') {
      self::log_failure('encrypt', 'GCM encryption failed');

      return '';
    }

    return self::PREFIX_V2.base64_encode($iv.$encrypted.$tag);
  }

  private static function decrypt_v2(string $ciphertext): string {
    $encoded = substr($ciphertext, strlen(self::PREFIX_V2));
    $payload = base64_decode($encoded, true);
    if ($payload === false) {
      self::log_failure('decrypt', 'Invalid v2 payload encoding');

      return '';
    }

    $iv_length = openssl_cipher_iv_length(self::CIPHER_V2);
    if ($iv_length === false) {
      self::log_failure('decrypt', 'Unable to determine GCM IV length');

      return '';
    }

    $minimum_length = $iv_length + self::GCM_TAG_LENGTH + 1;
    if (strlen($payload) < $minimum_length) {
      self::log_failure('decrypt', 'v2 payload is too short');

      return '';
    }

    $iv = substr($payload, 0, $iv_length);
    $tag = substr($payload, -self::GCM_TAG_LENGTH);
    $encrypted = substr($payload, $iv_length, -self::GCM_TAG_LENGTH);

    $plaintext = openssl_decrypt(
      $encrypted,
      self::CIPHER_V2,
      self::get_key(),
      OPENSSL_RAW_DATA,
      $iv,
      $tag
    );

    if ($plaintext === false) {
      self::log_failure('decrypt', 'GCM decryption failed');

      return '';
    }

    return $plaintext;
  }

  private static function get_key(): string {
    $source = defined('ZIPPIO_ENCRYPTION_KEY') ? (string) ZIPPIO_ENCRYPTION_KEY : '';
    if ($source === '') {
      $source = wp_salt('auth');
    }

    return hash('sha256', $source, true);
  }

  private static function log_failure(string $operation, string $detail): void {
    if (function_exists('zippio_log_error')) {
      zippio_log_error('secrets_'.$operation, $detail);

      return;
    }

    error_log('Zippio [secrets_'.$operation.']: '.$detail);
  }
}