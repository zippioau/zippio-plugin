<?php

namespace App\Services;

use App\Models\GoogleApiSetting;
use App\Notifications\GoogleBillingBalanceLowNotification;
use Illuminate\Support\Facades\Notification;

class GoogleBillingBalanceMonitorService
{
  public function __construct(
    private readonly GoogleBillingCredentialsStorageService $credentialsStorage,
    private readonly GoogleCloudBillingBalanceService $billingBalanceService,
  ) {}

  public function runCheck(): int
  {
    $settings = GoogleApiSetting::current();

    if (! $settings->balance_notifications_enabled) {
      return self::EXIT_SKIPPED;
    }

    $credentials = $this->credentialsStorage->readCredentials($settings);

    if ($credentials === null) {
      return self::EXIT_SKIPPED;
    }

    $billingAccountName = $this->billingBalanceService->resolveBillingAccountNameForProject($credentials);

    if ($billingAccountName !== null && $settings->billing_account_name !== $billingAccountName) {
      $settings->billing_account_name = $billingAccountName;
      $settings->save();
    }

    $balance = $this->billingBalanceService->fetchRemainingBalanceUsd($credentials);

    $settings->last_balance_checked_at = now();

    if ($balance === null) {
      $settings->save();

      return self::EXIT_BALANCE_UNAVAILABLE;
    }

    $settings->last_known_balance = $balance;
    $threshold = $settings->min_balance_threshold;

    if ($threshold === null) {
      $settings->save();

      return self::EXIT_SKIPPED;
    }

    $email = $settings->balance_notification_email;

    if (! is_string($email) || $email === '') {
      $settings->save();

      return self::EXIT_SKIPPED;
    }

    if ($balance > (float) $threshold) {
      $settings->balance_alert_active = false;
      $settings->save();

      return self::EXIT_OK;
    }

    if ($settings->balance_alert_active) {
      $settings->save();

      return self::EXIT_OK;
    }

    Notification::route('mail', $email)->notify(
      new GoogleBillingBalanceLowNotification($balance, (float) $threshold, $billingAccountName),
    );

    $settings->balance_alert_active = true;
    $settings->save();

    return self::EXIT_NOTIFIED;
  }

  public const EXIT_OK = 0;

  public const EXIT_SKIPPED = 0;

  public const EXIT_BALANCE_UNAVAILABLE = 0;

  public const EXIT_NOTIFIED = 0;
}
