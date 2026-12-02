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

function configureProxyAlertRecipients(): ProxyAlertSetting
{
  $settings = ProxyAlertSetting::current();
  $settings->recipient_one = 'ops-one@example.com';
  $settings->recipient_two = 'ops-two@example.com';
  $settings->throttle_minutes = 60;
  $settings->save();

  return $settings->fresh();
}

describe('ProxyErrorAlertService', function () {
  it('queues one on-demand notification to both recipients', function () {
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
        return $notification->failureClass === 'http_5xx'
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

  it('skips when either recipient is empty and does not set throttle', function () {
    Config::set('mail.default', 'array');
    $settings = ProxyAlertSetting::current();
    $settings->recipient_one = 'ops-one@example.com';
    $settings->recipient_two = null;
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

    Notification::shouldReceive('route')->andThrow(new RuntimeException('queue failed'));

    $service->maybeNotify('proxy/google/autocomplete', 'http_5xx', 'Failure', 'req-1');

    expect(Cache::has($key))->toBeFalse();
  });
});