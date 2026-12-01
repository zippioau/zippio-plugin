<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;

class PlacesAutocompleteRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'input' => ['required', 'string', 'max:200'],
      'country' => ['sometimes', 'nullable', 'string', 'size:2'],
      'sessionToken' => ['sometimes', 'string', 'max:64'],
    ];
  }
}
