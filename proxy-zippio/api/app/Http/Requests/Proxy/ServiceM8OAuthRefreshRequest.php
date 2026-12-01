<?php

namespace App\Http\Requests\Proxy;

use Illuminate\Foundation\Http\FormRequest;

class ServiceM8OAuthRefreshRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  /**
   * @return array<string, mixed>
   */
  public function rules(): array
  {
    return [
      'refresh_token' => ['required', 'string', 'min:1'],
    ];
  }
}
