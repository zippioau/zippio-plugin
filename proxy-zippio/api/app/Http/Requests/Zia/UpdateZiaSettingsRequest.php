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

  protected function prepareForValidation(): void
  {
    if ($this->has('install_checkout_url') && $this->input('install_checkout_url') === '') {
      $this->merge(['install_checkout_url' => null]);
    }

    if ($this->has('websites_seo_url') && $this->input('websites_seo_url') === '') {
      $this->merge(['websites_seo_url' => null]);
    }

    if ($this->has('contact_url') && $this->input('contact_url') === '') {
      $this->merge(['contact_url' => null]);
    }

    if ($this->has('price_currency') && $this->input('price_currency') === '') {
      $this->merge(['price_currency' => null]);
    } elseif ($this->has('price_currency') && is_string($this->input('price_currency'))) {
      $this->merge(['price_currency' => strtolower($this->input('price_currency'))]);
    }
  }

  public function rules(): array
  {
    return [
      'llm_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
      'llm_api_url' => ['sometimes', 'string', 'url:https,http', 'max:512'],
      'llm_api_format' => ['sometimes', 'string', Rule::in(ZiaSetting::ALLOWED_LLM_API_FORMATS)],
      'llm_model_id' => ['sometimes', 'string', 'max:128'],
      'website_daily_cap' => ['sometimes', 'integer', 'min:1', 'max:10000'],
      'plugin_setup_daily_cap' => ['sometimes', 'integer', 'min:1', 'max:10000'],
      'plugin_post_setup_daily_cap' => ['sometimes', 'integer', 'min:1', 'max:10000'],
      'support_email' => ['sometimes', 'email', 'max:255'],
      'install_email' => ['sometimes', 'email', 'max:255'],
      'install_checkout_url' => ['sometimes', 'nullable', 'string', 'max:512', 'url:https,http'],
      'websites_seo_url' => ['sometimes', 'nullable', 'string', 'max:512', 'url:https,http'],
      'contact_url' => ['sometimes', 'nullable', 'string', 'max:512', 'url:https,http'],
      'waitlist_email' => ['sometimes', 'email', 'max:255'],
      'website_quote_recipients' => ['sometimes', 'array'],
      'website_quote_recipients.*' => ['email', 'max:255'],
      'marketing_cors_origins' => ['sometimes', 'array'],
      'marketing_cors_origins.*' => ['string', 'max:255'],
      'price_currency' => ['sometimes', 'nullable', 'string', 'size:3', 'alpha'],
      'price_subscription_monthly' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
      'price_subscription_yearly' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
      'price_wordpress_tune_up' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
      'price_professional_install' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
      'price_website_quote_from' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
    ];
  }
}