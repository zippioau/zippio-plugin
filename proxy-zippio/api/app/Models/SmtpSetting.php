<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmtpSetting extends Model
{
  protected $table = 'smtp_settings';

  protected $fillable = [
    'host',
    'port',
    'username',
    'password',
    'from_address',
    'from_name',
  ];

  protected function casts(): array
  {
    return [
      'password' => 'encrypted',
      'port' => 'integer',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([]);
  }

  public function isConfigured(): bool
  {
    if (is_string($this->host) && $this->host !== '') {
      return true;
    }

    return is_string($this->from_address) && $this->from_address !== '';
  }
}
