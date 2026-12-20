<?php

namespace App\Http\Requests\Zia;

use App\Http\Requests\ApiFormRequest;
use App\Models\ZiaSetting;
use Illuminate\Validation\Rule;

class TestZiaLlmRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', ZiaSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'llm_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
      'llm_api_url' => ['required', 'string', 'url:https,http', 'max:512'],
      'llm_api_format' => ['required', 'string', Rule::in(ZiaSetting::ALLOWED_LLM_API_FORMATS)],
      'llm_model_id' => ['required', 'string', 'max:128'],
    ];
  }
}