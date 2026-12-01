<?php

namespace App\Http\Requests\ServiceM8;

use App\Http\Requests\ApiFormRequest;
use App\Models\ServiceM8Setting;

class UpdateServiceM8SettingsRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', ServiceM8Setting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'client_id' => ['sometimes', 'nullable', 'string', 'max:255'],
      'client_secret' => ['sometimes', 'nullable', 'string', 'max:2048'],
      'oauth_enabled' => ['sometimes', 'boolean'],
    ];
  }
}
