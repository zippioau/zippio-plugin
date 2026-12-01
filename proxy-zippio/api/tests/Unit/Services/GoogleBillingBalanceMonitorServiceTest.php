<?php

use App\Models\GoogleApiSetting;
use App\Notifications\GoogleBillingBalanceLowNotification;
use App\Services\GoogleBillingBalanceMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('GoogleBillingBalanceMonitorService', function () {
  beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
  });

  function storeBillingCredentialsOnDisk(): void
  {
    $credentials = sampleGoogleServiceAccountCredentials();
    Storage::disk('local')->put(
      (string) config('google_billing.credentials_storage_path'),
      Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
    );
  }

  function fakeLowBalanceHttpResponses(float $balanceUsd): void
  {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([
        'creditSummaries' => [
          ['remainingAmount' => ['currencyCode' => 'USD', 'units' => (string) $balanceUsd]],
        ],
      ], 200),
    ]);
  }

  it('skips when balance notifications are disabled', function () {
    configureGoogleApiSettings(['balance_notifications_enabled' => false]);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    $settings = GoogleApiSetting::current();
    expect($settings->last_balance_checked_at)->toBeNull();
    Notification::assertNothingSent();
  });

  it('skips when billing credentials are not configured', function () {
    configureGoogleApiSettings([
      'balance_notifications_enabled' => true,
      'billing_credentials_path' => null,
    ]);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    Notification::assertNothingSent();
    expect(GoogleApiSetting::current()->last_balance_checked_at)->toBeNull();
  });

  it('persists resolved billing account name when it changes', function () {
    storeBillingCredentialsOnDisk();
    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
      'billing_account_name' => null,
    ]);

    fakeLowBalanceHttpResponses(100);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    expect(GoogleApiSetting::current()->billing_account_name)->toBe('billingAccounts/012345-678901-ABCDEF');
  });

  it('records last balance check time even when balance cannot be fetched', function () {
    storeBillingCredentialsOnDisk();
    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
    ]);

    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response('error', 500),
    ]);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    $settings = GoogleApiSetting::current();
    expect($settings->last_balance_checked_at)->not->toBeNull()
      ->and($settings->last_known_balance)->toBeNull();
    Notification::assertNothingSent();
  });

  it('skips notification when threshold or email is not configured', function () {
    storeBillingCredentialsOnDisk();
    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => null,
      'balance_notification_email' => 'alerts@example.com',
    ]);

    fakeLowBalanceHttpResponses(10);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    Notification::assertNothingSent();
    expect((float) GoogleApiSetting::current()->last_known_balance)->toBe(10.0);

    GoogleApiSetting::current()->update([
      'min_balance_threshold' => 50,
      'balance_notification_email' => null,
    ]);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    Notification::assertNothingSent();
  });

  it('clears active alert state when balance rises above the threshold', function () {
    storeBillingCredentialsOnDisk();
    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
      'balance_alert_active' => true,
    ]);

    fakeLowBalanceHttpResponses(75);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    $settings = GoogleApiSetting::current();
    expect((float) $settings->last_known_balance)->toBe(75.0)
      ->and($settings->balance_alert_active)->toBeFalse();
    Notification::assertNothingSent();
  });

  it('sends a low-balance notification and marks the alert active', function () {
    storeBillingCredentialsOnDisk();
    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
      'balance_alert_active' => false,
    ]);

    fakeLowBalanceHttpResponses(40);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    Notification::assertSentOnDemand(
      GoogleBillingBalanceLowNotification::class,
      function (GoogleBillingBalanceLowNotification $notification, array $channels, object $notifiable) {
        return $notifiable->routes['mail'] === 'alerts@example.com'
          && $notification->balanceUsd === 40.0
          && $notification->thresholdUsd === 50.0
          && $notification->billingAccountName === 'billingAccounts/012345-678901-ABCDEF';
      },
    );

    expect(GoogleApiSetting::current()->balance_alert_active)->toBeTrue();
  });

  it('does not send duplicate notifications while alert remains active', function () {
    storeBillingCredentialsOnDisk();
    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
      'balance_alert_active' => true,
    ]);

    fakeLowBalanceHttpResponses(15);

    app(GoogleBillingBalanceMonitorService::class)->runCheck();

    Notification::assertNothingSent();
    expect(GoogleApiSetting::current()->balance_alert_active)->toBeTrue();
  });
});
