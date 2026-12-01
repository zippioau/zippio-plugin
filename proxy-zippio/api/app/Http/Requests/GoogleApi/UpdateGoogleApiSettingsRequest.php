<?php

namespace App\Http\Requests\GoogleApi;

use App\Http\Requests\ApiFormRequest;
use App\Models\GoogleApiSetting;

class UpdateGoogleApiSettingsRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', GoogleApiSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'google_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
      'places_enabled' => ['sometimes', 'boolean'],
      'min_balance_threshold' => ['sometimes', 'nullable', 'numeric', 'min:0'],
      'balance_notification_email' => ['sometimes', 'nullable', 'email', 'max:255'],
      'balance_notifications_enabled' => ['sometimes', 'boolean'],
    ];
  }
}
