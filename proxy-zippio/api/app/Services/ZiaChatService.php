<?php

namespace App\Services;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Models\ZiaChatLog;
use App\Models\ZiaSetting;
use App\Support\ZippioInstallContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZiaChatService
{
  public function __construct(
    private readonly ZiaSettingsService $settingsService,
    private readonly ZiaKnowledgePackSelector $packSelector,
    private readonly FreemiusPlanPriceCache $priceCache,
    private readonly ZiaMessageCapService $capService,
    private readonly ZiaChatLogRedactor $redactor,
  ) {}

  /**
   * @param  array{
   *   message: string,
   *   plugin_version: string,
   *   cap_mode: string,
   *   context?: array<string, mixed>,
   *   history?: list<array{role: string, content: string}>,
   * }  $validated
   * @return array{reply: string, model_id: string}
   */
  public function pluginChat(ZippioInstallContext $install, array $validated): array
  {
    $settings = $this->settingsService->current();

    if (! $settings->hasClaudeApiKey()) {
      throw new ZiaChatNotConfiguredException;
    }

    $capMode = $validated['cap_mode'];
    $this->capService->assertPluginDailyCap($install->installId, $capMode, $settings);

    $pack = $this->packSelector->packForVersion($validated['plugin_version']);
    $prices = $this->priceCache->resolveForPrompt();
    $context = $validated['context'] ?? [];

    $systemBlocks = $this->buildSystemBlocks($pack->body, $prices, $context);
    $messages = $this->buildConversationMessages($validated['history'] ?? [], $validated['message']);

    $modelId = (string) $settings->claude_model_id;
    $reply = $this->callClaude($settings, $modelId, $systemBlocks, $messages);

    $this->writePluginLog(
      installId: $install->installId,
      capMode: $capMode,
      pluginVersion: $validated['plugin_version'],
      packId: (int) $pack->id,
      modelId: $modelId,
      userMessage: $validated['message'],
      history: $validated['history'] ?? [],
      assistantReply: $reply,
      context: $context,
    );

    return [
      'reply' => $reply,
      'model_id' => $modelId,
    ];
  }

  /**
   * @param  array{
   *   visitor_id: string,
   *   message: string,
   *   history?: list<array{role: string, content: string}>,
   * }  $validated
   * @return array{reply: string, model_id: string}
   */
  public function websiteChat(array $validated): array
  {
    $settings = $this->settingsService->current();

    if (! $settings->hasClaudeApiKey()) {
      throw new ZiaChatNotConfiguredException;
    }

    $this->capService->assertWebsiteVisitorDailyCap($validated['visitor_id'], $settings);

    $pack = $this->packSelector->packForWebsite();
    $prices = $this->priceCache->resolveForPrompt();

    $systemBlocks = $this->buildSystemBlocks($pack->body, $prices, []);
    $messages = $this->buildConversationMessages($validated['history'] ?? [], $validated['message']);

    $modelId = (string) $settings->claude_model_id;
    $reply = $this->callClaude($settings, $modelId, $systemBlocks, $messages);

    $this->writeWebsiteLog(
      visitorId: $validated['visitor_id'],
      packId: (int) $pack->id,
      modelId: $modelId,
      userMessage: $validated['message'],
      history: $validated['history'] ?? [],
      assistantReply: $reply,
    );

    return [
      'reply' => $reply,
      'model_id' => $modelId,
    ];
  }

  /**
   * @param  array<string, mixed>  $prices
   * @param  array<string, mixed>  $context
   * @return list<array<string, mixed>>
   */
  private function buildSystemBlocks(string $packBody, array $prices, array $context): array
  {
    $persona = <<<'TEXT'
You are Zia, Zippio's warm, casual Australian AI setup assistant. Give one clear instruction per message. Be honest that you are AI. Do not click, save, or configure the customer's site. Never ask for passwords, licence keys, or ServiceM8 logins.
TEXT;

    $priceLines = $this->formatPricesForPrompt($prices);
    $contextLines = $this->formatPluginContextForPrompt($context);

    return [
      [
        'type' => 'text',
        'text' => $persona,
        'cache_control' => ['type' => 'ephemeral'],
      ],
      [
        'type' => 'text',
        'text' => $packBody,
        'cache_control' => ['type' => 'ephemeral'],
      ],
      [
        'type' => 'text',
        'text' => trim($priceLines."\n\n".$contextLines),
      ],
    ];
  }

  /**
   * @param  array<string, mixed>  $prices
   */
  private function formatPricesForPrompt(array $prices): string
  {
    $currency = is_string($prices['currency'] ?? null) ? strtoupper($prices['currency']) : 'AUD';
    $monthly = $prices['monthly'] ?? null;
    $yearly = $prices['yearly'] ?? null;
    $source = $prices['source'] ?? 'unknown';

    $parts = ['Current Zippio subscription prices (from '.$source.'):'];

    if ($monthly !== null) {
      $parts[] = '- Monthly: '.$currency.' '.$monthly;
    }

    if ($yearly !== null) {
      $parts[] = '- Yearly: '.$currency.' '.$yearly;
    }

    if ($monthly === null && $yearly === null) {
      $parts[] = '- Prices are temporarily unavailable; do not invent amounts.';
    }

    return implode("\n", $parts);
  }

  /**
   * @param  array<string, mixed>  $context
   */
  private function formatPluginContextForPrompt(array $context): string
  {
    $lines = ['Live plugin context:'];

    $fields = [
      'wizard_step' => 'Wizard step',
      'wizard_status' => 'Wizard status',
      'wordpress_version' => 'WordPress version',
      'php_version' => 'PHP version',
      'error_text' => 'Reported error text',
    ];

    foreach ($fields as $key => $label) {
      if (! array_key_exists($key, $context)) {
        continue;
      }

      $value = $context[$key];
      if ($value === null || $value === '') {
        continue;
      }

      $lines[] = '- '.$label.': '.(is_scalar($value) ? (string) $value : json_encode($value));
    }

    return implode("\n", $lines);
  }

  /**
   * @param  list<array{role: string, content: string}>  $history
   * @return list<array{role: string, content: string}>
   */
  private function buildConversationMessages(array $history, string $message): array
  {
    $maxTurns = (int) config('zia.max_history_turns', 20);
    $trimmed = array_slice($history, max(0, count($history) - $maxTurns));

    $messages = [];

    foreach ($trimmed as $turn) {
      $role = $turn['role'] ?? '';
      $content = $turn['content'] ?? '';
      if (! in_array($role, ['user', 'assistant'], true) || ! is_string($content) || $content === '') {
        continue;
      }

      $messages[] = [
        'role' => $role,
        'content' => $content,
      ];
    }

    $messages[] = [
      'role' => 'user',
      'content' => $message,
    ];

    return $messages;
  }

  /**
   * @param  list<array<string, mixed>>  $systemBlocks
   * @param  list<array{role: string, content: string}>  $messages
   */
  private function callClaude(ZiaSetting $settings, string $modelId, array $systemBlocks, array $messages): string
  {
    $apiKey = $settings->claude_api_key;
    if (! is_string($apiKey) || $apiKey === '') {
      throw new ZiaChatNotConfiguredException;
    }

    $response = Http::withHeaders([
      'x-api-key' => $apiKey,
      'anthropic-version' => (string) config('zia.anthropic_version'),
      'content-type' => 'application/json',
    ])->timeout(60)->post((string) config('zia.anthropic_api_url'), [
      'model' => $modelId,
      'max_tokens' => (int) config('zia.claude_max_output_tokens', 1024),
      'system' => $systemBlocks,
      'messages' => $messages,
    ]);

    if (! $response->successful()) {
      Log::warning('zia_chat.claude_request_failed', [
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

  /**
   * @param  list<array{role: string, content: string}>  $history
   * @param  array<string, mixed>  $context
   */
  private function writePluginLog(
    int $installId,
    string $capMode,
    string $pluginVersion,
    int $packId,
    string $modelId,
    string $userMessage,
    array $history,
    string $assistantReply,
    array $context,
  ): void {
    $bucket = $capMode === 'post_setup'
      ? ZiaMessageCapService::BUCKET_PLUGIN_POST_SETUP
      : ZiaMessageCapService::BUCKET_PLUGIN_SETUP;

    $transcript = $this->redactor->redact([
      'history' => $history,
      'user_message' => $userMessage,
      'assistant_reply' => $assistantReply,
      'context' => $context,
    ]);

    ZiaChatLog::query()->create([
      'channel' => ZiaChatLog::CHANNEL_PLUGIN,
      'install_id' => $installId,
      'cap_bucket' => $bucket,
      'plugin_version' => $pluginVersion,
      'knowledge_pack_id' => $packId,
      'model_id' => $modelId,
      'transcript' => is_array($transcript) ? $transcript : [],
    ]);
  }

  /**
   * @param  list<array{role: string, content: string}>  $history
   */
  private function writeWebsiteLog(
    string $visitorId,
    int $packId,
    string $modelId,
    string $userMessage,
    array $history,
    string $assistantReply,
  ): void {
    $transcript = $this->redactor->redact([
      'history' => $history,
      'user_message' => $userMessage,
      'assistant_reply' => $assistantReply,
    ]);

    ZiaChatLog::query()->create([
      'channel' => ZiaChatLog::CHANNEL_WEBSITE,
      'visitor_id' => $visitorId,
      'cap_bucket' => ZiaMessageCapService::BUCKET_WEBSITE_VISITOR,
      'knowledge_pack_id' => $packId,
      'model_id' => $modelId,
      'transcript' => is_array($transcript) ? $transcript : [],
    ]);
  }
}