<?php

namespace App\Services\ZiaLlm;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Models\ZiaSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicMessagesChatDriver implements ZiaLlmChatDriver
{
  /**
   * @param  list<array<string, mixed>>  $systemBlocks
   * @param  list<array<string, mixed>>  $messages
   */
  public function complete(ZiaSetting $settings, string $modelId, array $systemBlocks, array $messages): string
  {
    $apiKey = $settings->claude_api_key;
    if (! is_string($apiKey) || $apiKey === '') {
      throw new ZiaChatNotConfiguredException;
    }

    $response = Http::withHeaders([
      'x-api-key' => $apiKey,
      'anthropic-version' => (string) config('zia.anthropic_version'),
      'content-type' => 'application/json',
    ])->timeout(60)->post($settings->resolveLlmApiUrl(), [
      'model' => $modelId,
      'max_tokens' => (int) config('zia.claude_max_output_tokens', 1024),
      'system' => $systemBlocks,
      'messages' => $messages,
    ]);

    if (! $response->successful()) {
      Log::warning('zia_chat.anthropic_request_failed', [
        'status' => $response->status(),
      ]);

      throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
    }

    $content = $response->json('content');
    if (! is_array($content)) {
      throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
    }

    foreach ($content as $block) {
      if (is_array($block) && ($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
        return $block['text'];
      }
    }

    throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
  }
}