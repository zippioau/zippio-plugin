<?php

namespace App\Services;

use App\Support\ZippioInstallContext;
use Illuminate\Support\Facades\Cache;

class ZippioInstallAuthService
{
  public function __construct(
    private readonly FreemiusApiClient $freemius,
  ) {}

  public function canonicalString(
    string $method,
    string $path,
    string $rawBody,
    int $timestamp,
    string $installId,
    string $siteUrl,
  ): string {
    $method = strtoupper($method);
    $path = $this->normalizePath($path);

    return implode("\n", [
      $method,
      $path,
      $this->bodySha256Hex($rawBody),
      (string) $timestamp,
      $installId,
      $siteUrl,
    ]);
  }

  public function bodySha256Hex(string $rawBody): string
  {
    return hash('sha256', $rawBody);
  }

  public function signCanonicalString(string $canonical, string $installSecret): string
  {
    return hash_hmac('sha256', $canonical, $installSecret);
  }

  /**
   * Validate GET /oauth/connect query parameters (install-scoped sig).
   *
   * @param  array<string, mixed>  $query
   */
  public function validateConnectQuery(array $query): ZippioInstallAuthResult
  {
    $productId = config('freemius.product_id');
    if (! is_int($productId) || $productId < 1) {
      $productId = (int) config('zippio.freemius.product_id', 0);
    }

    return $this->validate([
      'method' => 'GET',
      'path' => 'oauth/connect',
      'raw_body' => '',
      'product_id' => $productId,
      'install_id' => $query['install_id'] ?? null,
      'install_uid' => $query['install_uid'] ?? null,
      'site_url' => $query['site_url'] ?? null,
      'timestamp' => $query['ts'] ?? $query['timestamp'] ?? null,
      'signature' => $query['sig'] ?? $query['signature'] ?? null,
    ]);
  }

