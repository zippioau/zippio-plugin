<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;

class PlacesPlaceDetailsRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'place_id' => ['required', 'string', 'max:255'],
      'sessionToken' => ['sometimes', 'string', 'max:64'],
    ];
  }
}
