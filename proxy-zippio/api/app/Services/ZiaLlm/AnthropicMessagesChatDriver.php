<?php

namespace App\Services\ZiaLlm;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Exceptions\ZiaLlmConnectionTestFailedException;
use App\Models\ZiaSetting;
use App\Support\ZiaLlmHttpDiagnostics;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicMessagesChatDriver implements ZiaLlmChatDriver
{
  /**
   * @param  list<array<string, mixed>>  $systemBlocks
   * @param  list<array<string, mixed>>  $messages
   */
  public function complete(
    ZiaSetting $settings,
    string $modelId,
    array $systemBlocks,
    array $messages,
    bool $forConnectionTest = false,
  ): string {
    $apiKey = $settings->llm_api_key;
    if (! is_string($apiKey) || $apiKey === '') {
      throw new ZiaChatNotConfiguredException;
    }

    $maxTokens = $forConnectionTest
      ? 16
      : (int) config('zia.claude_max_output_tokens', 1024);

    $response = Http::withHeaders([
      'x-api-key' => $apiKey,
      'anthropic-version' => (string) config('zia.anthropic_version'),
      'content-type' => 'application/json',
    ])->timeout(60)->post($settings->resolveLlmApiUrl(), [
      'model' => $modelId,
      'max_tokens' => $maxTokens,
      'system' => $systemBlocks,
      'messages' => $messages,
    ]);

    if (! $response->successful()) {
      Log::warning('zia_chat.anthropic_request_failed', [
        'status' => $response->status(),
      ]);

      if ($forConnectionTest) {
        throw new ZiaLlmConnectionTestFailedException(
          ZiaLlmHttpDiagnostics::failureMessage($response),
        );
      }

      throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
    }

    $content = $response->json('content');
    if (! is_array($content)) {
      if ($forConnectionTest) {
        throw new ZiaLlmConnectionTestFailedException(
          'LLM API returned HTTP 200 but the response format was not recognized.',
        );
      }

      throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
    }

    foreach ($content as $block) {
      if (is_array($block) && ($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
        return $block['text'];
      }
    }

    if ($forConnectionTest) {
      throw new ZiaLlmConnectionTestFailedException(
        'LLM API returned HTTP 200 but the response format was not recognized.',
      );
    }

    throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
  }
}