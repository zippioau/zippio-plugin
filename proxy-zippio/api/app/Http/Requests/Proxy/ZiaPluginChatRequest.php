<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;
use App\Http\Requests\Proxy\Concerns\ValidatesZiaScreenshotUploads;
use App\Support\ZiaScreenshot;
use Illuminate\Contracts\Validation\Validator;

class ZiaPluginChatRequest extends ApiFormRequest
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
      'message' => ['required_without_all:screenshot,screenshots', 'nullable', 'string', 'max:'.$maxMessage],
      'screenshot' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKilobytes],
      'screenshots' => ['sometimes', 'nullable', 'array', 'min:2', 'max:10'],
      'screenshots.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKilobytes],
      'plugin_version' => ['required', 'string', 'max:32'],
      'cap_mode' => ['required', 'string', 'in:setup,post_setup'],
      'context' => ['sometimes', 'array'],
      'context.wizard_step' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
      'context.wizard_status' => ['sometimes', 'nullable', 'string', 'max:64'],
      'context.wordpress_version' => ['sometimes', 'nullable', 'string', 'max:32'],
      'context.php_version' => ['sometimes', 'nullable', 'string', 'max:32'],
      'context.error_text' => ['sometimes', 'nullable', 'string', 'max:8000'],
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