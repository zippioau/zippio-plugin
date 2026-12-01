<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;
use App\Support\RoleHierarchy;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'firstname' => ['required', 'string', 'max:255'],
      'lastname' => ['required', 'string', 'max:255'],
      'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')],
      'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
      'password' => ['required', 'string', 'confirmed', Password::min(8)],
      'role' => [
        'required',
        'string',
        'in:admin',
        function (string $attribute, mixed $value, \Closure $fail): void {
          if (! RoleHierarchy::canAssignRole($this->user(), (string) $value)) {
            $fail('You cannot assign a role at or above your privilege level.');
          }
        },
      ],
    ];
  }

  public function messages(): array
  {
    return [
      'firstname.required' => 'Firstname is required',
      'lastname.required' => 'Lastname is required',
      'email.required' => 'Email is required',
      'password.required' => 'Password is required',
    ];
  }
}
