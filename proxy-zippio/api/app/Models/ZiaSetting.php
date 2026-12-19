<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZiaSetting extends Model
{
  public const DEFAULT_CLAUDE_MODEL_ID = 'claude-3-5-haiku-20241022';

  /** @var list<string> */
  public const DEFAULT_MARKETING_CORS_ORIGINS = [
    'http://localhost:8000',
    'https://zippio.com.au',
    'https://www.zippio.com.au',
  ];

  protected $table = 'zia_settings';

  protected $fillable = [
    'claude_api_key',
    'claude_model_id',
    'website_daily_cap',
    'plugin_setup_daily_cap',
    'plugin_post_setup_daily_cap',
    'support_email',
    'install_email',
    'waitlist_email',
    'website_quote_recipients',
    'marketing_cors_origins',
  ];

  protected function casts(): array
  {
    return [
      'claude_api_key' => 'encrypted',
      'website_daily_cap' => 'integer',
      'plugin_setup_daily_cap' => 'integer',
      'plugin_post_setup_daily_cap' => 'integer',
      'website_quote_recipients' => 'array',
      'marketing_cors_origins' => 'array',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([], [
      'claude_model_id' => self::DEFAULT_CLAUDE_MODEL_ID,
      'website_daily_cap' => 20,
      'plugin_setup_daily_cap' => 30,
      'plugin_post_setup_daily_cap' => 5,
      'support_email' => 'info@zippio.com.au',
      'install_email' => 'info@zippio.com.au',
      'waitlist_email' => 'info@zippio.com.au',
      'website_quote_recipients' => [
        'info@zippio.com.au',
        'info@tradeseo.com.au',
      ],
      'marketing_cors_origins' => self::DEFAULT_MARKETING_CORS_ORIGINS,
    ]);
  }

  public function hasClaudeApiKey(): bool
  {
    return is_string($this->claude_api_key) && $this->claude_api_key !== '';
  }
}