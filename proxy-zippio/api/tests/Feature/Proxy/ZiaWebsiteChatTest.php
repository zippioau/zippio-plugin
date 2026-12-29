<?php

use App\Models\ZiaChatLog;
use App\Models\ZiaKnowledgePack;
use App\Models\ZiaSetting;
use App\Services\ZiaMessageCapService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

describe('ZiaWebsiteChat public proxy', function () {
  beforeEach(function () {
    configureZiaSettings([
      'marketing_cors_origins' => ['https://zippio.com.au', 'http://localhost:8000'],
    ]);
    fakeFreemiusApiForInstall();

    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.8',
      'body' => 'Versioned plugin pack',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback marketing pack',
      'is_fallback' => true,
    ]);
  });

  function fakeWebsiteClaude(string $text = 'Website reply from Zia.'): void
  {
    Http::fake(function ($request) use ($text) {
      $url = $request->url();

      if (str_contains($url, 'api.freemius.com')) {
        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($url, 'api.anthropic.com')) {
        return Http::response([
          'content' => [
            ['type' => 'text', 'text' => $text],
          ],
        ], 200);
      }

      return Http::response('not found', 404);
    });
  }

  function baseWebsiteChatPayload(array $overrides = []): array
  {
    $visitorId = '550e8400-e29b-41d4-a716-446655440000';

    return array_merge([
      'visitor_id' => $visitorId,
      'visitor_token' => ziaWebsiteVisitorToken($visitorId),
      'message' => 'Will Zippio work on my site?',
      'history' => [],
    ], $overrides);
  }

  it('returns a Claude reply and logs the website channel', function () {
    fakeWebsiteClaude();

    $payload = baseWebsiteChatPayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload);

    $response->assertOk()
      ->assertJsonPath('reply', 'Website reply from Zia.')
      ->assertJsonPath('handoff', null)
      ->assertHeader('Access-Control-Allow-Origin', 'https://zippio.com.au');

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'api.anthropic.com')) {
        return false;
      }

      $systemText = json_encode($request->data()['system'] ?? []);

      return str_contains((string) $systemText, 'Fallback marketing pack')
        && str_contains((string) $systemText, 'Subscription monthly: AUD 19')
        && ! str_contains((string) $systemText, 'Versioned plugin pack');
    });

    $log = ZiaChatLog::query()->first();
    expect($log)->not->toBeNull()
      ->and($log->channel)->toBe(ZiaChatLog::CHANNEL_WEBSITE)
      ->and($log->visitor_id)->toBe('550e8400-e29b-41d4-a716-446655440000')
      ->and($log->cap_bucket)->toBe(ZiaMessageCapService::BUCKET_WEBSITE_VISITOR);
  });

  it('parses structured handoff from a JSON model payload on website chat', function () {
    $modelPayload = json_encode([
      'reply' => 'Want a quote for install help?',
      'handoff' => 'website_quote',
    ], JSON_THROW_ON_ERROR);

    Http::fake(function ($request) use ($modelPayload) {
      $url = $request->url();

      if (str_contains($url, 'api.freemius.com')) {
        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($url, 'api.anthropic.com')) {
        return Http::response([
          'content' => [
            ['type' => 'text', 'text' => $modelPayload],
          ],
        ], 200);
      }

      return Http::response('not found', 404);
    });

    $payload = baseWebsiteChatPayload();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload);

    $response->assertOk()
      ->assertJsonPath('reply', 'Want a quote for install help?')
      ->assertJsonPath('handoff', 'website_quote');

    $log = ZiaChatLog::query()->first();
    expect($log->transcript['assistant_reply'])->toBe('Want a quote for install help?');
  });

  it('refuses further messages when the per-visitor daily cap is reached', function () {
    configureZiaSettings(['website_daily_cap' => 1]);
    fakeWebsiteClaude();

    $payload = baseWebsiteChatPayload();

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload)
      ->assertOk();

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload);

    $response->assertStatus(429);
  });

  it('rejects website chat without a valid visitor token', function () {
    Http::fake();

    $payload = baseWebsiteChatPayload([
      'visitor_token' => str_repeat('a', 64),
    ]);

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload)
      ->assertForbidden();

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('does not reset the visitor cap when the client mints a new UUID locally', function () {
    configureZiaSettings(['website_daily_cap' => 1]);
    fakeWebsiteClaude();

    $originalVisitorId = '550e8400-e29b-41d4-a716-446655440000';
    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), baseWebsiteChatPayload())
      ->assertOk();

    $rotatedVisitorId = '660e8400-e29b-41d4-a716-446655440001';
    $payload = baseWebsiteChatPayload([
      'visitor_id' => $rotatedVisitorId,
      'visitor_token' => ziaWebsiteVisitorToken($originalVisitorId),
    ]);

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload)
      ->assertForbidden();

    expect(ZiaChatLog::query()->where('visitor_id', $rotatedVisitorId)->count())->toBe(0)
      ->and(ZiaChatLog::query()->where('visitor_id', $originalVisitorId)->count())->toBe(1);
  });

  it('reuses the same visitor id for website-config from one IP without a valid token', function () {
    $first = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath().'?visitor_id='.Str::uuid()->toString());

    $first->assertOk();
    $visitorId = $first->json('visitor_id');

    $second = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath().'?visitor_id='.Str::uuid()->toString());

    $second->assertOk()
      ->assertJsonPath('visitor_id', $visitorId)
      ->assertJsonPath('prices.price_wordpress_tune_up', '$299')
      ->assertJsonPath('prices.price_professional_install', '$299')
      ->assertJsonPath('prices.price_website_quote_from', '$1,500');
  });

  it('does not bypass the visitor cap via a fresh website-config UUID hint', function () {
    configureZiaSettings(['website_daily_cap' => 1]);
    fakeWebsiteClaude();

    $config = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath());

    $config->assertOk();

    $visitorId = (string) $config->json('visitor_id');
    $visitorToken = (string) $config->json('visitor_token');

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), [
        'visitor_id' => $visitorId,
        'visitor_token' => $visitorToken,
        'message' => 'First message',
        'history' => [],
      ])
      ->assertOk();

    $rotated = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath().'?visitor_id='.Str::uuid()->toString());

    $rotated->assertOk()
      ->assertJsonPath('visitor_id', $visitorId);

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), [
        'visitor_id' => (string) $rotated->json('visitor_id'),
        'visitor_token' => (string) $rotated->json('visitor_token'),
        'message' => 'Second message',
        'history' => [],
      ])
      ->assertStatus(429);
  });

  it('enforces the per-IP daily cap before calling Claude', function () {
    config(['zia.website_ip_daily_cap' => 1]);
    fakeWebsiteClaude();

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), baseWebsiteChatPayload())
      ->assertOk();

    $secondVisitor = '770e8400-e29b-41d4-a716-446655440002';
    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(
        proxyZiaWebsiteChatPath(),
        baseWebsiteChatPayload([
          'visitor_id' => $secondVisitor,
          'visitor_token' => ziaWebsiteVisitorToken($secondVisitor),
        ]),
      )
      ->assertStatus(429);
  });
});

