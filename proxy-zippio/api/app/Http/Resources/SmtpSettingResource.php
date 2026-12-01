<?php

namespace App\Http\Resources;

use App\Models\SmtpSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SmtpSettingResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var SmtpSetting $settings */
    $settings = $this->resource;

    return [
      'id' => $settings->id,
      'host' => $settings->host,
      'port' => $settings->port,
      'username' => $settings->username,
      'has_password' => (bool) $settings->password,
      'password' => $this->secretValue($settings->password),
      'from_address' => $settings->from_address,
      'from_name' => $settings->from_name,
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
