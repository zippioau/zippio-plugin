<?php

namespace App\Services;

use App\Models\GoogleApiSetting;

class GoogleApiDashboardService
{
  public const STATUS_CREDENTIALS_MISSING = 'credentials_missing';

  public const STATUS_BALANCE_UNAVAILABLE = 'balance_unavailable';

  public const STATUS_OK = 'ok';

  public function __construct(
    private readonly GoogleBillingCredentialsStorageService $credentialsStorage,
    private readonly GoogleCloudBillingBalanceService $billingBalanceService,
  ) {}

  /**
   * @return array{
   *   has_billing_credentials: bool,
   *   balance_usd: float|null,
   *   billing_account_name: string|null,
   *   checked_at: string|null,
   *   min_balance_threshold: float|null,
   *   status: string,
   * }
   */
  public function fetchBalanceSnapshot(): array
  {
    $settings = GoogleApiSetting::current();
    $credentials = $this->credentialsStorage->readCredentials($settings);

    $base = [
      'has_billing_credentials' => $credentials !== null,
      'balance_usd' => null,
      'billing_account_name' => $settings->billing_account_name,
      'checked_at' => null,
      'min_balance_threshold' => $settings->min_balance_threshold !== null
        ? (float) $settings->min_balance_threshold
        : null,
      'status' => self::STATUS_CREDENTIALS_MISSING,
    ];

    if ($credentials === null) {
      return $base;
    }

    $billingAccountName = $this->billingBalanceService->resolveBillingAccountNameForProject($credentials);

    if ($billingAccountName !== null && $settings->billing_account_name !== $billingAccountName) {
      $settings->billing_account_name = $billingAccountName;
      $settings->save();
      $base['billing_account_name'] = $billingAccountName;
    }

    $balance = $this->billingBalanceService->fetchRemainingBalanceUsd($credentials);
    $settings->last_balance_checked_at = now();

    if ($balance === null) {
      $settings->save();
      $base['checked_at'] = $settings->last_balance_checked_at?->toIso8601String();
      $base['status'] = self::STATUS_BALANCE_UNAVAILABLE;

      return $base;
    }

    $settings->last_known_balance = $balance;
    $settings->save();

    $base['balance_usd'] = $balance;
    $base['checked_at'] = $settings->last_balance_checked_at?->toIso8601String();
    $base['status'] = self::STATUS_OK;

    return $base;
  }
}
