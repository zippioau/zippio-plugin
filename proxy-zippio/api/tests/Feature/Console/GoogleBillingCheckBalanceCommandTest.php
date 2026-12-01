<?php

use App\Models\GoogleApiSetting;
use App\Notifications\GoogleBillingBalanceLowNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

describe('google:billing-check-balance command', function () {
  beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
  });

  it('skips when notifications are disabled', function () {
    configureGoogleApiSettings([
      'balance_notifications_enabled' => false,
    ]);

    $this->artisan('google:billing-check-balance')->assertSuccessful();

    Notification::assertNothingSent();
  });

  it('sends a notification when balance is at or below the threshold', function () {
    $credentials = sampleGoogleServiceAccountCredentials();
    Storage::disk('local')->put(
      (string) config('google_billing.credentials_storage_path'),
      Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
    );

    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
      'billing_account_name' => 'billingAccounts/012345-678901-ABCDEF',
    ]);

    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([
        'creditSummaries' => [
          ['remainingAmount' => ['currencyCode' => 'USD', 'units' => '40']],
        ],
      ], 200),
    ]);

    $this->artisan('google:billing-check-balance')->assertSuccessful();

    Notification::assertSentOnDemand(
      GoogleBillingBalanceLowNotification::class,
      function (GoogleBillingBalanceLowNotification $notification, array $channels, object $notifiable) {
        return $notifiable->routes['mail'] === 'alerts@example.com'
          && $notification->balanceUsd === 40.0
          && $notification->thresholdUsd === 50.0;
      },
    );

    $settings = GoogleApiSetting::current();
    expect((float) $settings->last_known_balance)->toBe(40.0)
      ->and($settings->balance_alert_active)->toBeTrue();
  });

  it('does not repeat notifications while the alert remains active', function () {
    $credentials = sampleGoogleServiceAccountCredentials();
    Storage::disk('local')->put(
      (string) config('google_billing.credentials_storage_path'),
      Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
    );

    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'balance_notifications_enabled' => true,
      'min_balance_threshold' => 50,
      'balance_notification_email' => 'alerts@example.com',
      'balance_alert_active' => true,
    ]);

    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([
        'creditSummaries' => [
          ['remainingAmount' => ['currencyCode' => 'USD', 'units' => '10']],
        ],
      ], 200),
    ]);

    $this->artisan('google:billing-check-balance')->assertSuccessful();

    Notification::assertNothingSent();
  });
});
