<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;

class ZiaWebsiteQuoteHandoffRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'name' => ['required', 'string', 'max:120'],
      'business' => ['required', 'string', 'max:120'],
      'email' => ['required', 'string', 'email', 'max:190'],
      'phone' => ['required', 'string', 'max:40'],
      'website' => ['required', 'string', 'max:255'],
    ];
  }
}