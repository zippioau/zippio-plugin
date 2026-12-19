<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;

class ZiaWebsiteChatRequest extends ApiFormRequest
{
  public function rules(): array
  {
    $maxMessage = (int) config('zia.max_message_length', 4000);

    return [
      'visitor_id' => ['required', 'string', 'uuid'],
      'message' => ['required', 'string', 'max:'.$maxMessage],
      'history' => ['sometimes', 'array', 'max:40'],
      'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
      'history.*.content' => ['required_with:history', 'string', 'max:'.$maxMessage],
    ];
  }
}