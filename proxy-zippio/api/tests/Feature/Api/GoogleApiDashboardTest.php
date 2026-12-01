<?php

use App\Models\GoogleApiSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

describe('Google API dashboard API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    Storage::fake('local');
  });

  it('requires authentication to fetch balance', function () {
    $response = $this->getJson('/api/google-api-dashboard/balance');

    $response->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/google-api-dashboard/balance');

    $response->assertForbidden();
  });

  it('returns credentials_missing when billing credentials are not configured', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/google-api-dashboard/balance');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.status', 'credentials_missing')
      ->assertJsonPath('data.has_billing_credentials', false)
      ->assertJsonPath('data.balance_usd', null);
  });

  it('returns live balance from Google when credentials are configured', function () {
    $credentials = sampleGoogleServiceAccountCredentials();
    Storage::disk('local')->put(
      (string) config('google_billing.credentials_storage_path'),
      Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
    );

    configureGoogleApiSettings([
      'billing_credentials_path' => config('google_billing.credentials_storage_path'),
      'min_balance_threshold' => 25,
    ]);

    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([
        'creditSummaries' => [
          ['remainingAmount' => ['currencyCode' => 'USD', 'units' => '120', 'nanos' => 500000000]],
        ],
      ], 200),
    ]);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/google-api-dashboard/balance');

    $response->assertOk()
      ->assertJsonPath('data.status', 'ok')
      ->assertJsonPath('data.has_billing_credentials', true)
      ->assertJsonPath('data.balance_usd', 120.5)
      ->assertJsonPath('data.billing_account_name', 'billingAccounts/012345-678901-ABCDEF')
      ->assertJsonPath('data.min_balance_threshold', 25);

    $settings = GoogleApiSetting::current();

    expect($settings->last_known_balance)->toEqual(120.5)
      ->and($settings->last_balance_checked_at)->not->toBeNull();
  });
});
