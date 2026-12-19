<?php

namespace App\Http\Requests\Proxy;

class ZiaWebsiteWaitlistHandoffRequest extends ZiaWaitlistHandoffRequest
{
  public function rules(): array
  {
    return array_merge(parent::rules(), [
      'visitor_id' => ['required', 'string', 'uuid'],
      'visitor_token' => ['required', 'string', 'min:32', 'max:128'],
    ]);
  }
}