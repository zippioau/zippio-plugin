<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'current_password' => ['required', 'string', 'current_password:api'],
      'password' => ['required', 'string', 'confirmed', Password::min(8)],
    ];
  }

  public function messages(): array
  {
    return [
      'current_password.current_password' => 'Current password is incorrect',
    ];
  }
}
