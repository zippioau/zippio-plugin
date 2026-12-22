<?php

namespace App\Http\Requests\Zia;

use App\Http\Requests\ApiFormRequest;

class IndexZiaChatLogRequest extends ApiFormRequest
{
  public function rules(): array
  {
    return [
      'page' => ['sometimes', 'integer', 'min:1'],
      'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
      'created_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
      'created_to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:created_from'],
    ];
  }
}