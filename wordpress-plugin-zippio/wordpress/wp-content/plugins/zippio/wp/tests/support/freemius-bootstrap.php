<?php

declare(strict_types=1);

/**
 * Helpers for loading zippio.php Freemius bootstrap in isolated PHPUnit processes.
 *
 * Full Freemius SDK init is not exercised here — ZIPPIO_FS_SKIP_SDK avoids loading
 * the vendored start.php, and fs_dynamic_init() is stubbed so tests can assert constants,
 * config wiring, and hook firing without a WordPress runtime.
 */

/** @var array<string, mixed>|null */
$GLOBALS['zippio_test_fs_config'] = null;

class Zippio_Test_Freemius_Bootstrap_Stub {
  /** @var array<string, list<callable>> */
  public array $filters = [];

  /** @var array<string, list<callable>> */
  public array $actions = [];

  public bool $activation_mode = false;

  public bool $registered = false;

  public function is_registered(bool $ignore_anonymous_state = false): bool {
    return $this->registered;
  }

  public function add_filter(string $hook, callable $callback): void {
    $this->filters[$hook][] = $callback;
  }

  public function add_action(string $hook, callable $callback): void {
    $this->actions[$hook][] = $callback;
  }

  public function is_activation_mode(): bool {
    return $this->activation_mode;
  }

  public function _connect_page_render(): void {
  }
}

function zippio_test_reset_freemius_state(): void {
  unset($GLOBALS['zippio_fs'], $GLOBALS['zippio_test_fs_config']);
  zippio_test_reset_actions();
}

function zippio_test_stub_fs_dynamic_init(): void {
  if (function_exists('fs_dynamic_init')) {
    return;
  }

  function fs_dynamic_init(array $config): object {
    $GLOBALS['zippio_test_fs_config'] = $config;

    $instance = new Zippio_Test_Freemius_Bootstrap_Stub();
    $GLOBALS['zippio_fs'] = $instance;

    return $instance;
  }
}

/**
 * @param array<string, string|false|null> $environment
 * @param array<string, mixed> $constants
 */
function zippio_test_load_main_plugin_file(
  array $environment = [],
  array $constants = [],
): void {
  zippio_test_reset_freemius_state();
  zippio_test_stub_fs_dynamic_init();

  if (!defined('ZIPPIO_FS_SKIP_SDK')) {
    define('ZIPPIO_FS_SKIP_SDK', true);
  }

  foreach ($environment as $name => $value) {
    if ($value === false || $value === null) {
      putenv($name);
      continue;
    }

    putenv($name.'='.$value);
  }

  foreach ($constants as $name => $value) {
    if (!defined($name)) {
      define($name, $value);
    }
  }

  require_once dirname(__DIR__, 2).'/zippio.php';
}

/**
 * @return array<string, mixed>
 */
function zippio_test_get_fs_config(): array {
  $config = $GLOBALS['zippio_test_fs_config'] ?? null;

  if (!is_array($config)) {
    throw new RuntimeException('fs_dynamic_init() was not called during plugin bootstrap.');
  }

  return $config;
}

function zippio_test_was_fs_dynamic_init_called(): bool {
  return is_array($GLOBALS['zippio_test_fs_config'] ?? null);
}
