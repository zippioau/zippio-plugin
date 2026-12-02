<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProxyAlertSetting extends Model
{
  protected $table = 'proxy_alert_settings';

  protected $fillable = [
    'recipients',
    'throttle_minutes',
  ];

  protected function casts(): array
  {
    return [
      'recipients' => 'array',
      'throttle_minutes' => 'integer',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([], [
      'recipients' => [],
      'throttle_minutes' => 60,
    ]);
  }

  /**
   * @return list<string>
   */
  public function configuredRecipientEmails(): array
  {
    $values = $this->recipients;
    if (! is_array($values)) {
      return [];
    }

    $emails = [];
    foreach ($values as $value) {
      if (! is_string($value)) {
        continue;
      }

      $trimmed = trim($value);
      if ($trimmed !== '') {
        $emails[] = $trimmed;
      }
    }

    return array_values(array_unique($emails));
  }
}