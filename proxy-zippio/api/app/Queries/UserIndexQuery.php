<?php

namespace App\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserIndexQuery
{
  public function __construct(private readonly Request $request) {}

  public function build(): Builder
  {
    $query = User::with(['roles', 'roles.permissions', 'permissions']);

    $this->applyFilters($query);
    $this->applySorting($query);

    return $query;
  }

  private function applyFilters(Builder $query): void
  {
    if ($this->request->filled('firstname')) {
      $query->where('firstname', 'like', '%'.$this->request->input('firstname').'%');
    }

    if ($this->request->filled('lastname')) {
      $query->where('lastname', 'like', '%'.$this->request->input('lastname').'%');
    }

    if ($this->request->filled('username')) {
      $query->where('username', 'like', '%'.$this->request->input('username').'%');
    }

    if ($this->request->filled('email')) {
      $query->where('email', 'like', '%'.$this->request->input('email').'%');
    }

    if ($this->request->filled('role')) {
      $roles = $this->request->input('role');
      if (is_array($roles)) {
        $query->whereHas('roles', function ($q) use ($roles) {
          $q->whereIn('name', $roles);
        });
      } else {
        $query->whereHas('roles', function ($q) use ($roles) {
          $q->where('name', $roles);
        });
      }
    }

    if ($this->request->filled('created_from')) {
      $query->whereDate('created_at', '>=', $this->request->input('created_from'));
    }

    if ($this->request->filled('created_to')) {
      $query->whereDate('created_at', '<=', $this->request->input('created_to'));
    }

    if ($this->request->filled('status')) {
      $status = $this->request->input('status');
      if ($status === 'deleted') {
        $query->onlyTrashed();
      } elseif ($status === 'active') {
        $query->whereNull('deleted_at');
      }
    }
  }

  private function applySorting(Builder $query): void
  {
    $sortBy = $this->request->input('sort_by');
    $sortOrder = strtolower($this->request->input('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';
    $allowed = [
      'id' => 'users.id',
      'firstname' => 'users.firstname',
      'lastname' => 'users.lastname',
      'username' => 'users.username',
      'email' => 'users.email',
      'created_at' => 'users.created_at',
    ];

    if ($sortBy && isset($allowed[$sortBy])) {
      $query->orderBy($allowed[$sortBy], $sortOrder);
    } else {
      $query->orderBy('users.lastname', 'asc');
    }
  }
}