describe('ZiaCors marketing origins', function () {
  beforeEach(function () {
    configureZiaSettings([
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);

    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback marketing pack',
      'is_fallback' => true,
    ]);
  });

  it('rejects disallowed Origin on chat requests', function () {
    Http::fake();

    $response = $this->withHeader('Origin', 'https://evil.example')
      ->postJson(proxyZiaWebsiteChatPath(), [
        'visitor_id' => '550e8400-e29b-41d4-a716-446655440000',
        'visitor_token' => ziaWebsiteVisitorToken('550e8400-e29b-41d4-a716-446655440000'),
        'message' => 'Hello',
      ]);

    $response->assertForbidden();

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('allows preflight for an allowlisted origin', function () {
    $response = $this->call(
      'OPTIONS',
      proxyZiaWebsiteChatPath(),
      [],
      [],
      [],
      [
        'HTTP_ORIGIN' => 'https://zippio.com.au',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
      ],
    );

    $response->assertNoContent()
      ->assertHeader('Access-Control-Allow-Origin', 'https://zippio.com.au')
      ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
  });

  it('exposes public widget config for allowlisted origins', function () {
    $checkoutUrl = 'https://checkout.freemius.com/zippio/';
    $contactUrl = 'https://zippio.com.au/contact/';

    configureZiaSettings([
      'support_email' => 'support@zippio.com.au',
      'install_checkout_url' => $checkoutUrl,
      'contact_url' => $contactUrl,
    ]);

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath());

    $response->assertOk()
      ->assertJsonPath('support_url', 'mailto:support@zippio.com.au')
      ->assertJsonPath('install_url', $checkoutUrl)
      ->assertJsonPath('contact_url', $contactUrl)
      ->assertJsonPath('websites_seo_url', ZiaSetting::DEFAULT_WEBSITES_SEO_URL)
      ->assertHeader('Access-Control-Allow-Origin', 'https://zippio.com.au');
  });

  it('exposes a custom websites_seo_url when configured', function () {
    $customUrl = 'https://zippio.com.au/custom-websites/';

    configureZiaSettings([
      'websites_seo_url' => $customUrl,
    ]);

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath());

    $response->assertOk()
      ->assertJsonPath('websites_seo_url', $customUrl);
  });

  it('returns an empty install_url when no checkout url is configured', function () {
    configureZiaSettings([
      'install_checkout_url' => null,
    ]);

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath());

    $response->assertOk()
      ->assertJsonPath('install_url', '');

    expect($response->json('install_url'))->not->toStartWith('mailto:');
  });

  it('returns an empty contact_url when no contact url is configured', function () {
    configureZiaSettings([
      'contact_url' => null,
    ]);

    $response = $this->withHeader('Origin', 'https://zippio.com.au')
      ->getJson(proxyZiaWebsiteConfigPath());

    $response->assertOk()
      ->assertJsonPath('contact_url', '');
  });
});