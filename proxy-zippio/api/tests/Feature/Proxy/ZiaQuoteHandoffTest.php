<?php

use App\Models\ZiaServiceM8Connection;
use App\Notifications\ZiaWebsiteQuoteNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

describe('Zia website quote handoff', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureZiaSettings([
      'website_quote_recipients' => ['quotes-a@zippio.test', 'quotes-b@zippio.test'],
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);
    connectQuoteOperatorServiceM8();
  });

  function connectQuoteOperatorServiceM8(): void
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
  function baseQuotePayload(array $overrides = []): array
  {
    return array_merge([
      'name' => 'Sam Builder',
      'business' => 'Sam Builds Pty Ltd',
      'email' => 'sam@example.test',
      'phone' => '0411 111 111',
      'website' => 'https://sambuilds.test',
    ], $overrides);
  }

  function fakeSuccessfulServiceM8QuoteWrites(): void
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
          ['uuid' => 'badge-quote-uuid', 'name' => 'Website quote'],
        ], 200);
      }

      if ($method === 'POST' && $path === 'company.json') {
        return Http::response('', 200, ['x-record-uuid' => 'company-quote-uuid']);
      }

      if ($method === 'POST' && $path === 'job.json') {
        $body = $request->data();
        expect($body['company_uuid'] ?? null)->toBe('company-quote-uuid');
        expect($body['badges'] ?? '')->toContain('badge-quote-uuid');

        return Http::response('', 200, ['x-record-uuid' => 'job-quote-uuid']);
      }

      return Http::response('unexpected', 500);
    });
  }

  it('emails both quote destinations and creates a tagged ServiceM8 job', function () {
    Notification::fake();
    fakeSuccessfulServiceM8QuoteWrites();

    $payload = baseQuotePayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteQuotePath(), $payload);

    $response->assertOk()
      ->assertJsonPath('message', fn ($value) => is_string($value) && $value !== '');

    Notification::assertSentOnDemand(
      ZiaWebsiteQuoteNotification::class,
      function (ZiaWebsiteQuoteNotification $notification, array $channels, object $notifiable) {
        $routes = $notifiable->routes['mail'] ?? null;
        if (is_array($routes)) {
          return $routes === ['quotes-a@zippio.test', 'quotes-b@zippio.test'];
        }

        return false;
      },
    );
  });

  it('still sends emails and logs when ServiceM8 write fails', function () {
    Notification::fake();
    Log::spy();

    Http::fake(function ($request) {
      if (str_starts_with($request->url(), ziaWaitlistServiceM8ApiBase())) {
        return Http::response('boom', 500);
      }

      return Http::response('not found', 404);
    });

    $payload = baseQuotePayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteQuotePath(), $payload);

    $response->assertOk();
    Notification::assertSentOnDemand(ZiaWebsiteQuoteNotification::class);
    Log::shouldHaveReceived('error')->withArgs(function ($message) {
      return $message === 'zia_website_quote_servicem8_failed';
    });
  });
});