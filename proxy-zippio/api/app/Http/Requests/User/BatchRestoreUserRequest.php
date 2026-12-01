<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;

class BatchRestoreUserRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'ids' => ['required', 'array', 'min:1'],
      'ids.*' => ['required', 'integer', 'exists:users,id'],
    ];
  }
}
