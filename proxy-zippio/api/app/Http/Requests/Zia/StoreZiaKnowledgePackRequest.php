<?php

namespace App\Http\Requests\Zia;

use App\Http\Requests\ApiFormRequest;
use App\Models\ZiaKnowledgePack;
use Illuminate\Validation\Rule;

class StoreZiaKnowledgePackRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('create', ZiaKnowledgePack::class) ?? false;
  }

  public function rules(): array
  {
    $isFallback = $this->boolean('is_fallback');

    return [
      'plugin_version' => [
        Rule::requiredIf(! $isFallback),
        'nullable',
        'string',
        'max:32',
        Rule::unique('zia_knowledge_packs', 'plugin_version'),
      ],
      'body' => ['required', 'string'],
      'is_fallback' => ['sometimes', 'boolean'],
    ];
  }
}