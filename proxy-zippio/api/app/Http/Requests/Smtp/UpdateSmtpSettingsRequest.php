<?php

namespace App\Http\Requests\Smtp;

use App\Http\Requests\ApiFormRequest;
use App\Models\SmtpSetting;

class UpdateSmtpSettingsRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', SmtpSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'host' => ['sometimes', 'nullable', 'string', 'max:255'],
      'port' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
      'username' => ['sometimes', 'nullable', 'string', 'max:255'],
      'password' => ['sometimes', 'nullable', 'string', 'max:2048'],
      'from_address' => ['sometimes', 'nullable', 'email', 'max:255'],
      'from_name' => ['sometimes', 'nullable', 'string', 'max:255'],
    ];
  }
}
