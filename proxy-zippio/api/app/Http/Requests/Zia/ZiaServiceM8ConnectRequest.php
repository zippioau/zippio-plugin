<?php

namespace App\Http\Requests\Zia;

use App\Http\Requests\ApiFormRequest;
use App\Models\ZiaSetting;

class ZiaServiceM8ConnectRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', ZiaSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'return_url' => ['sometimes', 'string', 'url', 'max:2048'],
    ];
  }
}