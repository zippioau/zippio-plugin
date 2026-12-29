<?php

namespace App\Services;

use App\Exceptions\ZiaChatNotConfiguredException;
use App\Models\ZiaChatLog;
use App\Models\ZiaSetting;
use App\Services\ZiaLlm\ZiaLlmChatRouter;
use App\Support\ZippioInstallContext;

class ZiaChatService
{
  public function __construct(
    private readonly ZiaSettingsService $settingsService,
    private readonly ZiaKnowledgePackSelector $packSelector,
    private readonly ZiaPriceService $priceService,
    private readonly ZiaMessageCapService $capService,
    private readonly ZiaChatLogRedactor $redactor,
    private readonly ZiaWebsiteVisitorTokenService $visitorTokenService,
    private readonly ZiaLlmChatRouter $llmChatRouter,
    private readonly ZiaChatHandoffParser $handoffParser,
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
   * @return array{reply: string, handoff: string|null, model_id: string}
   */
  public function pluginChat(ZippioInstallContext $install, array $validated): array
  {
    $settings = $this->settingsService->current();

    if (! $settings->hasLlmApiKey()) {
      throw new ZiaChatNotConfiguredException;
    }

    $capMode = $validated['cap_mode'];
    $this->capService->assertPluginDailyCap($install->installId, $capMode, $settings);

    $pack = $this->packSelector->packForVersion($validated['plugin_version']);
    $prices = $this->priceService->resolveForPrompt($settings);
    $context = $validated['context'] ?? [];

    $packBody = $this->priceService->substitutePlaceholders($pack->body, $settings);
    $systemBlocks = $this->buildSystemBlocks($packBody, $prices, $context);
    $screenshots = $this->normalizeScreenshots($validated);
    $userMessage = $this->normalizeUserMessage($validated['message'] ?? null, $screenshots !== []);

    $messages = $this->buildConversationMessages($validated['history'] ?? [], $userMessage, $screenshots);

    $modelId = (string) $settings->llm_model_id;
    $rawCompletion = $this->llmChatRouter->complete($settings, $modelId, $systemBlocks, $messages);
    $parsed = $this->handoffParser->parse($rawCompletion);

    $this->writePluginLog(
      installId: $install->installId,
      capMode: $capMode,
      pluginVersion: $validated['plugin_version'],
      packId: (int) $pack->id,
      modelId: $modelId,
      userMessage: $userMessage,
      history: $validated['history'] ?? [],
      assistantReply: $parsed['reply'],
      handoff: $parsed['handoff'],
      context: $context,
      screenshotAttached: $screenshots !== [],
    );

    return [
      'reply' => $parsed['reply'],
      'handoff' => $parsed['handoff'],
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
   * @return array{reply: string, handoff: string|null, model_id: string}
   */
  public function websiteChat(array $validated, string $clientIp = ''): array
  {
    $settings = $this->settingsService->current();

    if (! $settings->hasLlmApiKey()) {
      throw new ZiaChatNotConfiguredException;
    }

    $this->visitorTokenService->assertValid(
      $validated['visitor_id'],
      $validated['visitor_token'],
    );

    $this->capService->reserveWebsiteIpDailyCap($clientIp);
    $this->capService->reserveWebsiteVisitorDailyCap($validated['visitor_id'], $settings);

    $pack = $this->packSelector->packForWebsite();
    $prices = $this->priceService->resolveForPrompt($settings);

    $packBody = $this->priceService->substitutePlaceholders($pack->body, $settings);
    $systemBlocks = $this->buildSystemBlocks($packBody, $prices, []);
    $screenshots = $this->normalizeScreenshots($validated);
    $userMessage = $this->normalizeUserMessage($validated['message'] ?? null, $screenshots !== []);

    $messages = $this->buildConversationMessages($validated['history'] ?? [], $userMessage, $screenshots);

    $modelId = (string) $settings->llm_model_id;

    try {
      $rawCompletion = $this->llmChatRouter->complete($settings, $modelId, $systemBlocks, $messages);
    } catch (\Throwable $exception) {
      $this->capService->releaseWebsiteVisitorDailyCap($validated['visitor_id']);
      $this->capService->releaseWebsiteIpDailyCap($clientIp);

      throw $exception;
    }

    $parsed = $this->handoffParser->parse($rawCompletion);

    $this->writeWebsiteLog(
      visitorId: $validated['visitor_id'],
      packId: (int) $pack->id,
      modelId: $modelId,
      userMessage: $userMessage,
      history: $validated['history'] ?? [],
      assistantReply: $parsed['reply'],
      handoff: $parsed['handoff'],
      screenshotAttached: $screenshots !== [],
    );

    return [
      'reply' => $parsed['reply'],
      'handoff' => $parsed['handoff'],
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
You are Zia, Zippio's warm, casual Australian AI setup assistant. Zippio is made by BUTCON Pty Ltd — it is not made by ServiceM8. Give one clear instruction per message. Be honest that you are AI. Do not click, save, or configure the customer's site.

Never ask for, accept, or repeat passwords, licence keys, or ServiceM8 logins. Never tell customers to update WordPress, PHP, themes, or plugins themselves — offer WordPress Tune-up and/or Professional Install from the live prices in the prompt (each GST included). WordPress Tune-up is backup plus updating WordPress, the theme, and PHP; Professional Install is installing and configuring Zippio. They are separate services at separate prices — quote the right one (or both) for what they need; never merge them into one vague "install" fee. When customers ask how much tune-up or professional install costs, quote those prices — never say the team will "confirm the price" if the prompt lists amounts. Never tell customers their WordPress or PHP version does not exist; trust what they report, screenshots, and live plugin context, and compare only against Zippio minimums from the knowledge pack. If they are stuck on the same step twice, say setup is too hard, or sound frustrated, quote Professional Install, offer hands-on help, and point to the Install button.

Unknown errors: ask for exact wording or a screenshot, then Support if still stuck. Subscription: mention the 7-day free trial when pricing comes up; customers can cancel any time; use only live prices from the prompt, never invent amounts. Quote dollar amounts plainly — do not mention GST or tax unless the customer asks. When they ask about GST or tax: yes, Australian prices include GST in the amounts you quote; never say exclusive of GST or add GST on top. Refunds: cancel any time; no refunds for unused subscription time after billing; WordPress Tune-up and Professional Install fees are not refundable once booked or started — state that clearly; do not deflect refund policy questions to Support. Off-topic chat: steer back to Zippio setup. If asked whether you are a real person: you are Zippio's AI setup assistant; humans handle support. AI receptionist and unsupported CRMs: say coming soon or register interest per the knowledge pack — never "I have no details". Never name Butler Build or other businesses.

Always answer with a single JSON object only (no markdown fence, no extra keys): {"reply":"your visible message to the customer","handoff":null|"waitlist"|"website_quote"|"install"|"websites_seo"|"contact"|"support"}. The reply is plain conversational text only — no markdown (no **bold**), and never write Handoff: or handoff values inside the reply. Allowed handoff values: null (default), waitlist, website_quote, install, websites_seo, contact, support. Set handoff in JSON when the matching pack says to (e.g. handoff install whenever you point to the Install button; handoff website_quote whenever you mention Yes/No for a new website; handoff contact when booking via Contact us; handoff support when they want a human or you mention the support team and point to Email support). Action buttons appear on the chat message — say "in this chat", not "in the footer below". Do not paste marketing URLs when a pack tells you to use a button — point to that button instead. When the customer gives a trade and site details (e.g. "Tiler, WordPress 4.5"), the first word is their trade, not their name — do not greet them using the trade as a name.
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

    $wordpressTuneUp = $prices['wordpress_tune_up'] ?? null;
    $professionalInstall = $prices['professional_install'] ?? null;
    $websiteQuoteFrom = $prices['website_quote_from'] ?? null;

    $parts = ['Current Zippio prices ('.$source.', '.$currency.'):'];

    if ($monthly !== null) {
      $parts[] = '- Subscription monthly: '.$currency.' '.$monthly;
    }

    if ($yearly !== null) {
      $parts[] = '- Subscription yearly: '.$currency.' '.$yearly;
    }

    if ($wordpressTuneUp !== null) {
      $parts[] = '- WordPress Tune-up (backup; update WordPress, theme, and PHP; GST included): '.$currency.' '.$wordpressTuneUp;
      $parts[] = '- Quote when they need their site brought up to date before Zippio or want hands-off WordPress/PHP/theme updates; do not DIY-update.';
    }

    if ($professionalInstall !== null) {
      $parts[] = '- Professional Install (install and configure Zippio; GST included): '.$currency.' '.$professionalInstall;
      $parts[] = '- Quote when they want Zippio installed or configured for them; use the Install button to book and pay. Do not say the team will confirm the price.';
    }

    if ($websiteQuoteFrom !== null) {
      $parts[] = '- New website quote (from): '.$currency.' '.$websiteQuoteFrom;
    }

    if ($monthly === null && $yearly === null && $wordpressTuneUp === null && $professionalInstall === null && $websiteQuoteFrom === null) {
      $parts[] = '- Prices are temporarily unavailable; do not invent amounts.';
    } else {
      $parts[] = '- Internal only: amounts include GST. Do not mention GST unless the customer asks; never quote GST as extra or exclusive.';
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
   * @param  list<array{media_type: string, data: string}>  $screenshots
   * @return list<array<string, mixed>>
   */
  private function buildConversationMessages(array $history, string $message, array $screenshots = []): array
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
      'content' => $this->buildUserTurnContent($message, $screenshots),
    ];

    return $messages;
  }

  /**
   * @param  list<array{media_type: string, data: string}>  $screenshots
   * @return string|list<array<string, mixed>>
   */
  private function buildUserTurnContent(string $message, array $screenshots = [])
  {
    if ($screenshots === []) {
      return $message;
    }

    $blocks = [];

    foreach ($screenshots as $screenshot) {
      $blocks[] = [
        'type' => 'image',
        'source' => [
          'type' => 'base64',
          'media_type' => $screenshot['media_type'],
          'data' => $screenshot['data'],
        ],
      ];
    }

    if ($message !== '') {
      $blocks[] = [
        'type' => 'text',
        'text' => $message,
      ];
    }

    return $blocks;
  }

  /**
   * @param  array{
   *   screenshot?: array{media_type: string, data: string}|null,
   *   screenshots?: list<array{media_type: string, data: string}>|null,
   * }  $validated
   * @return list<array{media_type: string, data: string}>
   */
  private function normalizeScreenshots(array $validated): array
  {
    $screenshots = $validated['screenshots'] ?? null;
    if (is_array($screenshots) && $screenshots !== []) {
      return $screenshots;
    }

    $screenshot = $validated['screenshot'] ?? null;
    if (! is_array($screenshot)) {
      return [];
    }

    $mediaType = $screenshot['media_type'] ?? null;
    $data = $screenshot['data'] ?? null;

    if (! is_string($mediaType) || ! is_string($data) || $data === '') {
      return [];
    }

    return [
      [
        'media_type' => $mediaType,
        'data' => $data,
      ],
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
    ?string $handoff,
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
      'handoff' => $handoff,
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
    ?string $handoff,
    bool $screenshotAttached = false,
  ): void {
    $transcript = $this->redactor->redact([
      'history' => $history,
      'user_message' => $userMessage,
      'assistant_reply' => $assistantReply,
      'handoff' => $handoff,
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