<?php

namespace App\Services\ZiaLlm;

use App\Models\ZiaSetting;

interface ZiaLlmChatDriver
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
  ): string;
}