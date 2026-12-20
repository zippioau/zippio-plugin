<?php

namespace App\Http\Requests\Zia;

use App\Http\Requests\ApiFormRequest;
use App\Models\ZiaSetting;
use Illuminate\Validation\Rule;

class UpdateZiaSettingsRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('update', ZiaSetting::current()) ?? false;
  }

  public function rules(): array
  {
    return [
      'claude_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
      'llm_api_url' => ['sometimes', 'string', 'url:https,http', 'max:512'],
      'llm_api_format' => ['sometimes', 'string', Rule::in(ZiaSetting::ALLOWED_LLM_API_FORMATS)],
      'claude_model_id' => ['sometimes', 'string', 'max:128'],
      'website_daily_cap' => ['sometimes', 'integer', 'min:1', 'max:10000'],
      'plugin_setup_daily_cap' => ['sometimes', 'integer', 'min:1', 'max:10000'],
      'plugin_post_setup_daily_cap' => ['sometimes', 'integer', 'min:1', 'max:10000'],
      'support_email' => ['sometimes', 'email', 'max:255'],
      'install_email' => ['sometimes', 'email', 'max:255'],
      'waitlist_email' => ['sometimes', 'email', 'max:255'],
      'website_quote_recipients' => ['sometimes', 'array'],
      'website_quote_recipients.*' => ['email', 'max:255'],
      'marketing_cors_origins' => ['sometimes', 'array'],
      'marketing_cors_origins.*' => ['string', 'max:255'],
    ];
  }
}