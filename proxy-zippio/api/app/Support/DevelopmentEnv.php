<?php

namespace App\Support;

use Illuminate\Support\Env;

class DevelopmentEnv
{
  public static function optionalString(string $key): ?string
  {
    $value = Env::get($key);

    if (! is_string($value)) {
      return null;
    }

    $trimmed = trim($value);

    return $trimmed === '' ? null : $trimmed;
  }

  public static function optionalBoolean(string $key): ?bool
  {
    $value = env($key);

    if ($value === null || $value === '') {
      return null;
    }

    $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

    return is_bool($parsed) ? $parsed : null;
  }

  public static function optionalInt(string $key): ?int
  {
    $value = self::optionalString($key);

    if ($value === null || ! is_numeric($value)) {
      return null;
    }

    return (int) $value;
  }

  public static function optionalFloat(string $key): ?float
  {
    $value = self::optionalString($key);

    if ($value === null || ! is_numeric($value)) {
      return null;
    }

    return (float) $value;
  }

  /**
   * @return list<string>|null
   */
  public static function optionalList(string $key): ?array
  {
    $value = self::optionalString($key);

    if ($value === null) {
      return null;
    }

    $normalized = str_replace(["\r\n", "\r"], "\n", $value);
    $parts = preg_split('/[\n,]+/', $normalized) ?: [];
    $items = [];

    foreach ($parts as $part) {
      $trimmed = trim($part);
      if ($trimmed !== '') {
        $items[] = $trimmed;
      }
    }

    return $items === [] ? null : array_values(array_unique($items));
  }
}