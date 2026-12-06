<?php

use App\Http\Middleware\AlertExternalProxyFailures;
use App\Models\ProxyAlertSetting;
use App\Notifications\ProxyErrorAlertNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

describe('AlertExternalProxyFailures middleware', function () {
  beforeEach(function () {
    Notification::fake();
    Cache::flush();
    Config::set('mail.default', 'array');

    $settings = ProxyAlertSetting::current();
    $settings->recipients = ['ops-one@example.com', 'ops-two@example.com'];
    $settings->save();
  });

  it('alerts unhandled_exception and rethrows', function () {
    $request = Request::create('/api/external/proxy/test-throw', 'GET');

    try {
      app(AlertExternalProxyFailures::class)->handle($request, function () {
        throw new RuntimeException('secret must not leak');
      });
      expect(false)->toBeTrue('Expected RuntimeException to be rethrown');
    } catch (RuntimeException $exception) {
      expect($exception->getMessage())->toBe('secret must not leak');
    }

    Notification::assertSentOnDemand(
      ProxyErrorAlertNotification::class,
      fn (ProxyErrorAlertNotification $notification) => $notification->failureClass === 'unhandled_exception'
        && $notification->endpoint === 'proxy/test-throw'
        && $notification->safeMessage === 'Unhandled exception (RuntimeException)',
    );
  });

  it('sets proxy_alert_request_id when missing', function () {
    $request = Request::create('/api/external/proxy/google/autocomplete', 'POST');

    $response = app(AlertExternalProxyFailures::class)->handle(
      $request,
      fn () => new Response('ok', 200),
    );

    expect($response->getStatusCode())->toBe(200)
      ->and($request->attributes->get('proxy_alert_request_id'))->not->toBeEmpty();
  });
});