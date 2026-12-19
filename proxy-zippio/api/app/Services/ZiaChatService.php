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
    private readonly ZiaWebsiteVisitorTokenService $visitorTokenService,
  ) {}

  /**
   * @param  array{
   *   message: string,
   *   plugin_version: string,
   *   cap_mode: string,
   *   context?: array<string, mixed>,
   *   history?: list<array{role: string, content: string}>,
   *   screenshot?: array{media_type: string, data: string},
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
    $screenshot = $this->normalizeScreenshot($validated['screenshot'] ?? null);
    $userMessage = $this->normalizeUserMessage($validated['message'] ?? null, $screenshot !== null);

    $messages = $this->buildConversationMessages($validated['history'] ?? [], $userMessage, $screenshot);

    $modelId = (string) $settings->claude_model_id;
    $reply = $this->callClaude($settings, $modelId, $systemBlocks, $messages);

    $this->writePluginLog(
      installId: $install->installId,
      capMode: $capMode,
      pluginVersion: $validated['plugin_version'],
      packId: (int) $pack->id,
      modelId: $modelId,
      userMessage: $userMessage,
      history: $validated['history'] ?? [],
      assistantReply: $reply,
      context: $context,
      screenshotAttached: $screenshot !== null,
    );

    return [
      'reply' => $reply,
      'model_id' => $modelId,
    ];
  }

  /**
   * @param  array{
   *   visitor_id: string,
   *   visitor_token: string,
   *   message: string,
   *   history?: list<array{role: string, content: string}>,
   *   screenshot?: array{media_type: string, data: string},
   * }  $validated
   * @return array{reply: string, model_id: string}
   */
  public function websiteChat(array $validated, string $clientIp = ''): array
  {
    $settings = $this->settingsService->current();

    if (! $settings->hasClaudeApiKey()) {
      throw new ZiaChatNotConfiguredException;
    }

    $this->visitorTokenService->assertValid(
      $validated['visitor_id'],
      $validated['visitor_token'],
    );

    $this->capService->reserveWebsiteIpDailyCap($clientIp);
    $this->capService->reserveWebsiteVisitorDailyCap($validated['visitor_id'], $settings);

    $pack = $this->packSelector->packForWebsite();
    $prices = $this->priceCache->resolveForPrompt();

    $systemBlocks = $this->buildSystemBlocks($pack->body, $prices, []);
    $screenshot = $this->normalizeScreenshot($validated['screenshot'] ?? null);
    $userMessage = $this->normalizeUserMessage($validated['message'] ?? null, $screenshot !== null);

    $messages = $this->buildConversationMessages($validated['history'] ?? [], $userMessage, $screenshot);

    $modelId = (string) $settings->claude_model_id;

    try {
      $reply = $this->callClaude($settings, $modelId, $systemBlocks, $messages);
    } catch (\Throwable $exception) {
      $this->capService->releaseWebsiteVisitorDailyCap($validated['visitor_id']);
      $this->capService->releaseWebsiteIpDailyCap($clientIp);

      throw $exception;
    }

    $this->writeWebsiteLog(
      visitorId: $validated['visitor_id'],
      packId: (int) $pack->id,
      modelId: $modelId,
      userMessage: $userMessage,
      history: $validated['history'] ?? [],
      assistantReply: $reply,
      screenshotAttached: $screenshot !== null,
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
   * @param  array{media_type: string, data: string}|null  $screenshot
   * @return list<array<string, mixed>>
   */
  private function buildConversationMessages(array $history, string $message, ?array $screenshot = null): array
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
      'content' => $this->buildUserTurnContent($message, $screenshot),
    ];

    return $messages;
  }

  /**
   * @param  array{media_type: string, data: string}|null  $screenshot
   * @return string|list<array<string, mixed>>
   */
  private function buildUserTurnContent(string $message, ?array $screenshot)
  {
    if ($screenshot === null) {
      return $message;
    }

    $blocks = [
      [
        'type' => 'image',
        'source' => [
          'type' => 'base64',
          'media_type' => $screenshot['media_type'],
          'data' => $screenshot['data'],
        ],
      ],
    ];

    if ($message !== '') {
      $blocks[] = [
        'type' => 'text',
        'text' => $message,
      ];
    }

    return $blocks;
  }

  /**
   * @param  mixed  $screenshot
   * @return array{media_type: string, data: string}|null
   */
  private function normalizeScreenshot(mixed $screenshot): ?array
  {
    if (! is_array($screenshot)) {
      return null;
    }

    $mediaType = $screenshot['media_type'] ?? null;
    $data = $screenshot['data'] ?? null;

    if (! is_string($mediaType) || ! is_string($data) || $data === '') {
      return null;
    }

    return [
      'media_type' => $mediaType,
      'data' => $data,
    ];
  }

  private function normalizeUserMessage(mixed $message, bool $hasScreenshot): string
  {
    if (! is_string($message)) {
      return $hasScreenshot ? '' : '';
    }

    return trim($message);
  }

  /**
   * @param  list<array<string, mixed>>  $systemBlocks
   * @param  list<array<string, mixed>>  $messages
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
    bool $screenshotAttached = false,
  ): void {
    $bucket = $capMode === 'post_setup'
      ? ZiaMessageCapService::BUCKET_PLUGIN_POST_SETUP
      : ZiaMessageCapService::BUCKET_PLUGIN_SETUP;

    $transcript = $this->redactor->redact([
      'history' => $history,
      'user_message' => $userMessage,
      'assistant_reply' => $assistantReply,
      'context' => $context,
      'screenshot_attached' => $screenshotAttached,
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
    bool $screenshotAttached = false,
  ): void {
    $transcript = $this->redactor->redact([
      'history' => $history,
      'user_message' => $userMessage,
      'assistant_reply' => $assistantReply,
      'screenshot_attached' => $screenshotAttached,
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