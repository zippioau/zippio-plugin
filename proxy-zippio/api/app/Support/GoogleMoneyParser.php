<?php

namespace App\Support;

final class GoogleMoneyParser
{
  public static function toFloat(?array $money): ?float
  {
    if ($money === null) {
      return null;
    }

    $units = isset($money['units']) ? (float) $money['units'] : 0.0;
    $nanos = isset($money['nanos']) ? (int) $money['nanos'] : 0;

    return $units + ($nanos / 1_000_000_000);
  }
}
