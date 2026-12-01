<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'firstname' => ['required', 'string', 'max:255'],
      'lastname' => ['required', 'string', 'max:255'],
      'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')],
      'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
      'password' => ['required', 'string', 'confirmed', Password::min(8)],
    ];
  }

  public function messages(): array
  {
    $genericRegistrationFailure = 'Registration could not be completed with the provided information.';

    return [
      'firstname.required' => 'Firstname is required',
      'lastname.required' => 'Lastname is required',
      'email.required' => 'Email is required',
      'email.unique' => $genericRegistrationFailure,
      'username.unique' => $genericRegistrationFailure,
      'password.required' => 'Password is required',
    ];
  }
}
