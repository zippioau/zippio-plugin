<?php

use App\Models\ZiaChatLog;
use App\Models\ZiaKnowledgePack;
use App\Models\ZiaSetting;
use App\Services\ZiaMessageCapService;
use App\Support\ZiaScreenshot;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

function ziaScreenshotTinyPngBytes(): string
{
  return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true) ?: '';
}

function ziaPostPluginChatMultipart(array $fieldOverrides = [], ?string $pngBytes = null): \Illuminate\Testing\TestResponse
{
  $png = $pngBytes ?? ziaScreenshotTinyPngBytes();
  $fields = array_merge([
    'message' => 'Here is my screen',
    'plugin_version' => '1.0.8',
    'cap_mode' => 'setup',
    'context' => '[]',
    'history' => '[]',
  ], $fieldOverrides);

  $upload = UploadedFile::fake()->createWithContent('screen.png', $png);
  $headers = ziaPluginChatMultipartAuthHeaders();

  return test()->post(
    proxyZiaPluginChatPath(),
    [
      'message' => $fields['message'],
      'plugin_version' => $fields['plugin_version'],
      'cap_mode' => $fields['cap_mode'],
      'context' => json_decode((string) $fields['context'], true),
      'history' => json_decode((string) $fields['history'], true),
      'screenshot' => $upload,
    ],
    $headers,
  );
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

  it('accepts a valid PNG screenshot on plugin chat and forwards an image block to Claude', function () {
    fakeClaudeForScreenshot();

    $png = ziaScreenshotTinyPngBytes();
    $response = ziaPostPluginChatMultipart([], $png);

    $response->assertOk()
      ->assertJsonPath('reply', 'I can see your screenshot.');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));

    $log = ZiaChatLog::query()->first();
    expect($log)->not->toBeNull()
      ->and($log->transcript['screenshot_attached'] ?? null)->toBeTrue()
      ->and($log->transcript['user_message'] ?? '')->toBe('Here is my screen')
      ->and(json_encode($log->transcript))->not->toContain(base64_encode($png));
  });

  it('accepts a valid screenshot on website chat', function () {
    configureZiaSettings([
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);
    fakeClaudeForScreenshot();

    $visitorId = '550e8400-e29b-41d4-a716-446655440000';

    $this->withHeaders([
      'Origin' => 'https://zippio.com.au',
      'Accept' => 'application/json',
    ])->post(proxyZiaWebsiteChatPath(), [
      'visitor_id' => $visitorId,
      'visitor_token' => ziaWebsiteVisitorToken($visitorId),
      'message' => 'Can you read this?',
      'history' => '[]',
      'screenshot' => UploadedFile::fake()->createWithContent('screen.png', ziaScreenshotTinyPngBytes()),
    ])->assertOk();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('rejects disallowed media types', function () {
    Http::fake();

    $headers = ziaPluginChatMultipartAuthHeaders();

    $this->post(
      proxyZiaPluginChatPath(),
      [
        'message' => 'Here is my screen',
        'plugin_version' => '1.0.8',
        'cap_mode' => 'setup',
        'context' => [],
        'history' => [],
        'screenshot' => UploadedFile::fake()->createWithContent('screen.gif', ziaScreenshotTinyPngBytes()),
      ],
      $headers,
    )->assertStatus(422);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('rejects oversize website screenshot uploads', function () {
    configureZiaSettings([
      'marketing_cors_origins' => ['https://zippio.com.au'],
    ]);
    Http::fake();

    $visitorId = '550e8400-e29b-41d4-a716-446655440000';
    $oversized = "\x89PNG\r\n\x1a\n".str_repeat('a', ZiaScreenshot::MAX_BYTES);

    $this->withHeaders([
      'Origin' => 'https://zippio.com.au',
      'Accept' => 'application/json',
    ])->post(proxyZiaWebsiteChatPath(), [
      'visitor_id' => $visitorId,
      'visitor_token' => ziaWebsiteVisitorToken($visitorId),
      'message' => 'Huge shot',
      'screenshot' => UploadedFile::fake()->createWithContent('big.png', $oversized),
    ])->assertStatus(422);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('rejects screenshots larger than 5 MB', function () {
    Http::fake();

    $oversized = "\x89PNG\r\n\x1a\n".str_repeat('a', ZiaScreenshot::MAX_BYTES + 1);
    $headers = ziaPluginChatMultipartAuthHeaders();

    $this->post(
      proxyZiaPluginChatPath(),
      [
        'message' => 'Here is my screen',
        'plugin_version' => '1.0.8',
        'cap_mode' => 'setup',
        'context' => [],
        'history' => [],
        'screenshot' => UploadedFile::fake()->createWithContent('big.png', $oversized),
      ],
      $headers,
    )->assertStatus(422);
  });

  it('counts a screenshot turn as one message against the daily cap', function () {
    configureZiaSettings(['plugin_setup_daily_cap' => 1]);
    fakeClaudeForScreenshot();

    ziaPostPluginChatMultipart()->assertOk();

    ziaPostPluginChatMultipart(['message' => 'Another one'])->assertStatus(429);

    expect(ZiaChatLog::query()->count())->toBe(1)
      ->and(ZiaChatLog::query()->first()->cap_bucket)->toBe(ZiaMessageCapService::BUCKET_PLUGIN_SETUP);
  });
});