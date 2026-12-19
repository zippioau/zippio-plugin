<?php

namespace App\Http\Requests\Proxy;

use App\Http\Requests\ApiFormRequest;

class ZiaPluginChatRequest extends ApiFormRequest
{
  public function rules(): array
  {
    $maxMessage = (int) config('zia.max_message_length', 4000);

    return [
      'message' => ['required', 'string', 'max:'.$maxMessage],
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
}