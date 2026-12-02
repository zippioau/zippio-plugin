<?php

use App\Models\ProxyAlertSetting;
use App\Notifications\ProxyErrorAlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;

describe('Proxy alert settings admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    Notification::fake();
    Cache::flush();
  });

  it('requires authentication to view settings', function () {
    $this->getJson('/api/proxy-alert-settings')->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    actingAsApiUser(createApiUser(['operator']));

    $this->getJson('/api/proxy-alert-settings')->assertForbidden();
  });

  it('returns settings for users with show permission', function () {
    actingAsApiUser(createApiUser(['admin']));

    $response = $this->getJson('/api/proxy-alert-settings');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.throttle_minutes', 60)
      ->assertJsonStructure([
        'data' => [
          'id',
          'recipient_one',
          'recipient_two',
          'throttle_minutes',
          'updated_at',
        ],
      ]);
  });

  it('forbids users without update permission', function () {
    actingAsApiUser(createApiUser(['operator']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'ops-one@example.com',
      'recipient_two' => 'ops-two@example.com',
      'throttle_minutes' => 30,
    ])->assertForbidden();
  });

  it('updates settings for users with update permission', function () {
    actingAsApiUser(createApiUser(['admin']));

    $response = $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'ops-one@example.com',
      'recipient_two' => 'ops-two@example.com',
      'throttle_minutes' => 30,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.recipient_one', 'ops-one@example.com')
      ->assertJsonPath('data.recipient_two', 'ops-two@example.com')
      ->assertJsonPath('data.throttle_minutes', 30);

    $settings = ProxyAlertSetting::current();
    expect($settings->recipient_one)->toBe('ops-one@example.com')
      ->and($settings->recipient_two)->toBe('ops-two@example.com')
      ->and($settings->throttle_minutes)->toBe(30);
  });

  it('validates recipient emails and throttle bounds', function () {
    actingAsApiUser(createApiUser(['admin']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'not-an-email',
      'recipient_two' => 'ops-one@example.com',
      'throttle_minutes' => 0,
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['recipient_one', 'throttle_minutes']);

    $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'ops-one@example.com',
      'recipient_two' => 'ops-one@example.com',
      'throttle_minutes' => 30,
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['recipient_two']);

    $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'ops-one@example.com',
      'recipient_two' => 'ops-two@example.com',
      'throttle_minutes' => 2000,
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['throttle_minutes']);
  });

  it('sends one test alert when configured and returns sent true', function () {
    Config::set('mail.default', 'array');
    actingAsApiUser(createApiUser(['admin']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'ops-one@example.com',
      'recipient_two' => 'ops-two@example.com',
      'throttle_minutes' => 60,
    ])->assertOk();

    $response = $this->postJson('/api/proxy-alert-settings/test');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('sent', true);

    Notification::assertSentOnDemand(
      ProxyErrorAlertNotification::class,
      fn (ProxyErrorAlertNotification $notification) => $notification->failureClass === 'test'
        && $notification->endpoint === 'proxy.alerts.test',
    );
    Notification::assertCount(1);
  });

  it('returns sent false when test alert is throttled', function () {
    Config::set('mail.default', 'array');
    actingAsApiUser(createApiUser(['admin']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipient_one' => 'ops-one@example.com',
      'recipient_two' => 'ops-two@example.com',
      'throttle_minutes' => 60,
    ]);

    $this->postJson('/api/proxy-alert-settings/test')->assertJsonPath('sent', true);
    $this->postJson('/api/proxy-alert-settings/test')->assertJsonPath('sent', false);

    Notification::assertCount(1);
  });

  it('returns 422 for test alert when recipients or mail are missing', function () {
    actingAsApiUser(createApiUser(['admin']));
    Config::set('mail.default', 'smtp');
    Config::set('mail.mailers.smtp.host', '');

    $this->postJson('/api/proxy-alert-settings/test')
      ->assertUnprocessable()
      ->assertJsonPath('success', false);

    Notification::assertNothingSent();
  });
});