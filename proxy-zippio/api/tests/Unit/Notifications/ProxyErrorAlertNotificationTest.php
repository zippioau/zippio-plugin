<?php

use App\Notifications\ProxyErrorAlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

describe('ProxyErrorAlertNotification', function () {
  it('is queued mail with retry configuration', function () {
    $notification = sampleProxyErrorAlertNotification();

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
      ->and($notification->tries)->toBe(3)
      ->and($notification->backoff)->toBe([60, 120, 300])
      ->and($notification->via(new \stdClass))->toBe(['mail']);
  });

  it('renders operational fields in the mail body', function () {
    $occurredAt = new \DateTimeImmutable('2026-12-02T02:30:00+00:00');
    $notification = new ProxyErrorAlertNotification(
      'req-uuid-123',
      'proxy/google/autocomplete',
      'http_5xx',
      'Google API is not configured',
      $occurredAt,
    );

    $mail = $notification->toMail(new \stdClass);
    $html = $mail->render();

    expect($mail->subject)->toBe('Zippio proxy error alert')
      ->and($html)->toContain('2026-12-02T02:30:00+00:00')
      ->and($html)->toContain('req-uuid-123')
      ->and($html)->toContain('proxy/google/autocomplete')
      ->and($html)->toContain('http_5xx')
      ->and($html)->toContain('Google API is not configured');
  });

  it('uses test subject and copy for failure class test', function () {
    $notification = new ProxyErrorAlertNotification(
      'req-test',
      'proxy.alerts.test',
      'test',
      'Force test alert.',
      new \DateTimeImmutable('2026-12-02T02:30:00+00:00'),
    );

    $mail = $notification->toMail(new \stdClass);
    $html = $mail->render();

    expect($mail->subject)->toBe('Zippio proxy error alert (test)')
      ->and($html)->toContain('This is a test proxy error alert')
      ->and($html)->toContain('No proxy failure occurred');
  });

  it('redacts secret-like substrings from the safe message before render', function () {
    $fixture = implode(' ', [
      'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9',
      'AIzaSyDummydummykeydummykeydummy01',
      'client_secret=super-secret-value',
      'code=oauth-auth-code-value',
      'refresh_token=long-refresh-token-value',
    ]);

    $notification = new ProxyErrorAlertNotification(
      'req-redact',
      'proxy/google/place-details',
      'http_5xx',
      $fixture,
      new \DateTimeImmutable('2026-12-02T02:30:00+00:00'),
    );

    $html = $notification->toMail(new \stdClass)->render();

    expect($html)->not->toContain('eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9')
      ->and($html)->not->toContain('AIzaSyDummydummykeydummykeydummy01')
      ->and($html)->not->toContain('super-secret-value')
      ->and($html)->not->toContain('oauth-auth-code-value')
      ->and($html)->not->toContain('long-refresh-token-value')
      ->and($html)->toContain('Bearer [REDACTED]')
      ->and($html)->toContain('[REDACTED]')
      ->and($html)->toContain('client_secret=[REDACTED]')
      ->and($html)->toContain('code=[REDACTED]')
      ->and($html)->toContain('refresh_token=[REDACTED]');
  });
});

function sampleProxyErrorAlertNotification(): ProxyErrorAlertNotification
{
  return new ProxyErrorAlertNotification(
    'req-sample',
    'proxy/google/autocomplete',
    'unhandled_exception',
    'Unhandled exception (RuntimeException)',
    new \DateTimeImmutable('2026-12-02T02:30:00+00:00'),
  );
}