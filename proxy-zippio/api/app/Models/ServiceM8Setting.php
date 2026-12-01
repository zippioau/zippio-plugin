<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceM8Setting extends Model
{
  protected $table = 'servicem8_settings';

  protected $attributes = [
    'oauth_enabled' => false,
  ];

  protected $fillable = [
    'app_id',
    'client_secret',
    'oauth_enabled',
  ];

  protected function casts(): array
  {
    return [
      'client_secret' => 'encrypted',
      'oauth_enabled' => 'boolean',
    ];
  }

  public static function current(): self
  {
    return static::query()->firstOrCreate([]);
  }

  public function publicRedirectUri(): string
  {
    $appUrl = rtrim((string) config('app.url'), '/');
    $routePrefix = trim((string) config('external.route_prefix'), '/');
    $callbackPath = trim((string) config('servicem8.oauth_callback_path'), '/');

    return $appUrl.'/'.$routePrefix.'/'.$callbackPath;
  }
}
