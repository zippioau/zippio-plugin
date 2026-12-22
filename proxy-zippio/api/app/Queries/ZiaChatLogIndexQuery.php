<?php

namespace App\Queries;

use App\Models\ZiaChatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ZiaChatLogIndexQuery
{
  public function __construct(private readonly Request $request) {}

  public function build(): Builder
  {
    $query = ZiaChatLog::query();

    $this->applyFilters($query);
    $query->orderByDesc('created_at');

    return $query;
  }

  private function applyFilters(Builder $query): void
  {
    if ($this->request->filled('created_from')) {
      $query->whereDate('created_at', '>=', $this->request->input('created_from'));
    }

    if ($this->request->filled('created_to')) {
      $query->whereDate('created_at', '<=', $this->request->input('created_to'));
    }
  }
}