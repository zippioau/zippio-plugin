<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

class VerifyEmailRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'token' => ['required', 'string'],
      'email' => ['required', 'email'],
    ];
  }
}
