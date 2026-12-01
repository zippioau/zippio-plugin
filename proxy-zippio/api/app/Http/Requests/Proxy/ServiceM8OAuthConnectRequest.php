<?php

namespace App\Http\Requests\Proxy;

use App\Services\ServiceM8OAuthConnectQueryResolver;
use Illuminate\Foundation\Http\FormRequest;
class ServiceM8OAuthConnectRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  /**
   * @return array<string, mixed>
   */
  public function rules(): array
  {
    return [
      'return_url' => ['required', 'url'],
      'site_url' => ['required', 'url'],
      'ts' => ['required', 'integer'],
      'sig' => ['required', 'string'],
      'install_id' => ['required', 'integer', 'min:1'],
      'install_uid' => ['required', 'string', 'size:32'],
    ];
  }

  protected function prepareForValidation(): void
  {
    $queryString = (string) $this->server->get('QUERY_STRING', '');
    $resolved = app(ServiceM8OAuthConnectQueryResolver::class)->resolve($queryString);

    if ($resolved !== []) {
      $this->merge($resolved);

      return;
    }

    if ($this->query->has('ts')) {
      $this->merge([
        'ts' => (int) $this->query('ts'),
      ]);
    }
  }
}
