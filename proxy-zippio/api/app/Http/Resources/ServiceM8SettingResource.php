<?php

namespace App\Http\Resources;

use App\Models\ServiceM8Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceM8SettingResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var ServiceM8Setting $settings */
    $settings = $this->resource;

    return [
      'id' => $settings->id,
      'client_id' => $settings->app_id,
      'has_client_secret' => (bool) $settings->client_secret,
      'client_secret' => $this->secretValue($settings->client_secret),
      'redirect_uri' => $settings->publicRedirectUri(),
      'oauth_enabled' => $settings->oauth_enabled,
      'updated_at' => $settings->updated_at?->toIso8601String(),
    ];
  }

  private function secretValue(mixed $value): ?string
  {
    if (! is_string($value) || $value === '') {
      return null;
    }

    return $value;
  }
}
