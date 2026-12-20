<?php

namespace App\Services\ZiaLlm;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Exceptions\ZiaLlmConnectionTestFailedException;
use App\Models\ZiaSetting;
use App\Support\ZiaLlmHttpDiagnostics;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiChatCompletionsChatDriver implements ZiaLlmChatDriver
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

    $openAiMessages = $this->toOpenAiMessages($systemBlocks, $messages);
    $maxTokens = $forConnectionTest
      ? 16
      : (int) config('zia.claude_max_output_tokens', 1024);

    $response = Http::withToken($apiKey)
      ->acceptJson()
      ->timeout(60)
      ->post($settings->resolveLlmApiUrl(), [
        'model' => $modelId,
        'max_tokens' => $maxTokens,
        'messages' => $openAiMessages,
      ]);

    if (! $response->successful()) {
      Log::warning('zia_chat.openai_compatible_request_failed', [
        'status' => $response->status(),
      ]);

      if ($forConnectionTest) {
        throw new ZiaLlmConnectionTestFailedException(
          ZiaLlmHttpDiagnostics::failureMessage($response),
        );
      }

      throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
    }

    try {
      return $this->extractAssistantText($response->json('choices.0.message.content'));
    } catch (\RuntimeException $exception) {
      if ($forConnectionTest) {
        throw new ZiaLlmConnectionTestFailedException(
          'LLM API returned HTTP 200 but the response format was not recognized.',
          previous: $exception,
        );
      }

      throw $exception;
    }
  }

  /**
   * @param  list<array<string, mixed>>  $systemBlocks
   * @param  list<array<string, mixed>>  $messages
   * @return list<array<string, mixed>>
   */
  private function toOpenAiMessages(array $systemBlocks, array $messages): array
  {
    $openAiMessages = [];

    $systemText = $this->systemBlocksToText($systemBlocks);
    if ($systemText !== '') {
      $openAiMessages[] = [
        'role' => 'system',
        'content' => $systemText,
      ];
    }

    foreach ($messages as $message) {
      if (! is_array($message)) {
        continue;
      }

      $role = $message['role'] ?? '';
      if (! in_array($role, ['user', 'assistant'], true)) {
        continue;
      }

      $openAiMessages[] = [
        'role' => $role,
        'content' => $this->convertTurnContent($message['content'] ?? ''),
      ];
    }

    return $openAiMessages;
  }

  /**
   * @param  list<array<string, mixed>>  $systemBlocks
   */
  private function systemBlocksToText(array $systemBlocks): string
  {
    $parts = [];

    foreach ($systemBlocks as $block) {
      if (! is_array($block)) {
        continue;
      }

      if (($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null) && $block['text'] !== '') {
        $parts[] = $block['text'];
      }
    }

    return implode("\n\n", $parts);
  }

  /**
   * @return string|list<array<string, mixed>>
   */
  private function convertTurnContent(mixed $content): string|array
  {
    if (is_string($content)) {
      return $content;
    }

    if (! is_array($content)) {
      return '';
    }

    $parts = [];

    foreach ($content as $block) {
      if (! is_array($block)) {
        continue;
      }

      $type = $block['type'] ?? '';

      if ($type === 'text' && is_string($block['text'] ?? null)) {
        $parts[] = [
          'type' => 'text',
          'text' => $block['text'],
        ];
      }

      if ($type === 'image') {
        $source = $block['source'] ?? [];
        if (
          is_array($source)
          && ($source['type'] ?? '') === 'base64'
          && is_string($source['media_type'] ?? null)
          && is_string($source['data'] ?? null)
          && $source['data'] !== ''
        ) {
          $parts[] = [
            'type' => 'image_url',
            'image_url' => [
              'url' => 'data:'.$source['media_type'].';base64,'.$source['data'],
            ],
          ];
        }
      }
    }

    if ($parts === []) {
      return '';
    }

    return $parts;
  }

  private function extractAssistantText(mixed $content): string
  {
    if (is_string($content) && $content !== '') {
      return $content;
    }

    if (is_array($content)) {
      foreach ($content as $part) {
        if (is_array($part) && ($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null)) {
          return $part['text'];
        }
      }
    }

    throw new \RuntimeException('Zia is temporarily unavailable. Please try again later.');
  }
}