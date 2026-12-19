<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;
use App\Support\ZiaScreenshot;
use Illuminate\Contracts\Validation\Validator;

class ZiaPluginChatRequest extends ApiFormRequest
{
  public function rules(): array
  {
    $maxMessage = (int) config('zia.max_message_length', 4000);

    return [
      'message' => ['required_without:screenshot', 'nullable', 'string', 'max:'.$maxMessage],
      'screenshot' => ['sometimes', 'nullable', 'array'],
      'screenshot.media_type' => ['required_with:screenshot', 'string', 'in:'.implode(',', ZiaScreenshot::ALLOWED_MEDIA_TYPES)],
      'screenshot.data' => ['required_with:screenshot', 'string'],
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
      if ($validator->errors()->isNotEmpty()) {
        return;
      }

      $screenshot = $this->input('screenshot');
      if (! is_array($screenshot)) {
        return;
      }

      try {
        $validated = ZiaScreenshot::validateJsonPayload($screenshot);
      } catch (\Illuminate\Validation\ValidationException $exception) {
        foreach ($exception->errors() as $field => $messages) {
          foreach ($messages as $message) {
            $validator->errors()->add($field, $message);
          }
        }

        return;
      }

      $this->merge(['screenshot' => $validated]);
    });
  }
}