  /**
   * @param  array{
   *   method: string,
   *   path: string,
   *   raw_body?: string,
   *   product_id: mixed,
   *   install_id: mixed,
   *   install_uid: mixed,
   *   site_url: mixed,
   *   timestamp: mixed,
   *   signature: mixed,
   * }  $input
   */
  public function validate(array $input): ZippioInstallAuthResult
  {
    $parsed = $this->parseInput($input);
    if ($parsed === null) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::Unauthorized);
    }

    if (! $this->timestampIsFresh($parsed['timestamp'])) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::Expired);
    }

    $successKey = $this->successCacheKey($parsed['install_id'], $parsed['signature']);
    $cached = Cache::get($successKey);
    if ($cached instanceof ZippioInstallContext) {
      return ZippioInstallAuthResult::success($cached);
    }

    $replayKey = $this->replayCacheKey($parsed['install_id'], $parsed['signature']);
    if (Cache::has($replayKey)) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::Unauthorized);
    }

    $install = $this->freemius->getInstall($parsed['product_id'], $parsed['install_id']);
    if ($install === null) {
      if (config('app.debug')) {
        \Illuminate\Support\Facades\Log::warning('zippio_install_auth.freemius_install_lookup_failed', [
          'product_id' => $parsed['product_id'],
          'install_id' => $parsed['install_id'],
          'freemius_base_url' => config('freemius.api.base_url'),
        ]);
      }

      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::Unauthorized);
    }

    $license = $this->freemius->getInstallLicense(
      $parsed['product_id'],
      $parsed['install_id'],
      $parsed['install_uid'],
      $install,
    );
    if (! $this->licenseIsActive($license)) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::LicenseRequired);
    }

    if (! $this->siteUrlMatchesInstall($parsed['site_url'], $install)) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::SiteMismatch);
    }

    $installSecret = $this->installSecretFromPayload($install);
    if ($installSecret === null) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::Unauthorized);
    }

    $canonical = $this->canonicalString(
      $parsed['method'],
      $parsed['path'],
      $parsed['raw_body'],
      $parsed['timestamp'],
      (string) $parsed['install_id'],
      $parsed['site_url'],
    );

    $expected = $this->signCanonicalString($canonical, $installSecret);
    if (! hash_equals($expected, $parsed['signature'])) {
      return ZippioInstallAuthResult::failure(ZippioInstallAuthFailure::Unauthorized);
    }

    $context = new ZippioInstallContext(
      installId: $parsed['install_id'],
      productId: $parsed['product_id'],
      siteUrl: $parsed['site_url'],
    );

    $cacheSeconds = (int) config('zippio.install_auth_cache_seconds', 120);
    if ($cacheSeconds > 0) {
      Cache::put($successKey, $context, $cacheSeconds);
    }

    $replaySeconds = (int) config('zippio.install_auth_replay_cache_seconds', 300);
    if ($replaySeconds > 0) {
      Cache::put($replayKey, true, $replaySeconds);
    }

    return ZippioInstallAuthResult::success($context);
  }

  /**
   * @param  array<string, mixed>  $input
   * @return array{
   *   method: string,
   *   path: string,
   *   raw_body: string,
   *   product_id: int,
   *   install_id: int,
   *   install_uid: string,
   *   site_url: string,
   *   timestamp: int,
   *   signature: string,
   * }|null
   */
  private function parseInput(array $input): ?array
  {
    $method = isset($input['method']) && is_string($input['method']) ? strtoupper($input['method']) : '';
    $path = isset($input['path']) && is_string($input['path']) ? $input['path'] : '';
    $rawBody = isset($input['raw_body']) && is_string($input['raw_body']) ? $input['raw_body'] : '';

    if ($method === '' || $path === '') {
      return null;
    }

    $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $installId = filter_var($input['install_id'] ?? null, FILTER_VALIDATE_INT);

    $installUid = $input['install_uid'] ?? null;
    if (! is_string($installUid) || strlen($installUid) !== 32) {
      return null;
    }

    $siteUrl = $input['site_url'] ?? null;
    if (! is_string($siteUrl) || $siteUrl === '') {
      return null;
    }

    $timestamp = filter_var($input['timestamp'] ?? null, FILTER_VALIDATE_INT);
    if ($timestamp === false) {
      return null;
    }

    $signature = $input['signature'] ?? null;
    if (! is_string($signature) || $signature === '' || ! ctype_xdigit($signature)) {
      return null;
    }

    if ($productId === false || $installId === false || $productId < 1 || $installId < 1) {
      return null;
    }

    $configuredProductId = (int) config('freemius.product_id');
    if ($configuredProductId > 0 && (int) $productId !== $configuredProductId) {
      return null;
    }

    return [
      'method' => $method,
      'path' => $path,
      'raw_body' => $rawBody,
      'product_id' => (int) $productId,
      'install_id' => (int) $installId,
      'install_uid' => $installUid,
      'site_url' => $siteUrl,
      'timestamp' => (int) $timestamp,
      'signature' => strtolower($signature),
    ];
  }

  private function timestampIsFresh(int $timestamp): bool
  {
    $ttl = (int) config('zippio.install_auth_ttl_seconds', 300);
    if ($ttl <= 0) {
      return false;
    }

    return abs(time() - $timestamp) <= $ttl;
  }

  /**
   * @param  array<string, mixed>|null  $license
   */
  private function licenseIsActive(?array $license): bool
  {
    if ($license === null) {
      return false;
    }

    if (($license['is_cancelled'] ?? false) === true) {
      return false;
    }

    $expiration = $license['expiration'] ?? null;
    if ($expiration === null || $expiration === '') {
      return true;
    }

    $expiry = is_numeric($expiration) ? (int) $expiration : strtotime((string) $expiration);
    if ($expiry === false || $expiry < 1) {
      return false;
    }

    return $expiry >= time();
  }

  /**
   * Host binding mirrors plugin Zippio_License::normalize_host — lowercase host only.
   *
   * @param  array<string, mixed>  $install
   */
  private function siteUrlMatchesInstall(string $claimedSiteUrl, array $install): bool
  {
    $claimedHost = $this->extractHost($claimedSiteUrl);
    $installUrl = $install['url'] ?? $install['site_url'] ?? $install['site_url_home'] ?? '';
    $authorizedHost = $this->extractHost(is_string($installUrl) ? $installUrl : '');

    if ($claimedHost === '' || $authorizedHost === '') {
      return false;
    }

    return $this->normalizeHost($claimedHost) === $this->normalizeHost($authorizedHost);
  }

  /**
   * @param  array<string, mixed>  $install
   */
  private function installSecretFromPayload(array $install): ?string
  {
    $secret = $install['secret_key'] ?? null;

    return is_string($secret) && $secret !== '' ? $secret : null;
  }

  private function extractHost(string $url): string
  {
    if ($url === '') {
      return '';
    }

    if (! preg_match('#^https?://#i', $url)) {
      $url = 'https://'.ltrim($url, '/');
    }

    $host = parse_url($url, PHP_URL_HOST);

    return is_string($host) ? $host : '';
  }

  private function normalizeHost(string $host): string
  {
    return strtolower($host);
  }

  private function normalizePath(string $path): string
  {
    return ltrim($path, '/');
  }

  private function successCacheKey(int $installId, string $signature): string
  {
    return 'zippio_install_auth:'.$installId.':'.hash('sha256', $signature);
  }

  private function replayCacheKey(int $installId, string $signature): string
  {
    return 'zippio_install_auth_replay:'.$installId.':'.hash('sha256', $signature);
  }
}
