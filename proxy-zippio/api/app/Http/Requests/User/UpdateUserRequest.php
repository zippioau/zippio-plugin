<?php

namespace App\Http\Requests\User;

use App\Support\RoleHierarchy;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends ApiFormRequest
{
  public function rules(): array
  {
    $userId = $this->route('user')?->id;

    return [
      'firstname' => ['sometimes', 'string', 'max:255'],
      'lastname' => ['sometimes', 'string', 'max:255'],
      'username' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
      'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
      'password' => ['sometimes', 'string', 'confirmed', Password::min(8)],
      'role' => [
        'sometimes',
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
}
