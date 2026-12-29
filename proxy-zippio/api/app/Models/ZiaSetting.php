<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZiaSetting extends Model
{
  public const DEFAULT_SUPPORT_EMAIL = 'support@zippio.com.au';

  public const LEGACY_SUPPORT_EMAIL = 'info@zippio.com.au';

  public const DEFAULT_LLM_MODEL_ID = 'claude-3-5-haiku-20241022';

  public const DEFAULT_ANTHROPIC_MESSAGES_API_URL = 'https://api.anthropic.com/v1/messages';

  public const DEFAULT_OPENAI_API_URL = 'https://api.openai.com/v1/chat/completions';

  public const LLM_API_FORMAT_ANTHROPIC_MESSAGES = 'anthropic_messages';

  public const LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS = 'openai_chat_completions';

  /** @var list<string> */
  public const ALLOWED_LLM_API_FORMATS = [
    self::LLM_API_FORMAT_ANTHROPIC_MESSAGES,
    self::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS,
  ];

  public const DEFAULT_WEBSITES_SEO_URL = 'https://zippio.com.au/websites-seo/';

  /** @var list<string> */
  public const DEFAULT_MARKETING_CORS_ORIGINS = [
    'http://localhost:8000',
    'https://zippio.com.au',
    'https://www.zippio.com.au',
  ];

  protected $table = 'zia_settings';

  protected $fillable = [
    'llm_api_key',
    'llm_api_url',
    'llm_api_format',
    'llm_model_id',
    'website_daily_cap',
    'plugin_setup_daily_cap',
    'plugin_post_setup_daily_cap',
    'support_email',
    'install_email',
    'install_checkout_url',
    'websites_seo_url',
    'contact_url',
    'waitlist_email',
    'website_quote_recipients',
    'marketing_cors_origins',
    'price_currency',
    'price_subscription_monthly',
    'price_subscription_yearly',
    'price_wordpress_tune_up',
    'price_professional_install',
    'price_website_quote_from',
  ];

  protected function casts(): array
  {
    return [
      'llm_api_key' => 'encrypted',
      'website_daily_cap' => 'integer',
      'plugin_setup_daily_cap' => 'integer',
      'plugin_post_setup_daily_cap' => 'integer',
      'website_quote_recipients' => 'array',
      'marketing_cors_origins' => 'array',
      'price_subscription_monthly' => 'decimal:2',
      'price_subscription_yearly' => 'decimal:2',
      'price_wordpress_tune_up' => 'decimal:2',
      'price_professional_install' => 'decimal:2',
      'price_website_quote_from' => 'decimal:2',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([], [
      'llm_api_url' => self::DEFAULT_ANTHROPIC_MESSAGES_API_URL,
      'llm_api_format' => self::LLM_API_FORMAT_ANTHROPIC_MESSAGES,
      'llm_model_id' => self::DEFAULT_LLM_MODEL_ID,
      'website_daily_cap' => 20,
      'plugin_setup_daily_cap' => 30,
      'plugin_post_setup_daily_cap' => 5,
      'support_email' => self::DEFAULT_SUPPORT_EMAIL,
      'install_email' => 'info@zippio.com.au',
      'waitlist_email' => 'info@zippio.com.au',
      'website_quote_recipients' => [
        'info@zippio.com.au',
        'info@tradeseo.com.au',
      ],
      'marketing_cors_origins' => self::DEFAULT_MARKETING_CORS_ORIGINS,
    ]);
  }

  public function hasLlmApiKey(): bool
  {
    return is_string($this->llm_api_key) && $this->llm_api_key !== '';
  }

  public function resolveLlmApiFormat(): string
  {
    $format = $this->llm_api_format;

    if (is_string($format) && in_array($format, self::ALLOWED_LLM_API_FORMATS, true)) {
      return $format;
    }

    return self::LLM_API_FORMAT_ANTHROPIC_MESSAGES;
  }

  public function defaultApiUrlForFormat(string $format): string
  {
    if ($format === self::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS) {
      return self::DEFAULT_OPENAI_API_URL;
    }

    return (string) config('zia.anthropic_api_url', self::DEFAULT_ANTHROPIC_MESSAGES_API_URL);
  }

  public function resolveLlmApiUrl(): string
  {
    $url = $this->llm_api_url;
    if (is_string($url) && trim($url) !== '') {
      return trim($url);
    }

    return $this->defaultApiUrlForFormat($this->resolveLlmApiFormat());
  }

  public function resolveWebsiteInstallUrl(): string
  {
    return $this->resolvePublicHttpUrl($this->install_checkout_url);
  }

  public function resolveWebsiteContactUrl(): string
  {
    return $this->resolvePublicHttpUrl($this->contact_url);
  }

  public function resolveWebsitesSeoUrl(): string
  {
    $stored = is_string($this->websites_seo_url) ? trim($this->websites_seo_url) : '';
    $candidate = $stored !== '' ? $stored : self::DEFAULT_WEBSITES_SEO_URL;

    return $this->resolvePublicHttpUrl($candidate);
  }

  private function resolvePublicHttpUrl(mixed $value): string
  {
    $url = is_string($value) ? trim($value) : '';

    if ($url === '') {
      return '';
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    if ($scheme === 'http' || $scheme === 'https') {
      return $url;
    }

    return '';
  }

  public function resolveSupportMailtoUrl(): string
  {
    $trimmed = is_string($this->support_email) ? trim($this->support_email) : '';

    if ($trimmed === '') {
      return 'mailto:'.self::DEFAULT_SUPPORT_EMAIL;
    }

    return 'mailto:'.$trimmed;
  }
}