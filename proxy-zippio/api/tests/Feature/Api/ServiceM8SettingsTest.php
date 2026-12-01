<?php

use App\Models\ServiceM8Setting;
use Illuminate\Support\Facades\Config;

describe('ServiceM8 settings admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    configureServiceM8Settings();
  });

  it('requires authentication to view settings', function () {
    $response = $this->getJson('/api/servicem8-settings');

    $response->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/servicem8-settings');

    $response->assertForbidden();
  });

  it('returns settings for users with show permission', function () {
    Config::set('app.url', 'https://crm.example.com');

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/servicem8-settings');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.client_id', 'servicem8-app-id')
      ->assertJsonPath('data.has_client_secret', true)
      ->assertJsonPath('data.client_secret', 'servicem8-client-secret-value')
      ->assertJsonPath('data.oauth_enabled', false)
      ->assertJsonPath(
        'data.redirect_uri',
        'https://crm.example.com/api/external/servicem8/oauth/callback',
      )
      ->assertJsonStructure([
        'data' => [
          'id',
          'client_id',
          'has_client_secret',
          'client_secret',
          'redirect_uri',
          'oauth_enabled',
          'updated_at',
        ],
      ]);
  });

  it('forbids users without update permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/servicem8-settings', [
      'oauth_enabled' => true,
    ]);

    $response->assertForbidden();
  });

  it('updates settings for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/servicem8-settings', [
      'oauth_enabled' => true,
      'client_id' => 'updated-app-id',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.oauth_enabled', true)
      ->assertJsonPath('data.client_id', 'updated-app-id');

    $settings = ServiceM8Setting::current();
    expect($settings->oauth_enabled)->toBeTrue()
      ->and($settings->app_id)->toBe('updated-app-id');
  });

  it('validates oauth_enabled must be a boolean', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/servicem8-settings', [
      'oauth_enabled' => 'yes',
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['oauth_enabled']);
  });

  it('does not clear stored client secrets when empty strings are submitted', function () {
    $user = createApiUser(['superadmin']);
    actingAsApiUser($user);

    $settings = ServiceM8Setting::current();
    expect($settings->client_secret)->not->toBeNull();

    $this->putJson('/api/servicem8-settings', [
      'client_secret' => '',
    ])->assertOk()
      ->assertJsonPath('data.has_client_secret', true)
      ->assertJsonPath('data.client_secret', 'servicem8-client-secret-value');

    $settings->refresh();
    expect($settings->client_secret)->toBe('servicem8-client-secret-value');
  });
});
