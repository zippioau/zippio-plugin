<?php

namespace App\Support;

use Illuminate\Http\Request;

final class TrustedProxies
{
  public static function forwardedHeaderBitmask(): int
  {
    return Request::HEADER_X_FORWARDED_FOR |
      Request::HEADER_X_FORWARDED_HOST |
      Request::HEADER_X_FORWARDED_PORT |
      Request::HEADER_X_FORWARDED_PROTO;
  }

  public static function resolveAt(?string $appEnv, ?string $trustedProxies): string|array|null
  {
    if ($appEnv === 'local') {
      return '*';
    }

    if (! is_string($trustedProxies)) {
      return null;
    }

    $trustedProxies = trim($trustedProxies);

    if ($trustedProxies === '') {
      return null;
    }

    if ($trustedProxies === '*') {
      return '*';
    }

    $ips = array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));

    return $ips === [] ? null : $ips;
  }
}