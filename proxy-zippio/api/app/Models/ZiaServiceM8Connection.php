<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZiaServiceM8Connection extends Model
{
  protected $table = 'zia_servicem8_connections';

  protected $fillable = [
    'access_token',
    'refresh_token',
    'expires_at',
  ];

  protected function casts(): array
  {
    return [
      'access_token' => 'encrypted',
      'refresh_token' => 'encrypted',
      'expires_at' => 'datetime',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([]);
  }

  public function isConnected(): bool
  {
    return is_string($this->access_token) && $this->access_token !== ''
      && is_string($this->refresh_token) && $this->refresh_token !== '';
  }

  public function tokenExpiresSoon(int $withinSeconds = 300): bool
  {
    if ($this->expires_at === null) {
      return true;
    }

    return $this->expires_at->lessThanOrEqualTo(now()->addSeconds($withinSeconds));
  }
}