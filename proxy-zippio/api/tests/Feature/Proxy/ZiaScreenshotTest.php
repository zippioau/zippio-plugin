<?php

use App\Models\ZiaChatLog;
use App\Models\ZiaKnowledgePack;
use App\Models\ZiaSetting;
use App\Services\ZiaMessageCapService;
use App\Support\ZiaScreenshot;
use Illuminate\Support\Facades\Http;

function ziaScreenshotTinyPngBase64(): string
{
  return 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
}

describe('ZiaScreenshot validation and Claude image turn', function () {

  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureZiaSettings();
    fakeFreemiusApiForInstall();

    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.8',
      'body' => 'Screenshot pack',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback marketing pack',
      'is_fallback' => true,
    ]);
  });

  function fakeClaudeForScreenshot(): void
  {
    Http::fake(function ($request) {
      $url = $request->url();

      if (str_contains($url, 'api.freemius.com')) {
        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($url, 'api.anthropic.com')) {
        return Http::response([
          'content' => [
            ['type' => 'text', 'text' => 'I can see your screenshot.'],
          ],
        ], 200);
      }

      return Http::response('not found', 404);
    });
  }

  function pluginPayloadWithScreenshot(array $screenshot, array $overrides = []): array
  {
    return array_merge([
      'message' => 'Here is my screen',
      'plugin_version' => '1.0.8',
      'cap_mode' => 'setup',
      'context' => [],
      'history' => [],
      'screenshot' => $screenshot,
    ], $overrides);
  }

  it('accepts a valid PNG screenshot on plugin chat and forwards an image block to Claude', function () {
    fakeClaudeForScreenshot();

    $payload = pluginPayloadWithScreenshot([
      'media_type' => 'image/png',
      'data' => ziaScreenshotTinyPngBase64(),
    ]);

    $response = $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    );

    $response->assertOk()
      ->assertJsonPath('reply', 'I can see your screenshot.');

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'api.anthropic.com')) {
        return false;
      }

      $messages = $request->data()['messages'] ?? [];
      $last = is_array($messages) ? end($messages) : null;
      if (! is_array($last) || ($last['role'] ?? '') !== 'user') {
        return false;
      }

      $content = $last['content'] ?? null;
      if (! is_array($content)) {
        return false;
      }

      $hasImage = false;
      $hasText = false;
      foreach ($content as $block) {
        if (! is_array($block)) {
          continue;
        }

        if (($block['type'] ?? '') === 'image') {
          $source = $block['source'] ?? [];
          $hasImage = is_array($source)
            && ($source['type'] ?? '') === 'base64'
            && ($source['media_type'] ?? '') === 'image/png'
            && is_string($source['data'] ?? null)
            && $source['data'] !== '';
        }

        if (($block['type'] ?? '') === 'text' && ($block['text'] ?? '') === 'Here is my screen') {
          $hasText = true;
        }
      }

      return $hasImage && $hasText;
    });

    $log = ZiaChatLog::query()->first();
    expect($log)->not->toBeNull()
      ->and($log->transcript['screenshot_attached'] ?? null)->toBeTrue()
      ->and($log->transcript['user_message'] ?? '')->toBe('Here is my screen')
      ->and(json_encode($log->transcript))->not->toContain(ziaScreenshotTinyPngBase64());
  });

  it('accepts a valid screenshot on website chat', function () {
    configureZiaSettings([
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);
    fakeClaudeForScreenshot();

    $visitorId = '550e8400-e29b-41d4-a716-446655440000';
    $payload = [
      'visitor_id' => $visitorId,
      'visitor_token' => ziaWebsiteVisitorToken($visitorId),
      'message' => 'Can you read this?',
      'history' => [],
      'screenshot' => [
        'media_type' => 'image/png',
        'data' => ziaScreenshotTinyPngBase64(),
      ],
    ];

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload)
      ->assertOk();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('rejects disallowed media types', function () {
    Http::fake();

    $payload = pluginPayloadWithScreenshot([
      'media_type' => 'image/gif',
      'data' => ziaScreenshotTinyPngBase64(),
    ]);

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertStatus(422);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('rejects oversize website screenshot base64 before decoding the payload', function () {
    configureZiaSettings([
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);
    Http::fake();

    $visitorId = '550e8400-e29b-41d4-a716-446655440000';
    $payload = [
      'visitor_id' => $visitorId,
      'visitor_token' => ziaWebsiteVisitorToken($visitorId),
      'message' => 'Huge shot',
      'screenshot' => [
        'media_type' => 'image/png',
        'data' => str_repeat('A', ZiaScreenshot::MAX_BASE64_LENGTH + 1),
      ],
    ];

    $this->withHeader('Origin', 'https://zippio.com.au')
      ->postJson(proxyZiaWebsiteChatPath(), $payload)
      ->assertStatus(422);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('rejects screenshots larger than 5 MB', function () {
    Http::fake();

    $oversized = base64_encode("\x89PNG\r\n\x1a\n".str_repeat('a', ZiaScreenshot::MAX_BYTES));

    $payload = pluginPayloadWithScreenshot([
      'media_type' => 'image/png',
      'data' => $oversized,
    ]);

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertStatus(422);
  });

  it('counts a screenshot turn as one message against the daily cap', function () {
    configureZiaSettings(['plugin_setup_daily_cap' => 1]);
    fakeClaudeForScreenshot();

    $payload = pluginPayloadWithScreenshot([
      'media_type' => 'image/png',
      'data' => ziaScreenshotTinyPngBase64(),
    ]);

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertOk();

    $second = pluginPayloadWithScreenshot([
      'media_type' => 'image/png',
      'data' => ziaScreenshotTinyPngBase64(),
    ], ['message' => 'Another one']);

    $this->postJson(
      proxyZiaPluginChatPath(),
      $second,
      ziaPluginChatAuthHeaders($second),
    )->assertStatus(429);

    expect(ZiaChatLog::query()->count())->toBe(1)
      ->and(ZiaChatLog::query()->first()->cap_bucket)->toBe(ZiaMessageCapService::BUCKET_PLUGIN_SETUP);
  });
});