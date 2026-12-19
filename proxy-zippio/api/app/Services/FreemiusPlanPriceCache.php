<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class FreemiusPlanPriceCache
{
  public const CACHE_KEY = 'zia.freemius.plan_prices';

  public const STALE_CACHE_KEY = 'zia.freemius.plan_prices_stale';

  public function __construct(
    private readonly FreemiusApiClient $freemiusApiClient,
  ) {}

  /**
   * @return array{monthly: ?float, yearly: ?float, currency: ?string, source: string, fetched_at?: string}
   */
  public function resolveForPrompt(): array
  {
    $cached = $this->readCache();

    if ($cached !== null) {
      return array_merge($cached, ['source' => 'cache']);
    }

    $fresh = $this->refreshFromApi();

    if ($fresh !== null) {
      return array_merge($fresh, ['source' => 'live']);
    }

    $stale = $this->readStaleCache();

    if ($stale !== null) {
      return array_merge($stale, ['source' => 'cache']);
    }

    return [
      'monthly' => null,
      'yearly' => null,
      'currency' => null,
      'source' => 'unavailable',
    ];
  }

  /**
   * @return array{monthly: ?float, yearly: ?float, currency: ?string, fetched_at: string}|null
   */
  private function refreshFromApi(): ?array
  {
    $productId = (int) config('freemius.product_id');
    if ($productId <= 0) {
      return null;
    }

    $plans = $this->freemiusApiClient->getProductPlans($productId);
    if ($plans === null) {
      return null;
    }

    $parsed = $this->extractPricesFromPlans($plans);
    if ($parsed === null) {
      return null;
    }

    $this->writeCache($parsed);

    return $parsed;
  }

  /**
   * @param  list<array<string, mixed>>  $plans
   * @return array{monthly: ?float, yearly: ?float, currency: ?string, fetched_at: string}|null
   */
  private function extractPricesFromPlans(array $plans): ?array
  {
    $monthly = null;
    $yearly = null;
    $currency = null;

    foreach ($plans as $plan) {
      if (! is_array($plan)) {
        continue;
      }

      $pricingRows = $plan['pricing'] ?? null;
      if (! is_array($pricingRows)) {
        continue;
      }

      foreach ($pricingRows as $row) {
        if (! is_array($row)) {
          continue;
        }

        $rowMonthly = $this->priceToFloat($row['monthly_price'] ?? null);
        $rowYearly = $this->priceToFloat($row['annual_price'] ?? $row['annual_renewals_price'] ?? null);

        if ($rowMonthly === null && $rowYearly === null) {
          continue;
        }

        $monthly = $this->preferLowerPrice($monthly, $rowMonthly);
        $yearly = $this->preferLowerPrice($yearly, $rowYearly);

        $rowCurrency = $row['currency'] ?? null;
        if (is_string($rowCurrency) && $rowCurrency !== '') {
          $currency = strtolower($rowCurrency);
        }
      }
    }

    if ($monthly === null && $yearly === null) {
      return null;
    }

    return [
      'monthly' => $monthly,
      'yearly' => $yearly,
      'currency' => $currency,
      'fetched_at' => Carbon::now()->toIso8601String(),
    ];
  }

  /**
   * @param  array{monthly: ?float, yearly: ?float, currency: ?string, fetched_at: string}  $payload
   */
  private function writeCache(array $payload): void
  {
    Cache::put(self::CACHE_KEY, $payload, now()->addDays(30));
    Cache::forever(self::STALE_CACHE_KEY, $payload);
  }

  /**
   * @return array{monthly: ?float, yearly: ?float, currency: ?string, fetched_at: string}|null
   */
  private function readCache(): ?array
  {
    $cached = Cache::get(self::CACHE_KEY);

    return is_array($cached) ? $cached : null;
  }

  /**
   * @return array{monthly: ?float, yearly: ?float, currency: ?string, fetched_at: string}|null
   */
  private function readStaleCache(): ?array
  {
    $cached = Cache::get(self::STALE_CACHE_KEY);

    return is_array($cached) ? $cached : null;
  }

  private function priceToFloat(mixed $value): ?float
  {
    if (is_int($value) || is_float($value)) {
      return (float) $value;
    }

    if (is_string($value) && is_numeric($value)) {
      return (float) $value;
    }

    return null;
  }

  private function preferLowerPrice(?float $current, ?float $candidate): ?float
  {
    if ($candidate === null) {
      return $current;
    }

    if ($current === null) {
      return $candidate;
    }

    return min($current, $candidate);
  }
}