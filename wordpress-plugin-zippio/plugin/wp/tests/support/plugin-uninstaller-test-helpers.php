<?php

declare(strict_types=1);

/**
 * Test helpers for PluginUninstallerTest (global namespace).
 */

if (!function_exists('zippio_test_define_zippio_fs')) {
  function zippio_test_define_zippio_fs(): void {
    if (function_exists('zippio_fs')) {
      return;
    }

    function zippio_fs(): ?object {
      global $zippio_fs;

      return (isset($zippio_fs) && is_object($zippio_fs)) ? $zippio_fs : null;
    }
  }
}

class Zippio_Test_Uninstall_WPDB extends Zippio_Test_WPDB {
  public string $options = 'wp_options';

  /** @var array<int, string> */
  public array $queries = [];

  public function query(string $query): int {
    $this->queries[] = $query;

    return 0;
  }
}

class Zippio_Test_Freemius_Action_Stub extends Zippio_Test_Freemius_Stub {
  /** @var array<string, array<int, callable>> */
  public array $registered_actions = [];

  public function add_action(string $hook, callable $callback): void {
    $this->registered_actions[$hook][] = $callback;
  }
}

function zippio_test_install_uninstall_wpdb(): void {
  $GLOBALS['wpdb'] = new Zippio_Test_Uninstall_WPDB();
}

/**
 * @return array<int, string>
 */
function zippio_test_get_uninstall_drop_tables(): array {
  global $wpdb;

  if (!$wpdb instanceof Zippio_Test_Uninstall_WPDB) {
    return [];
  }

  $tables = [];

  foreach ($wpdb->queries as $query) {
    if (preg_match('/DROP TABLE IF EXISTS `([^`]+)`/', $query, $matches) === 1) {
      $tables[] = $matches[1];
    }
  }

  return $tables;
}

/**
 * @return array<int, string>
 */
function zippio_test_get_uninstall_option_delete_patterns(): array {
  global $wpdb;

  if (!$wpdb instanceof Zippio_Test_Uninstall_WPDB) {
    return [];
  }

  $patterns = [];

  foreach ($wpdb->queries as $query) {
    if (preg_match("/DELETE FROM [^ ]+ WHERE option_name LIKE '([^']+)'/", $query, $matches) === 1) {
      $patterns[] = $matches[1];
    }
  }

  return $patterns;
}
