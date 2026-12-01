<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Address autocomplete proxy server configuration (base URL, auth key, rate limits).
 *
 * Proxy URL is a build-time constant from `.env` / release config — never wp_options or admin UI.
 * Authentication uses Freemius install credentials. Rate limits are hardcoded plugin defaults.
 */
class Zippio_Places_Proxy_Config {
  /** Maximum proxy requests per client per rate-limit window. */
  private const RATE_LIMIT_MAX_REQUESTS = 30;

  /** Rate-limit window length in seconds. */
  private const RATE_LIMIT_WINDOW_SECONDS = 60;

  public function get_proxy_base_url(): string {
    if (!defined('ZIPPIO_PLACES_PROXY_URL')) {
      return '';
    }

    return ZIPPIO_PLACES_PROXY_URL;
  }

  /**
   * Whether the proxy base URL is set and Freemius install auth is available.
   */
  public function is_configured(): bool {
    if ($this->get_proxy_base_url() === '') {
      return false;
    }

    return Zippio_Proxy_Install_Auth::can_authenticate();
  }

  public function get_rate_limit_max_requests(): int {
    return self::RATE_LIMIT_MAX_REQUESTS;
  }

  public function get_rate_limit_window_seconds(): int {
    return self::RATE_LIMIT_WINDOW_SECONDS;
  }
}
