<?php

namespace App\Services;

/**
 * Parses GET /oauth/connect query parameters when return_url contains its own query string.
 *
 * PHP's parse_str() treats unencoded "&" inside return_url as top-level params, which breaks
 * HMAC validation. We delimit return_url at the first "&site_url=" marker (safe because site_url
 * is always a separate signed parameter).
 */
class ServiceM8OAuthConnectQueryResolver
{
  private const RETURN_URL_PREFIX = 'return_url=';

  private const SITE_URL_MARKER = '&site_url=';

  /**
   * @return array{return_url?: string, site_url?: string, ts?: int, sig?: string}
   */
  public function resolve(string $queryString): array
  {
    if ($queryString === '' || ! str_starts_with($queryString, self::RETURN_URL_PREFIX)) {
      return [];
    }

    $siteUrlPos = strpos($queryString, self::SITE_URL_MARKER);
    if ($siteUrlPos === false) {
      return [];
    }

    $encodedReturnUrl = substr(
      $queryString,
      strlen(self::RETURN_URL_PREFIX),
      $siteUrlPos - strlen(self::RETURN_URL_PREFIX),
    );
    if ($encodedReturnUrl === '') {
      return [];
    }

    $returnUrl = rawurldecode($encodedReturnUrl);

    $remainder = substr($queryString, $siteUrlPos + 1);
    $tail = [];
    parse_str($remainder, $tail);

    return [
      'return_url' => $returnUrl,
      'site_url' => is_string($tail['site_url'] ?? null) ? $tail['site_url'] : '',
      'ts' => isset($tail['ts']) ? (int) $tail['ts'] : 0,
      'sig' => is_string($tail['sig'] ?? null) ? $tail['sig'] : '',
    ];
  }
}
