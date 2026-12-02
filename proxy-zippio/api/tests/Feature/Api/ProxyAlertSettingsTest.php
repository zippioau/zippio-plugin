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
          'recipients',
          'throttle_minutes',
          'updated_at',
        ],
      ]);
  });

  it('forbids users without update permission', function () {
    actingAsApiUser(createApiUser(['operator']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['ops-one@example.com'],
      'throttle_minutes' => 30,
    ])->assertForbidden();
  });

  it('updates settings for users with update permission', function () {
    actingAsApiUser(createApiUser(['admin']));

    $response = $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['ops-one@example.com', 'ops-two@example.com'],
      'throttle_minutes' => 30,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.recipients', ['ops-one@example.com', 'ops-two@example.com'])
      ->assertJsonPath('data.throttle_minutes', 30);

    $settings = ProxyAlertSetting::current();
    expect($settings->configuredRecipientEmails())->toBe(['ops-one@example.com', 'ops-two@example.com'])
      ->and($settings->throttle_minutes)->toBe(30);
  });

  it('accepts a single recipient', function () {
    actingAsApiUser(createApiUser(['admin']));

    $response = $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['solo@example.com'],
      'throttle_minutes' => 45,
    ]);

    $response->assertOk()
      ->assertJsonPath('data.recipients', ['solo@example.com']);

    expect(ProxyAlertSetting::current()->configuredRecipientEmails())->toBe(['solo@example.com']);
  });

  it('validates recipient emails and throttle bounds', function () {
    actingAsApiUser(createApiUser(['admin']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['not-an-email'],
      'throttle_minutes' => 0,
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['recipients.0', 'throttle_minutes']);

    $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['ops-one@example.com', 'ops-one@example.com'],
      'throttle_minutes' => 30,
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['recipients.1']);

    $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['ops-one@example.com'],
      'throttle_minutes' => 2000,
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['throttle_minutes']);
  });

  it('sends one test alert when configured and returns sent true', function () {
    Config::set('mail.default', 'array');
    actingAsApiUser(createApiUser(['admin']));

    $this->putJson('/api/proxy-alert-settings', [
      'recipients' => ['ops-one@example.com', 'ops-two@example.com'],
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
      'recipients' => ['ops-one@example.com'],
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