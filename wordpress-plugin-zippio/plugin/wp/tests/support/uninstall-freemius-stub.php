<?php

declare(strict_types=1);

/**
 * Minimal Freemius class for uninstall.php include tests.
 */
class Freemius {
  public static int $uninstall_hook_calls = 0;

  public static function _uninstall_plugin_hook(): void {
    self::$uninstall_hook_calls++;
  }
}