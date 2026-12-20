<?php

use App\Models\ZiaSetting;
use App\Services\ZiaLlm\OpenAiChatCompletionsChatDriver;
use Illuminate\Support\Facades\Http;

describe('OpenAiChatCompletionsChatDriver', function () {
  it('maps system blocks and screenshot turns to chat completions requests', function () {
    $settings = new ZiaSetting([
      'claude_api_key' => 'openai-test-key',
      'llm_api_url' => 'https://api.example.com/v1/chat/completions',
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS,
    ]);

    Http::fake([
      'https://api.example.com/v1/chat/completions' => Http::response([
        'choices' => [
          ['message' => ['role' => 'assistant', 'content' => 'Vision OK']],
        ],
      ], 200),
    ]);

    $driver = new OpenAiChatCompletionsChatDriver;

    $reply = $driver->complete(
      $settings,
      'gpt-4o-mini',
      [
        ['type' => 'text', 'text' => 'System one', 'cache_control' => ['type' => 'ephemeral']],
        ['type' => 'text', 'text' => 'System two'],
      ],
      [
        ['role' => 'user', 'content' => 'Hi'],
        [
          'role' => 'user',
          'content' => [
            [
              'type' => 'image',
              'source' => [
                'type' => 'base64',
                'media_type' => 'image/png',
                'data' => 'abc123',
              ],
            ],
            ['type' => 'text', 'text' => 'What is this?'],
          ],
        ],
      ],
    );

    expect($reply)->toBe('Vision OK');

    Http::assertSent(function ($request) {
      $data = $request->data();
      $messages = $data['messages'] ?? [];

      if (($messages[0]['role'] ?? '') !== 'system' || ($messages[0]['content'] ?? '') !== "System one\n\nSystem two") {
        return false;
      }

      $last = $messages[array_key_last($messages)] ?? [];
      $content = $last['content'] ?? null;
      if (! is_array($content)) {
        return false;
      }

      $hasImage = false;
      foreach ($content as $part) {
        if (
          is_array($part)
          && ($part['type'] ?? '') === 'image_url'
          && str_starts_with((string) ($part['image_url']['url'] ?? ''), 'data:image/png;base64,abc123')
        ) {
          $hasImage = true;
        }
      }

      return $hasImage
        && ($data['model'] ?? null) === 'gpt-4o-mini'
        && $request->hasHeader('Authorization', 'Bearer openai-test-key');
    });
  });
});