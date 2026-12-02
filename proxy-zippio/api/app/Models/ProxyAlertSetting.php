<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProxyAlertSetting extends Model
{
  protected $table = 'proxy_alert_settings';

  protected $fillable = [
    'recipient_one',
    'recipient_two',
    'throttle_minutes',
  ];

  protected function casts(): array
  {
    return [
      'throttle_minutes' => 'integer',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([], [
      'throttle_minutes' => 60,
    ]);
  }
}