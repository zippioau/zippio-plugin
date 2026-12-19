<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ZiaKnowledgePack;

class ZiaKnowledgePackPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('zia_knowledge_packs.show');
  }

  public function view(User $user, ZiaKnowledgePack $model): bool
  {
    return $user->hasPermissionTo('zia_knowledge_packs.show');
  }

  public function create(User $user): bool
  {
    return $user->hasPermissionTo('zia_knowledge_packs.create');
  }

  public function update(User $user, ZiaKnowledgePack $model): bool
  {
    return $user->hasPermissionTo('zia_knowledge_packs.update');
  }
}