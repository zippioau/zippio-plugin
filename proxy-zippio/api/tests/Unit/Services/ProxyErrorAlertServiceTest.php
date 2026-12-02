<?php

use App\Models\ProxyAlertSetting;
use App\Models\SmtpSetting;
use App\Notifications\ProxyErrorAlertNotification;
use App\Services\ProxyErrorAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
  Cache::flush();
  Notification::fake();
});

afterEach(function () {
  Mockery::close();
  Notification::fake();
});

function configureProxyAlertRecipients(array $recipients = ['ops-one@example.com', 'ops-two@example.com']): ProxyAlertSetting
{
  $settings = ProxyAlertSetting::current();
  $settings->recipients = $recipients;
  $settings->throttle_minutes = 60;
  $settings->save();

  return $settings->fresh();
}

describe('ProxyErrorAlertService', function () {
  it('queues one on-demand notification to all configured recipients', function () {
    Config::set('mail.default', 'array');
    configureProxyAlertRecipients();

    app(ProxyErrorAlertService::class)->maybeNotify(
      'proxy/google/autocomplete',
      'http_5xx',
      'External proxy returned HTTP 502',
      'req-1',
    );

    Notification::assertSentOnDemand(
      ProxyErrorAlertNotification::class,
      function (ProxyErrorAlertNotification $notification, array $channels, object $notifiable) {
        return ($notifiable->routes['mail'] ?? null) === ['ops-one@example.com', 'ops-two@example.com']
          && $notification->failureClass === 'http_5xx'
          && $notification->endpoint === 'proxy/google/autocomplete'
          && $notification->requestId === 'req-1';
      }
    );

    Notification::assertCount(1);
  });

  it('throttles duplicate endpoint and failure class inside the window', function () {
    Config::set('mail.default', 'array');
    configureProxyAlertRecipients();

    $service = app(ProxyErrorAlertService::class);
    $service->maybeNotify('proxy/google/autocomplete', 'http_5xx', 'First', 'req-1');
    $service->maybeNotify('proxy/google/autocomplete', 'http_5xx', 'Second', 'req-2');

    Notification::assertCount(1);
  });

  it('sends for a different endpoint or failure class', function () {
    Config::set('mail.default', 'array');
    configureProxyAlertRecipients();

    $service = app(ProxyErrorAlertService::class);
    $service->maybeNotify('proxy/google/autocomplete', 'http_5xx', 'First', 'req-1');
    $service->maybeNotify('proxy/google/place-details', 'http_5xx', 'Second', 'req-2');
    $service->maybeNotify('proxy/google/autocomplete', 'unhandled_exception', 'Third', 'req-3');

    Notification::assertCount(3);
  });

  it('queues a notification when only one recipient is configured', function () {
    Config::set('mail.default', 'array');
    configureProxyAlertRecipients(['solo@example.com']);

    app(ProxyErrorAlertService::class)->maybeNotify(
      'proxy/google/autocomplete',
      'http_5xx',
      'Failure',
      'req-solo',
    );

    Notification::assertSentOnDemand(
      ProxyErrorAlertNotification::class,
      fn (ProxyErrorAlertNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === ['solo@example.com'],
    );
  });

  it('skips when no recipients are configured and does not set throttle', function () {
    Config::set('mail.default', 'array');
    $settings = ProxyAlertSetting::current();
    $settings->recipients = [];
    $settings->save();

    $service = app(ProxyErrorAlertService::class);
    $key = $service->throttleCacheKey('proxy/google/autocomplete', 'http_5xx');

    $service->maybeNotify('proxy/google/autocomplete', 'http_5xx', 'Failure', 'req-1');

    Notification::assertNothingSent();
    expect(Cache::has($key))->toBeFalse();
  });

  it('skips when mail is not configured', function () {
    Log::spy();
    Config::set('mail.default', 'smtp');
    Config::set('mail.mailers.smtp.host', '');
    SmtpSetting::current();

    $settings = configureProxyAlertRecipients();

    app(ProxyErrorAlertService::class)->maybeNotify(
      'proxy/google/autocomplete',
      'http_5xx',
      'Failure',
      'req-1',
    );

    Notification::assertNothingSent();
    Log::shouldHaveReceived('warning')->once();
    expect($settings->throttle_minutes)->toBe(60);
  });

  it('does not set throttle key when notification enqueue throws', function () {
    Config::set('mail.default', 'array');
    configureProxyAlertRecipients();

    $service = app(ProxyErrorAlertService::class);
    $key = $service->throttleCacheKey('proxy/google/autocomplete', 'http_5xx');

    Notification::swap(new class
    {
      public function route($channel, $recipients)
      {
        throw new RuntimeException('queue failed');
      }
    });

    try {
      $service->maybeNotify('proxy/google/autocomplete', 'http_5xx', 'Failure', 'req-1');
    } finally {
      Notification::fake();
    }

    expect(Cache::has($key))->toBeFalse();
  });

  it('logs redacted safe message context without secret fixtures', function () {
    Log::spy();
    Config::set('mail.default', 'array');
    configureProxyAlertRecipients();

    $fixture = implode(' ', [
      'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9',
      'AIzaSyDummydummykeydummykeydummy01',
      'client_secret=super-secret-value',
      'code=oauth-auth-code-value',
      'refresh_token=long-refresh-token-value',
    ]);

    app(ProxyErrorAlertService::class)->maybeNotify(
      'proxy/google/place-details',
      'http_5xx',
      $fixture,
      'req-log-1',
    );

    Log::shouldHaveReceived('error')
      ->with('Proxy external failure', \Mockery::on(function (array $context) {
        return $context['request_id'] === 'req-log-1'
          && $context['endpoint'] === 'proxy/google/place-details'
          && $context['failure_class'] === 'http_5xx'
          && str_contains($context['safe_message'], 'Bearer [REDACTED]')
          && ! str_contains($context['safe_message'], 'super-secret-value')
          && ! str_contains($context['safe_message'], 'oauth-auth-code-value');
      }))
      ->once();
  });
});