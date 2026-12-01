<?php

namespace App\Support;

use App\Models\User;

class RoleHierarchy
{
  private const RANKS = [
    'superadmin' => 3,
    'admin' => 2,
  ];

  public static function rank(string $role): int
  {
    return self::RANKS[$role] ?? 0;
  }

  public static function highestRank(User $user): int
  {
    $ranks = $user->getRoleNames()->map(fn (string $role) => self::rank($role));

    return $ranks->isEmpty() ? 0 : $ranks->max();
  }

  public static function canManage(User $actor, User $target): bool
  {
    return self::highestRank($actor) > self::highestRank($target);
  }

  public static function canAssignRole(User $actor, string $role): bool
  {
    return self::highestRank($actor) > self::rank($role);
  }
}
