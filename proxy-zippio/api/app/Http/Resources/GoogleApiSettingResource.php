<?php

namespace App\Http\Resources;

use App\Models\GoogleApiSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoogleApiSettingResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var GoogleApiSetting $settings */
    $settings = $this->resource;

    return [
      'id' => $settings->id,
      'has_google_api_key' => (bool) $settings->google_api_key,
      'google_api_key' => $this->secretValue($settings->google_api_key),
      'places_enabled' => $settings->places_enabled,
      'has_billing_credentials' => $settings->hasBillingCredentials(),
      'billing_account_name' => $settings->billing_account_name,
      'min_balance_threshold' => $settings->min_balance_threshold !== null
        ? (float) $settings->min_balance_threshold
        : null,
      'balance_notification_email' => $settings->balance_notification_email,
      'balance_notifications_enabled' => $settings->balance_notifications_enabled,
      'last_known_balance' => $settings->last_known_balance !== null
        ? (float) $settings->last_known_balance
        : null,
      'last_balance_checked_at' => $settings->last_balance_checked_at?->toIso8601String(),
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
