<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

class LoginRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'login' => ['required', 'string', 'max:255'],
      'password' => ['required', 'string', 'max:255'],
    ];
  }
}
