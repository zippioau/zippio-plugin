<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfileUpdateService
{
  public function update(User $user, array $validated, Request $request): User
  {
    DB::transaction(function () use ($user, $validated, $request) {
      $this->applyUserAttributes($user, $validated);
      $this->applyAvatar($user, $request);
      $user->save();
    });

    $user->load('roles');

    return $user;
  }

  private function applyUserAttributes(User $user, array $validated): void
  {
    foreach (['firstname', 'lastname'] as $field) {
      if (isset($validated[$field])) {
        $user->{$field} = $validated[$field];
      }
    }

    if (isset($validated['email'])) {
      if ($validated['email'] !== $user->email) {
        $user->email_verified_at = null;
      }

      $user->email = $validated['email'];
    }
  }

  private function applyAvatar(User $user, Request $request): void
  {
    if ($request->hasFile('avatar')) {
      $this->deletePublicFile($user->avatar);
      $user->avatar = $request->file('avatar')->store('avatars', 'public');

      return;
    }

    if ($request->has('avatar') && in_array($request->input('avatar'), [null, ''], true)) {
      $this->deletePublicFile($user->avatar);
      $user->avatar = null;
    }
  }

  private function deletePublicFile(?string $path): void
  {
    if ($path && Storage::disk('public')->exists($path)) {
      Storage::disk('public')->delete($path);
    }
  }
}
