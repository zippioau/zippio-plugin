<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;
use App\Http\Requests\Proxy\Concerns\ValidatesZiaScreenshotUploads;
use App\Support\ZiaScreenshot;
use Illuminate\Contracts\Validation\Validator;

class ZiaWebsiteChatRequest extends ApiFormRequest
{
  use ValidatesZiaScreenshotUploads;

  protected function prepareForValidation(): void
  {
    $this->mergeDecodedJsonFields();
  }

  public function rules(): array
  {
    $maxMessage = (int) config('zia.max_message_length', 4000);
    $maxKilobytes = (int) ceil(ZiaScreenshot::MAX_BYTES / 1024);

    return [
      'visitor_id' => ['required', 'string', 'uuid'],
      'visitor_token' => ['required', 'string', 'min:32', 'max:128'],
      'message' => ['required_without_all:screenshot,screenshots', 'nullable', 'string', 'max:'.$maxMessage],
      'screenshot' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKilobytes],
      'screenshots' => ['sometimes', 'nullable', 'array', 'min:2', 'max:10'],
      'screenshots.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKilobytes],
      'history' => ['sometimes', 'array', 'max:40'],
      'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
      'history.*.content' => ['required_with:history', 'string', 'max:'.$maxMessage],
    ];
  }

  public function withValidator(Validator $validator): void
  {
    $validator->after(function (Validator $validator): void {
      $this->normalizeScreenshotUploads($validator);
    });
  }
}