<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleApiSetting extends Model
{
  protected $attributes = [
    'places_enabled' => true,
    'balance_notifications_enabled' => false,
    'balance_alert_active' => false,
  ];

  protected $fillable = [
    'google_api_key',
    'places_enabled',
    'billing_credentials_path',
    'billing_account_name',
    'min_balance_threshold',
    'balance_notification_email',
    'balance_notifications_enabled',
    'last_known_balance',
    'last_balance_checked_at',
    'balance_alert_active',
  ];

  protected function casts(): array
  {
    return [
      'google_api_key' => 'encrypted',
      'billing_credentials_path' => 'encrypted',
      'places_enabled' => 'boolean',
      'balance_notifications_enabled' => 'boolean',
      'balance_alert_active' => 'boolean',
      'min_balance_threshold' => 'decimal:2',
      'last_known_balance' => 'decimal:2',
      'last_balance_checked_at' => 'datetime',
    ];
  }

  public function hasBillingCredentials(): bool
  {
    return is_string($this->billing_credentials_path) && $this->billing_credentials_path !== '';
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([]);
  }
}
