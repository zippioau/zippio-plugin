<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class UserResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    return [
      'id' => $this->id,
      'firstname' => $this->firstname,
      'lastname' => $this->lastname,
      'username' => $this->username,
      'email' => $this->email,
      'avatar' => $this->avatar ? asset('storage/'.$this->avatar) : null,
      'email_verified_at' => $this->email_verified_at,
      'role' => $this->getRoleNames()->first(),
      'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->toArray(), fn () => $this->getRoleNames()->toArray()),
      'permissions' => $this->when(
        $this->relationLoaded('permissions') && $this->relationLoaded('roles'),
        fn () => $this->permissions
          ->merge($this->roles->flatMap(fn ($role) => $role->relationLoaded('permissions') ? $role->permissions : collect()))
          ->unique('id')
          ->pluck('name')
          ->sort()
          ->values()
          ->toArray(),
        fn () => $this->getAllPermissions()->pluck('name')->toArray(),
      ),
      'created_at' => $this->created_at,
      'updated_at' => $this->updated_at,
      'deleted_at' => $this->whenNotNull($this->deleted_at),
      $this->mergeWhen(isset($this->accessToken), [
        'accessToken' => $this->accessToken ?? null,
      ]),
    ];
  }
}
