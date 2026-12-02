<?php

namespace App\Http\Requests\ProxyAlerts;

use App\Http\Requests\ApiFormRequest;
use App\Models\ProxyAlertSetting;
class UpdateProxyAlertSettingsRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', ProxyAlertSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'recipient_one' => ['required', 'email', 'max:255'],
      'recipient_two' => ['required', 'email', 'max:255', 'different:recipient_one'],
      'throttle_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
    ];
  }

}