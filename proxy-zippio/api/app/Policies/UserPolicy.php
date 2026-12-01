<?php

namespace App\Policies;

use App\Models\User;
use App\Support\RoleHierarchy;

class UserPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('user.index');
  }

  public function view(User $user, User $model): bool
  {
    if (! $user->hasPermissionTo('user.show')) {
      return false;
    }

    if ($user->hasRole('studio')) {
      return $this->isSameStudioTenant($user, $model);
    }

    return true;
  }

  public function create(User $user): bool
  {
    return $user->hasPermissionTo('user.create');
  }

  public function update(User $user, User $model): bool
  {
    if (! $user->hasPermissionTo('user.update')) {
      return false;
    }

    if ($user->id !== $model->id && ! RoleHierarchy::canManage($user, $model)) {
      return false;
    }

    if ($user->hasRole('studio')) {
      return $this->isSameStudioTenant($user, $model);
    }

    return true;
  }

  public function delete(User $user, User $model): bool
  {
    if (! $user->hasPermissionTo('user.delete')) {
      return false;
    }

    return RoleHierarchy::canManage($user, $model);
  }

  public function deleteAny(User $user): bool
  {
    return $user->hasPermissionTo('user.delete');
  }

  public function restore(User $user, User $model): bool
  {
    if (! $user->hasPermissionTo('user.restore')) {
      return false;
    }

    return RoleHierarchy::canManage($user, $model);
  }

  public function restoreAny(User $user): bool
  {
    return $user->hasPermissionTo('user.restore');
  }

  private function isSameStudioTenant(User $user, User $model): bool
  {
    if ($user->id === $model->id) {
      return true;
    }

    $userStudioId = $user->studio?->id;
    $modelStudioId = $model->studio?->id;

    return $userStudioId !== null && $userStudioId === $modelStudioId;
  }
}
