<?php

declare(strict_types=1);

/**
 * Configurable Freemius stub for Zippio_License unit tests.
 */

class Zippio_Test_Freemius_License_Stub {
  public bool $is_cancelled = false;
  public bool $expired = false;
  public ?string $expiration = null;

  public function is_expired(): bool {
    return $this->expired;
  }

  public function is_active(): bool {
    return !$this->is_cancelled;
  }
}

class Zippio_Test_Freemius_Stub {
  public bool $registered = false;
  public bool $paying = false;
  public bool $trial = false;
  public bool $active_valid_license = false;
  public bool $can_use_premium = false;
  public ?Zippio_Test_Freemius_License_Stub $license = null;
  public ?string $site_url = 'https://example.com';
  public int $install_id = 0;
  public string $install_secret_key = '';
  public string $install_uid = '';
  public string $plan_name = 'Professional';
  public string $account_url = 'https://example.com/wp-admin/admin.php?page=zippio-account';

  public function get_activation_url($params = [], $network = null): string {
    return 'https://example.com/wp-admin/admin.php?page=zippio';
  }

  /** @var array<string, list<callable>> */
  public array $actions = [];

  /** @var array<string, int> */
  public array $call_counts = [];

  public function add_action(string $hook, callable $callback): void {
    $this->actions[$hook][] = $callback;
  }

  private function track_call(string $method): void {
    $this->call_counts[$method] = ($this->call_counts[$method] ?? 0) + 1;
  }

  public function is_registered(bool $ignore_anonymous_state = false): bool {
    $this->track_call('is_registered');

    return $this->registered;
  }

  public function is_paying(): bool {
    $this->track_call('is_paying');

    return $this->paying;
  }

  public function is_trial(): bool {
    $this->track_call('is_trial');

    return $this->trial;
  }

  public function has_active_valid_license(bool $check_expiration = true): bool {
    $this->track_call('has_active_valid_license');

    return $this->active_valid_license;
  }

  public function can_use_premium_code(): bool {
    $this->track_call('can_use_premium_code');

    return $this->can_use_premium;
  }

  public function _get_license(): ?Zippio_Test_Freemius_License_Stub {
    $this->track_call('_get_license');

    return $this->license;
  }

  public function get_site(): ?object {
    $this->track_call('get_site');

    if ($this->site_url === null) {
      return null;
    }

    return (object) [
      'url' => $this->site_url,
      'id' => $this->install_id,
      'secret_key' => $this->install_secret_key,
    ];
  }

  public function get_anonymous_id($blog_id = null): string {
    $this->track_call('get_anonymous_id');

    if ($this->install_uid !== '') {
      return $this->install_uid;
    }

    return md5('zippio-test-install-uid');
  }

  public function get_plan_name(): string {
    $this->track_call('get_plan_name');

    return $this->plan_name;
  }

  public function get_account_url($action = false, $params = [], $add_action_nonce = true): string {
    $this->track_call('get_account_url');

    return $this->account_url;
  }
}

function zippio_test_reset_fs_stub(): void {
  unset($GLOBALS['zippio_fs'], $GLOBALS['zippio_test_fs_stub']);
}

function zippio_test_set_fs_stub(Zippio_Test_Freemius_Stub $stub): void {
  $GLOBALS['zippio_test_fs_stub'] = $stub;
  $GLOBALS['zippio_fs'] = $stub;
}

function zippio_test_configure_active_license(string $expiration = '2027-06-15'): Zippio_Test_Freemius_Stub {
  $license = new Zippio_Test_Freemius_License_Stub();
  $license->expired = false;
  $license->expiration = $expiration;

  $stub = new Zippio_Test_Freemius_Stub();
  $stub->registered = true;
  $stub->paying = true;
  $stub->active_valid_license = true;
  $stub->can_use_premium = true;
  $stub->license = $license;
  $stub->install_id = 12_345;
  $stub->install_secret_key = 'fs-install-secret-for-tests';
  $stub->install_uid = 'a1b2c3d4e5f6789012345678abcdef01';

  zippio_test_set_fs_stub($stub);
  if (class_exists(\Zippio_License::class, false)) {
    \Zippio_License::invalidate_cache();
  }

  return $stub;
}

function zippio_test_configure_expired_license(string $expiration = '2025-01-01'): Zippio_Test_Freemius_Stub {
  $license = new Zippio_Test_Freemius_License_Stub();
  $license->expired = true;
  $license->expiration = $expiration;

  $stub = new Zippio_Test_Freemius_Stub();
  $stub->registered = true;
  $stub->paying = true;
  $stub->active_valid_license = true;
  $stub->can_use_premium = true;
  $stub->license = $license;

  zippio_test_set_fs_stub($stub);
  if (class_exists(\Zippio_License::class, false)) {
    \Zippio_License::invalidate_cache();
  }

  return $stub;
}

function zippio_test_get_fs_stub(): ?Zippio_Test_Freemius_Stub {
  $stub = $GLOBALS['zippio_test_fs_stub'] ?? null;

  return $stub instanceof Zippio_Test_Freemius_Stub ? $stub : null;
}
