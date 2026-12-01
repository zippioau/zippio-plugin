<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'firstname' => ['sometimes', 'string', 'max:255'],
      'lastname' => ['sometimes', 'string', 'max:255'],
      'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()?->id)],
      'avatar' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
    ];
  }
}
