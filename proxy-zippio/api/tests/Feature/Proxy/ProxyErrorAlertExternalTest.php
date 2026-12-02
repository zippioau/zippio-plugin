<?php

use App\Models\ProxyAlertSetting;
use App\Notifications\ProxyErrorAlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

describe('Proxy error alerts on external routes', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureGoogleApiSettings();
    fakeFreemiusApiForInstall();
    Notification::fake();
    Cache::flush();
    Config::set('mail.default', 'array');

    $settings = ProxyAlertSetting::current();
    $settings->recipient_one = 'ops-one@example.com';
    $settings->recipient_two = 'ops-two@example.com';
    $settings->throttle_minutes = 60;
    $settings->save();
  });

  it('alerts http_5xx when autocomplete returns not configured', function () {
    configureGoogleApiSettings(['google_api_key' => null]);

    $payload = ['input' => 'Paris'];
    $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload))
      ->assertStatus(503);

    Notification::assertSentOnDemand(
      ProxyErrorAlertNotification::class,
      fn (ProxyErrorAlertNotification $notification) => $notification->failureClass === 'http_5xx'
        && $notification->endpoint === 'proxy/google/autocomplete'
        && $notification->safeMessage === 'Google API is not configured',
    );
    Notification::assertCount(1);
  });

  it('throttles duplicate autocomplete 503 alerts', function () {
    configureGoogleApiSettings(['google_api_key' => null]);
    $payload = ['input' => 'Paris'];
    $headers = googlePlacesAuthHeaders('autocomplete', $payload);

    $this->postJson(proxyGooglePath('autocomplete'), $payload, $headers)->assertStatus(503);
    $this->postJson(proxyGooglePath('autocomplete'), $payload, $headers)->assertStatus(503);

    Notification::assertCount(1);
  });

  it('still alerts place-details 503 after autocomplete 503', function () {
    configureGoogleApiSettings(['google_api_key' => null]);

    $autocompletePayload = ['input' => 'Paris'];
    $this->postJson(
      proxyGooglePath('autocomplete'),
      $autocompletePayload,
      googlePlacesAuthHeaders('autocomplete', $autocompletePayload),
    )->assertStatus(503);

    $detailsPayload = ['place_id' => 'ChIJ'];
    $this->postJson(
      proxyGooglePath('place-details'),
      $detailsPayload,
      googlePlacesAuthHeaders('place-details', $detailsPayload),
    )->assertStatus(503);

    Notification::assertCount(2);
  });

  it('does not alert on places disabled 403 responses', function () {
    configureGoogleApiSettings(['places_enabled' => false]);

    $payload = ['input' => 'Paris'];
    $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload))
      ->assertForbidden();

    Notification::assertNothingSent();
  });

  it('does not alert on autocomplete validation 422 responses', function () {
    $this->postJson(proxyGooglePath('autocomplete'), [], googlePlacesAuthHeaders('autocomplete', []))
      ->assertUnprocessable();

    Notification::assertNothingSent();
  });

  it('does not alert on authenticated admin 500 responses', function () {
    seedRolesAndPermissions();
    actingAsApiUser(createApiUser(['admin']));

    Route::middleware('auth:api')->get('/api/__test_admin_500', function () {
      abort(500, 'Admin broke');
    });

    $this->getJson('/api/__test_admin_500')->assertStatus(500);

    Notification::assertNothingSent();
  });

  it('uses allow-listed upstream failure messages for 502 responses', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response('upstream error', 500),
    ]);

    $payload = ['input' => 'Paris'];
    $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload))
      ->assertStatus(502);

    Notification::assertSentOnDemand(
      ProxyErrorAlertNotification::class,
      fn (ProxyErrorAlertNotification $notification) => $notification->safeMessage
        === 'Address service is temporarily unavailable. Please try again later.',
    );
  });
});