<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class StorageHelper
{
  public static function deleteIfExists(?string $path, string $disk = 'public'): void
  {
    if ($path && Storage::disk($disk)->exists($path)) {
      Storage::disk($disk)->delete($path);
    }
  }
}
