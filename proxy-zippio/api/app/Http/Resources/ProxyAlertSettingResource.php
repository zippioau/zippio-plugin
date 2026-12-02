<?php

namespace App\Http\Resources;

use App\Models\ProxyAlertSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProxyAlertSettingResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var ProxyAlertSetting $settings */
    $settings = $this->resource;

    return [
      'id' => $settings->id,
      'recipient_one' => $settings->recipient_one,
      'recipient_two' => $settings->recipient_two,
      'throttle_minutes' => $settings->throttle_minutes,
      'updated_at' => $settings->updated_at?->toIso8601String(),
    ];
  }
}