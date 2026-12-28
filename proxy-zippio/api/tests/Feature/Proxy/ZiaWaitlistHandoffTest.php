<?php

use App\Models\ZiaServiceM8Connection;
use App\Models\ZiaSetting;
use App\Notifications\ZiaWaitlistInterestNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

function ziaWaitlistServiceM8ApiBase(): string
{
  return 'https://api.servicem8.com/api_1.0/';
}

function ziaWebsiteWaitlistVisitorId(): string
{
  return '550e8400-e29b-41d4-a716-446655440000';
}

/**
 * @return array<string, mixed>
 */
function websiteWaitlistPayload(array $overrides = []): array
{
  $visitorId = ziaWebsiteWaitlistVisitorId();

  return array_merge([
    'permission' => true,
    'name' => 'Alex Tradie',
    'business' => 'Alex Plumbing Pty Ltd',
    'email' => 'alex@example.test',
    'phone' => '0400 000 000',
    'website' => 'https://alexplumbing.test',
    'visitor_id' => $visitorId,
    'visitor_token' => ziaWebsiteVisitorToken($visitorId),
  ], $overrides);
}

describe('Zia waitlist handoff', function () {
  beforeEach(function () {
    Config::set('queue.default', 'sync');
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
      $decodedFilter = urldecode($path);

      if ($method === 'GET' && str_starts_with($path, 'company.json')) {
        if (str_contains($decodedFilter, "uuid eq 'company-new-uuid'")) {
          return Http::response([
            ['uuid' => 'company-new-uuid', 'badges' => '[]'],
          ], 200);
        }

        if (str_contains($decodedFilter, "email eq 'alex@example.test'")) {
          return Http::response([], 200);
        }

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

      if ($method === 'POST' && $path === 'job.json') {
        return Http::response('', 200, ['x-record-uuid' => 'job-waitlist-uuid']);
      }

      if ($method === 'POST' && $path === 'jobcontact.json') {
        return Http::response('', 200);
      }

      return Http::response('unexpected', 500);
    });
  }

  it('emails waitlist details and writes ServiceM8 quote job and badge on website waitlist', function () {
    Carbon::setTestNow('2026-06-15 10:30:00');

    Notification::fake();
    fakeSuccessfulServiceM8WaitlistWrites();

    $payload = websiteWaitlistPayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), $payload);

    $response->assertOk()
      ->assertJsonPath('message', fn ($value) => is_string($value) && $value !== '');

    $expectedDate = now()->format('Y-m-d H:i:s T');

    Notification::assertSentOnDemand(
      ZiaWaitlistInterestNotification::class,
      function (ZiaWaitlistInterestNotification $notification, array $channels, object $notifiable) use ($expectedDate) {
        expect($notifiable->routes['mail'] ?? null)->toBe('waitlist-inbox@zippio.test');
        $mail = $notification->toMail($notifiable);
        $rendered = $mail->render();

        return str_contains($rendered, 'Alex Tradie')
          && str_contains($rendered, 'Alex Plumbing Pty Ltd')
          && str_contains($rendered, 'alex@example.test')
          && str_contains($rendered, '0400 000 000')
          && str_contains($rendered, 'https://alexplumbing.test')
          && str_contains($rendered, $expectedDate);
      },
    );

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'job.json') || $request->method() !== 'POST') {
        return false;
      }

      $body = $request->data();
      expect($body['company_uuid'] ?? null)->toBe('company-new-uuid');
      expect($body['status'] ?? null)->toBe('Quote');
      expect($body['job_description'] ?? '')->toContain('Alex Plumbing Pty Ltd');
      expect($body['job_description'] ?? '')->not->toContain('Alex Tradie');

      return true;
    });

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'jobcontact.json') || $request->method() !== 'POST') {
        return false;
      }

      $body = $request->data();
      expect($body['job_uuid'] ?? null)->toBe('job-waitlist-uuid');
      expect($body['type'] ?? null)->toBe('JOB');
      expect($body['first'] ?? null)->toBe('Alex');
      expect($body['email'] ?? null)->toBe('alex@example.test');
      expect($body['mobile'] ?? null)->toBe('0400 000 000');
      expect($body)->not->toHaveKey('phone');

      return true;
    });

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'company.json') || $request->method() !== 'POST') {
        return false;
      }

      $body = $request->data();
      if (! array_key_exists('badges', $body)) {
        return false;
      }

      $badges = $body['badges'] ?? '';
      expect($badges)->toContain('badge-waitlist-uuid');

      return true;
    });

    Carbon::setTestNow();
  });

  it('rejects website waitlist without a valid visitor token', function () {
    Notification::fake();
    Http::fake();

    $payload = websiteWaitlistPayload([
      'visitor_token' => str_repeat('a', 64),
    ]);

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), $payload)
      ->assertForbidden();

    Notification::assertNothingSent();
    Http::assertNotSent(fn ($request) => str_starts_with($request->url(), ziaWaitlistServiceM8ApiBase()));
  });

  it('does not write onto a ServiceM8 company matched only by business name', function () {
    Notification::fake();

    Http::fake(function ($request) {
      $url = $request->url();
      $apiBase = ziaWaitlistServiceM8ApiBase();
      if (! str_starts_with($url, $apiBase)) {
        return Http::response('not found', 404);
      }

      $path = str_replace($apiBase, '', $url);
      $method = $request->method();
      $decoded = urldecode($path);

      if ($method === 'GET' && str_starts_with($path, 'company.json')) {
        if (str_contains($decoded, "name eq 'Alex Plumbing Pty Ltd'")) {
          return Http::response([
            ['uuid' => 'company-existing-name-only', 'badges' => '[]'],
          ], 200);
        }

        if (str_contains($decoded, "email eq 'alex@example.test'")) {
          return Http::response([], 200);
        }
      }

      if ($method === 'GET' && str_starts_with($path, 'badge.json')) {
        return Http::response([
          ['uuid' => 'badge-waitlist-uuid', 'name' => 'Zia waitlist'],
        ], 200);
      }

      if ($method === 'POST' && $path === 'company.json') {
        return Http::response('', 200, ['x-record-uuid' => 'company-new-lead-uuid']);
      }

      if ($method === 'POST' && $path === 'job.json') {
        return Http::response('', 200, ['x-record-uuid' => 'job-waitlist-uuid']);
      }

      if ($method === 'POST' && $path === 'jobcontact.json') {
        return Http::response('', 200);
      }

      return Http::response('unexpected', 500);
    });

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), websiteWaitlistPayload())
      ->assertOk();

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'job.json')) {
        return false;
      }

      return ($request->data()['company_uuid'] ?? null) === 'company-new-lead-uuid';
    });

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'job.json')) {
        return false;
      }

      return ($request->data()['company_uuid'] ?? null) !== 'company-existing-name-only';
    });
  });

  it('logs ServiceM8 failure when waitlist badge merge fails', function () {
    Notification::fake();
    Log::spy();

    Http::fake(function ($request) {
      $url = $request->url();
      $apiBase = ziaWaitlistServiceM8ApiBase();
      if (! str_starts_with($url, $apiBase)) {
        return Http::response('not found', 404);
      }

      $path = str_replace($apiBase, '', $url);
      $method = $request->method();
      $decoded = urldecode($path);

      if ($method === 'GET' && str_starts_with($path, 'company.json')) {
        if (str_contains($decoded, "email eq 'alex@example.test'")) {
          return Http::response([
            ['uuid' => 'company-by-email', 'badges' => json_encode(['badge-keep-uuid'], JSON_THROW_ON_ERROR)],
          ], 200);
        }

        if (str_contains($decoded, "uuid eq 'company-by-email'")) {
          return Http::response([
            ['uuid' => 'company-by-email', 'badges' => json_encode(['badge-keep-uuid'], JSON_THROW_ON_ERROR)],
          ], 200);
        }
      }

      if ($method === 'GET' && str_starts_with($path, 'badge.json')) {
        return Http::response([
          ['uuid' => 'badge-waitlist-uuid', 'name' => 'Zia waitlist'],
        ], 200);
      }

      if ($method === 'POST' && $path === 'company.json') {
        return Http::response('badge update failed', 500);
      }

      return Http::response('unexpected', 500);
    });

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), websiteWaitlistPayload())
      ->assertOk();

    Notification::assertSentOnDemand(ZiaWaitlistInterestNotification::class);
    Http::assertNotSent(fn ($request) => $request->method() === 'POST' && str_contains($request->url(), 'job.json'));
    Log::shouldHaveReceived('error')->withArgs(function ($message) {
      return $message === 'zia_waitlist_servicem8_failed';
    });
  });

  it('merges waitlist badge onto an existing company matched by email', function () {
    Notification::fake();

    Http::fake(function ($request) {
      $url = $request->url();
      $apiBase = ziaWaitlistServiceM8ApiBase();
      if (! str_starts_with($url, $apiBase)) {
        return Http::response('not found', 404);
      }

      $path = str_replace($apiBase, '', $url);
      $method = $request->method();
      $decoded = urldecode($path);

      if ($method === 'GET' && str_starts_with($path, 'company.json')) {
        if (str_contains($decoded, "email eq 'alex@example.test'")) {
          return Http::response([
            ['uuid' => 'company-by-email', 'badges' => json_encode(['badge-keep-uuid'], JSON_THROW_ON_ERROR)],
          ], 200);
        }

        if (str_contains($decoded, "uuid eq 'company-by-email'")) {
          return Http::response([
            ['uuid' => 'company-by-email', 'badges' => json_encode(['badge-keep-uuid'], JSON_THROW_ON_ERROR)],
          ], 200);
        }
      }

      if ($method === 'GET' && str_starts_with($path, 'badge.json')) {
        return Http::response([
          ['uuid' => 'badge-waitlist-uuid', 'name' => 'Zia waitlist'],
        ], 200);
      }

      if ($method === 'POST' && $path === 'company.json') {
        $body = $request->data();
        $badges = $body['badges'] ?? '';
        expect($badges)->toContain('badge-keep-uuid');
        expect($badges)->toContain('badge-waitlist-uuid');

        return Http::response('', 200);
      }

      if ($method === 'POST' && $path === 'job.json') {
        return Http::response('', 200, ['x-record-uuid' => 'job-waitlist-uuid']);
      }

      if ($method === 'POST' && $path === 'jobcontact.json') {
        return Http::response('', 200);
      }

      return Http::response('unexpected', 500);
    });

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), websiteWaitlistPayload())
      ->assertOk();

    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_contains($request->url(), 'company.json'));
    Http::assertNotSent(function ($request) {
      if (! str_contains($request->url(), 'company.json') || $request->method() !== 'POST') {
        return false;
      }

      return ($request->data()['name'] ?? null) === 'Alex Plumbing Pty Ltd';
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

    $payload = websiteWaitlistPayload();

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

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteWaitlistPath(), websiteWaitlistPayload())
      ->assertOk();

    Notification::assertSentOnDemand(
      ZiaWaitlistInterestNotification::class,
      fn ($notification, $channels, $notifiable) => ($notifiable->routes['mail'] ?? null) === 'custom-waitlist@example.test',
    );
  });
});