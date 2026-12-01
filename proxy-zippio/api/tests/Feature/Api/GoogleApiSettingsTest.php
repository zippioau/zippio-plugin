<?php

use App\Models\GoogleApiSetting;

describe('Google API settings admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    configureGoogleApiSettings();
  });

  it('requires authentication to view settings', function () {
    $response = $this->getJson('/api/google-api-settings');

    $response->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/google-api-settings');

    $response->assertForbidden();
  });

  it('returns settings for users with show permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/google-api-settings');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.places_enabled', true)
      ->assertJsonPath('data.google_api_key', 'google-api-key-value-here')
      ->assertJsonStructure([
        'data' => [
          'id',
          'has_google_api_key',
          'google_api_key',
          'places_enabled',
          'has_billing_credentials',
          'billing_account_name',
          'min_balance_threshold',
          'balance_notification_email',
          'balance_notifications_enabled',
          'last_known_balance',
          'last_balance_checked_at',
        ],
      ]);
  });

  it('forbids users without update permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/google-api-settings', [
      'places_enabled' => false,
    ]);

    $response->assertForbidden();
  });

  it('updates settings for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/google-api-settings', [
      'places_enabled' => false,
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.places_enabled', false);

    $settings = GoogleApiSetting::current();
    expect($settings->places_enabled)->toBeFalse();
  });

  it('validates places_enabled must be a boolean', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/google-api-settings', [
      'places_enabled' => 'yes',
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['places_enabled']);
  });

  it('can re-enable Google Places after disabling', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $this->putJson('/api/google-api-settings', [
      'places_enabled' => false,
    ])->assertOk()
      ->assertJsonPath('data.places_enabled', false);

    $this->putJson('/api/google-api-settings', [
      'places_enabled' => true,
    ])->assertOk()
      ->assertJsonPath('data.places_enabled', true);

    expect(GoogleApiSetting::current()->places_enabled)->toBeTrue();
  });

  it('does not clear stored API keys when empty strings are submitted', function () {
    $user = createApiUser(['superadmin']);
    actingAsApiUser($user);

    $settings = GoogleApiSetting::current();
    expect($settings->google_api_key)->not->toBeNull();

    $this->putJson('/api/google-api-settings', [
      'google_api_key' => '',
    ])->assertOk();

    $settings->refresh();
    expect($settings->google_api_key)->not->toBeNull();
  });

  it('updates balance notification settings', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/google-api-settings', [
      'min_balance_threshold' => 25.5,
      'balance_notification_email' => 'alerts@example.com',
      'balance_notifications_enabled' => true,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.min_balance_threshold', 25.5)
      ->assertJsonPath('data.balance_notification_email', 'alerts@example.com')
      ->assertJsonPath('data.balance_notifications_enabled', true);

    $settings = GoogleApiSetting::current();
    expect((float) $settings->min_balance_threshold)->toBe(25.5)
      ->and($settings->balance_notification_email)->toBe('alerts@example.com')
      ->and($settings->balance_notifications_enabled)->toBeTrue();
  });

  it('uploads billing credentials for users with update permission', function () {
    \Illuminate\Support\Facades\Http::fake([
      'oauth2.googleapis.com/token' => \Illuminate\Support\Facades\Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/*' => \Illuminate\Support\Facades\Http::response(['billingEnabled' => false], 200),
    ]);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $payload = sampleGoogleServiceAccountCredentials();

    $response = $this->post('/api/google-api-settings/billing-credentials', [
      'credentials' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'credentials.json',
        json_encode($payload, JSON_THROW_ON_ERROR),
      ),
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.has_billing_credentials', true);

    expect(GoogleApiSetting::current()->hasBillingCredentials())->toBeTrue();
  });

  it('rejects invalid billing credentials files', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->withHeaders(['Accept' => 'application/json'])->post('/api/google-api-settings/billing-credentials', [
      'credentials' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'credentials.json',
        '{"type":"service_account"}',
      ),
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['credentials']);
  });

  it('requires authentication to upload billing credentials', function () {
    $response = $this->withHeaders(['Accept' => 'application/json'])->post('/api/google-api-settings/billing-credentials', [
      'credentials' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'credentials.json',
        json_encode(sampleGoogleServiceAccountCredentials(), JSON_THROW_ON_ERROR),
      ),
    ]);

    $response->assertUnauthorized();
  });

  it('forbids users without update permission from uploading billing credentials', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->post('/api/google-api-settings/billing-credentials', [
      'credentials' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'credentials.json',
        json_encode(sampleGoogleServiceAccountCredentials(), JSON_THROW_ON_ERROR),
      ),
    ]);

    $response->assertForbidden();
  });

  it('stores billing account name when credentials upload resolves billing info', function () {
    \Illuminate\Support\Facades\Http::fake([
      'oauth2.googleapis.com/token' => \Illuminate\Support\Facades\Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => \Illuminate\Support\Facades\Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
    ]);

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $payload = sampleGoogleServiceAccountCredentials();

    $this->post('/api/google-api-settings/billing-credentials', [
      'credentials' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
        'credentials.json',
        json_encode($payload, JSON_THROW_ON_ERROR),
      ),
    ])->assertOk()
      ->assertJsonPath('data.billing_account_name', 'billingAccounts/012345-678901-ABCDEF');

    expect(GoogleApiSetting::current()->billing_account_name)->toBe('billingAccounts/012345-678901-ABCDEF');
  });
});
