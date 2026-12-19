<?php

use App\Models\ZiaServiceM8Connection;
use App\Models\ZiaSetting;
use App\Notifications\ZiaWaitlistInterestNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

function ziaWaitlistServiceM8ApiBase(): string
{
  return 'https://api.servicem8.com/api_1.0/';
}

describe('Zia waitlist handoff', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    fakeFreemiusApiForInstall();
    configureZiaSettings([
      'waitlist_email' => 'waitlist-inbox@zippio.test',
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);
    connectOperatorServiceM8();
  });

  function connectOperatorServiceM8(): void
  {
    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => 'operator-access-token',
      'refresh_token' => 'operator-refresh-token',
      'expires_at' => now()->addHour(),
    ]);
    $connection->save();
  }

  /**
   * @return array<string, mixed>
   */
  function baseWaitlistPayload(array $overrides = []): array
  {
    return array_merge([
      'permission' => true,
      'name' => 'Alex Tradie',
      'business' => 'Alex Plumbing Pty Ltd',
      'email' => 'alex@example.test',
      'phone' => '0400 000 000',
      'website' => 'https://alexplumbing.test',
    ], $overrides);
  }

  function fakeSuccessfulServiceM8WaitlistWrites(): void
  {
    Http::fake(function ($request) {
      $url = $request->url();
      $apiBase = ziaWaitlistServiceM8ApiBase();
      if (! str_starts_with($url, $apiBase)) {
        return Http::response('not found', 404);
      }

      $path = str_replace($apiBase, '', $url);
      $method = $request->method();

      if ($method === 'GET' && str_starts_with($path, 'company.json')) {
        return Http::response([], 200);
      }

      if ($method === 'GET' && str_starts_with($path, 'badge.json')) {
        return Http::response([
          ['uuid' => 'badge-waitlist-uuid', 'name' => 'Zia waitlist'],
        ], 200);
      }

      if ($method === 'POST' && $path === 'company.json') {
        return Http::response('', 200, ['x-record-uuid' => 'company-new-uuid']);
      }

      if ($method === 'POST' && $path === 'note.json') {
        return Http::response('', 200);
      }

      return Http::response('unexpected', 500);
    });
  }

  it('emails waitlist details and writes ServiceM8 note and badge on website waitlist', function () {
    Notification::fake();
    fakeSuccessfulServiceM8WaitlistWrites();

    $payload = baseWaitlistPayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), $payload);

    $response->assertOk()
      ->assertJsonPath('message', fn ($value) => is_string($value) && $value !== '');

    Notification::assertSentOnDemand(
      ZiaWaitlistInterestNotification::class,
      function (ZiaWaitlistInterestNotification $notification, array $channels, object $notifiable) {
        expect($notifiable->routes['mail'] ?? null)->toBe('waitlist-inbox@zippio.test');
        $mail = $notification->toMail($notifiable);
        $rendered = $mail->render();

        return str_contains($rendered, 'Alex Tradie')
          && str_contains($rendered, 'Alex Plumbing Pty Ltd')
          && str_contains($rendered, 'alex@example.test')
          && str_contains($rendered, '0400 000 000')
          && str_contains($rendered, 'https://alexplumbing.test');
      },
    );

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'note.json')) {
        return false;
      }

      $body = $request->data();
      expect($body['related_object_uuid'] ?? null)->toBe('company-new-uuid');
      expect($body['note'] ?? '')->toContain('Alex Tradie');

      return true;
    });
  });

  it('accepts plugin waitlist with install authentication', function () {
    Notification::fake();
    fakeSuccessfulServiceM8WaitlistWrites();

    $payload = baseWaitlistPayload();

    $response = $this->postJson(
      proxyZiaPluginWaitlistPath(),
      $payload,
      ziaPluginWaitlistAuthHeaders($payload),
    );

    $response->assertOk();
    Notification::assertSentOnDemand(ZiaWaitlistInterestNotification::class);
  });

  it('still sends email and logs when ServiceM8 write fails', function () {
    Notification::fake();
    Log::spy();

    Http::fake(function ($request) {
      if (str_starts_with($request->url(), ziaWaitlistServiceM8ApiBase())) {
        return Http::response('boom', 500);
      }

      return Http::response('not found', 404);
    });

    $payload = baseWaitlistPayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), $payload);

    $response->assertOk();
    Notification::assertSentOnDemand(ZiaWaitlistInterestNotification::class);
    Log::shouldHaveReceived('error')->withArgs(function ($message, $context) {
      return $message === 'zia_waitlist_servicem8_failed'
        && is_array($context);
    });
  });

  it('uses the waitlist inbox from Zia settings', function () {
    configureZiaSettings(['waitlist_email' => 'custom-waitlist@example.test']);
    connectOperatorServiceM8();
    Notification::fake();
    fakeSuccessfulServiceM8WaitlistWrites();

    $payload = baseWaitlistPayload();

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), $payload)
      ->assertOk();

    Notification::assertSentOnDemand(
      ZiaWaitlistInterestNotification::class,
      fn ($notification, $channels, $notifiable) => ($notifiable->routes['mail'] ?? null) === 'custom-waitlist@example.test',
    );
  });
});