<?php

namespace App\Http\Requests\Zia;

use App\Http\Requests\ApiFormRequest;
use App\Models\ZiaKnowledgePack;
use Illuminate\Validation\Rule;

class UpdateZiaKnowledgePackRequest extends ApiFormRequest
{
  public function authorize(): bool
  {
    $pack = $this->route('zia_knowledge_pack');

    return $pack instanceof ZiaKnowledgePack
      && ($this->user()?->can('update', $pack) ?? false);
  }

  public function rules(): array
  {
    /** @var ZiaKnowledgePack $pack */
    $pack = $this->route('zia_knowledge_pack');
    $willBeFallback = $this->has('is_fallback')
      ? $this->boolean('is_fallback')
      : $pack->is_fallback;

    return [
      'plugin_version' => [
        Rule::requiredIf(! $willBeFallback),
        'nullable',
        'string',
        'max:32',
        Rule::unique('zia_knowledge_packs', 'plugin_version')->ignore($pack->id),
      ],
      'body' => ['sometimes', 'string'],
      'is_fallback' => ['sometimes', 'boolean'],
    ];
  }
}