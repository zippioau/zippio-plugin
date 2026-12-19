<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;

class ZiaWaitlistHandoffRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'permission' => ['required', 'accepted'],
      'name' => ['required', 'string', 'max:120'],
      'business' => ['required', 'string', 'max:120'],
      'email' => ['required', 'string', 'email', 'max:190'],
      'phone' => ['required', 'string', 'max:40'],
      'website' => ['required', 'string', 'max:255'],
    ];
  }

  protected function prepareForValidation(): void
  {
    $permission = $this->input('permission');
    if ($permission === 'true' || $permission === '1' || $permission === 1) {
      $this->merge(['permission' => true]);
    } elseif ($permission === 'false' || $permission === '0' || $permission === 0) {
      $this->merge(['permission' => false]);
    }
  }
}