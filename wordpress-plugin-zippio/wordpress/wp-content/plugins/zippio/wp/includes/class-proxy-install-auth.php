<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Freemius install-scoped HMAC authentication for outbound proxy HTTP.
 *
 * Canonical string (UTF-8, "\n" separators) must stay byte-aligned with
 * zippio-proxy ZippioInstallAuthService.
 */
class Zippio_Proxy_Install_Auth {
  /**
   * @var array{
   *   product_id: int,
   *   install_id: string,
   *   install_uid: string,
   *   install_secret: string,
   * }|null
   */
  private static ?array $test_install_context = null;

  public static function reset_test_state(): void {
    self::$test_install_context = null;
  }

  /**
   * @param array{
   *   product_id: int,
   *   install_id: string,
   *   install_uid: string,
   *   install_secret: string,
   * } $context
   */
  public static function set_test_install_context(array $context): void {
    self::$test_install_context = $context;
  }

  /**
   * Whether install credentials are available for signing (production mode).
   */
  public static function can_authenticate(): bool {
    return self::get_install_context() !== null;
  }

  /**
   * @return array<string, string>|WP_Error
   */
  public static function build_request_headers(
    string $method,
    string $path,
    string $raw_body = '',
    ?int $timestamp = null,
  ): array|WP_Error {
    if (!Zippio_License::is_subscription_active()) {
      return new WP_Error(
        'zippio_license_inactive',
        __('Premium subscription required for proxy integrations.', 'zippio'),
      );
    }

    $context = self::get_install_context();
    if ($context === null) {
      return new WP_Error(
        'zippio_install_auth_unavailable',
        __('Freemius install credentials are not available.', 'zippio'),
      );
    }

    $timestamp = $timestamp ?? time();
    $site_url = self::normalize_site_url();
    $canonical = self::build_canonical_string(
      $method,
      $path,
      $raw_body,
      $timestamp,
      $context['install_id'],
      $site_url,
    );
    $signature = self::sign_canonical_string($canonical, $context['install_secret']);
    if ($signature === '') {
      return new WP_Error(
        'zippio_install_auth_sign_failed',
        __('Could not sign the proxy request.', 'zippio'),
      );
    }

    return [
      'X-Zippio-Product-Id' => (string) $context['product_id'],
      'X-Zippio-Install-Id' => $context['install_id'],
      'X-Zippio-Install-Uid' => $context['install_uid'],
      'X-Zippio-Site-Url' => $site_url,
      'X-Zippio-Timestamp' => (string) $timestamp,
      'X-Zippio-Signature' => $signature,
    ];
  }

  public static function build_canonical_string(
    string $method,
    string $path,
    string $raw_body,
    int $timestamp,
    string $install_id,
    string $site_url,
  ): string {
    return implode("\n", [
      strtoupper($method),
      self::normalize_request_path($path),
      self::body_sha256_hex($raw_body),
      (string) $timestamp,
      $install_id,
      $site_url,
    ]);
  }

  public static function body_sha256_hex(string $raw_body): string {
    return hash('sha256', $raw_body);
  }

  public static function sign_canonical_string(string $canonical, string $install_secret): string {
    if ($install_secret === '') {
      return '';
    }

    return hash_hmac('sha256', $canonical, $install_secret);
  }

  public static function normalize_request_path(string $path): string {
    return ltrim($path, '/');
  }

  public static function normalize_site_url(): string {
    if (!function_exists('home_url')) {
      return '';
    }

    $url = home_url();

    if (function_exists('untrailingslashit')) {
      return untrailingslashit($url);
    }

    return rtrim($url, '/');
  }

  /**
   * @return array{
   *   product_id: int,
   *   install_id: string,
   *   install_uid: string,
   *   install_secret: string,
   * }|null
   */
  private static function get_install_context(): ?array {
    if (self::$test_install_context !== null) {
      return self::$test_install_context;
    }

    if (!defined('ZIPPIO_FS_ID') || ZIPPIO_FS_ID === 0) {
      return null;
    }

    $fs = self::get_freemius_instance();
    if ($fs === null || !method_exists($fs, 'is_registered') || !$fs->is_registered()) {
      return null;
    }

    if (!method_exists($fs, 'get_site') || !method_exists($fs, 'get_anonymous_id')) {
      return null;
    }

    $site = $fs->get_site();
    if (!is_object($site)) {
      return null;
    }

    $install_id = self::read_install_id($site);
    $install_secret = self::read_install_secret($site);
    if ($install_id === '' || $install_secret === '') {
      return null;
    }

    $install_uid = $fs->get_anonymous_id();
    if (!is_string($install_uid) || strlen($install_uid) !== 32) {
      return null;
    }

    return [
      'product_id' => (int) ZIPPIO_FS_ID,
      'install_id' => $install_id,
      'install_uid' => $install_uid,
      'install_secret' => $install_secret,
    ];
  }

  private static function read_install_id(object $site): string {
    if (!property_exists($site, 'id')) {
      return '';
    }

    $install_id = $site->id;

    return is_scalar($install_id) && (string) $install_id !== '' && (string) $install_id !== '0'
      ? (string) $install_id
      : '';
  }

  private static function get_freemius_instance(): ?object {
    if (function_exists('zippio_fs')) {
      $fs = zippio_fs();

      return is_object($fs) ? $fs : null;
    }

    global $zippio_fs;

    return (isset($zippio_fs) && is_object($zippio_fs)) ? $zippio_fs : null;
  }

  private static function read_install_secret(object $site): string {
    if (!property_exists($site, 'secret_key')) {
      return '';
    }

    $secret = $site->secret_key;

    return is_string($secret) ? $secret : '';
  }
}
