<?php

namespace App\Services\ZiaLlm;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Models\ZiaSetting;

class ZiaLlmTestService
{
  public function __construct(
    private readonly ZiaLlmChatRouter $llmChatRouter,
  ) {}

  /**
   * @param  array<string, mixed>  $llmConfig
   * @return array{reply: string}
   */
  public function test(ZiaSetting $stored, array $llmConfig): array
  {
    $settings = $this->settingsForTest($stored, $llmConfig);

    try {
      $reply = $this->llmChatRouter->complete(
        $settings,
        (string) $settings->llm_model_id,
        [
          ['type' => 'text', 'text' => 'You are running a connectivity check. Reply briefly.'],
        ],
        [
          ['role' => 'user', 'content' => 'Reply with exactly: OK'],
        ],
        forConnectionTest: true,
      );
    } catch (ZiaChatNotConfiguredException $exception) {
      throw $exception;
    }

    return ['reply' => $reply];
  }

  /**
   * @param  array<string, mixed>  $llmConfig
   */
  private function settingsForTest(ZiaSetting $stored, array $llmConfig): ZiaSetting
  {
    $settings = new ZiaSetting;
    $settings->forceFill([
      'llm_api_format' => $llmConfig['llm_api_format'],
      'llm_api_url' => $llmConfig['llm_api_url'],
      'llm_model_id' => $llmConfig['llm_model_id'],
    ]);

    $apiKey = $llmConfig['llm_api_key'] ?? null;
    if (is_string($apiKey) && $apiKey !== '') {
      $settings->llm_api_key = $apiKey;
    } elseif ($stored->hasLlmApiKey()) {
      $settings->llm_api_key = $stored->llm_api_key;
    }

    return $settings;
  }
}