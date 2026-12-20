<?php

namespace App\Services\ZiaLlm;

use App\Models\ZiaSetting;

class ZiaLlmChatRouter
{
  public function __construct(
    private readonly AnthropicMessagesChatDriver $anthropicMessages,
    private readonly OpenAiChatCompletionsChatDriver $openAiChatCompletions,
  ) {}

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
    return match ($settings->resolveLlmApiFormat()) {
      ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS => $this->openAiChatCompletions->complete(
        $settings,
        $modelId,
        $systemBlocks,
        $messages,
        $forConnectionTest,
      ),
      default => $this->anthropicMessages->complete(
        $settings,
        $modelId,
        $systemBlocks,
        $messages,
        $forConnectionTest,
      ),
    };
  }
}