# Zippio Plugin — PHPUnit Tests

Pure unit tests for helpers, validators, and sanitizers run **without** Composer or a full WordPress install. WordPress functions are stubbed in `stubs/wordpress.php` and loaded via `bootstrap.php`.

## Requirements

- PHP 8.1+ (for PHPUnit 10)
- `curl` (only when downloading the PHPUnit phar via Make)

## Run tests (recommended)

From the repository root:

```bash
make plugin-wp-test
```

This downloads `tests/bin/phpunit.phar` on first run (if missing), ensures compiled admin/public assets exist (runs `make plugin-assets-build` via Docker when manifests are missing), and executes the suite. When Docker is running, `plugin-wp-test-post` resets bind-mount permissions so `www-data` can read `wordpress/wp-content/plugins/zippio/wp/assets/*/manifest.json` after tests (same fix as `make wordpress-fix-permissions`).

## Run tests manually

```bash
# Download PHPUnit phar (first time only)
mkdir -p wordpress/wp-content/plugins/zippio/wp/tests/bin
curl -LsSf https://phar.phpunit.de/phpunit-10.5.phar -o wordpress/wp-content/plugins/zippio/wp/tests/bin/phpunit.phar

# Run from wordpress/wp-content/plugins/zippio/wp/tests
cd wordpress/wp-content/plugins/zippio/wp/tests
php bin/phpunit.phar -c phpunit.xml.dist

# Or if phpunit is installed globally
phpunit -c phpunit.xml.dist

# Manual runs: many tests use @runInSeparateProcess and write into sys_get_temp_dir().
# If /tmp is tight (tmpfs quota), set TMPDIR like `make plugin-wp-test` does:
mkdir -p .tmp
TMPDIR="$(pwd)/.tmp" php bin/phpunit.phar -c phpunit.xml.dist
```

## Layout

| Path | Purpose |
|------|---------|
| `bootstrap.php` | Defines `ABSPATH`, loads stubs and plugin includes |
| `stubs/wordpress.php` | Minimal WordPress function stubs |
| `TestCase.php` | Base class extending `PHPUnit\Framework\TestCase` |
| `*Test.php` | Test classes (suffix `Test.php`) |
| `phpunit.xml.dist` | PHPUnit configuration |
| `bin/phpunit.phar` | PHPUnit binary (created by Make, not committed) |

## Adding tests

1. Create `SomethingTest.php` extending `Zippio\Tests\TestCase`.
2. Test pure logic in `includes/` — avoid functions that need a real database or HTTP unless you stub them.
3. Add new WordPress stubs to `stubs/wordpress.php` when production code calls unstubbed functions.

Integration tests against a real WordPress database are not part of this harness; use the project's Docker WordPress stack for manual or future integration coverage.
