#!/bin/sh
# Verify Docker secrets infrastructure and wrapper scripts were fully removed.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

REMOVED_SCRIPTS="
$ROOT_DIR/scripts/compose-env.sh
$ROOT_DIR/scripts/with-docker-secrets.sh
"

REMOVED_TEST_FILES="
$ROOT_DIR/scripts/tests/compose-env-init.test.sh
$ROOT_DIR/scripts/tests/compose-env-sourcing.test.sh
$ROOT_DIR/scripts/tests/compose-env.test.sh
$ROOT_DIR/scripts/tests/docker-compose-service-secrets.test.sh
$ROOT_DIR/scripts/tests/env-secrets-split.test.sh
$ROOT_DIR/scripts/tests/gitignore-secrets.test.sh
$ROOT_DIR/scripts/tests/with-docker-secrets.test.sh
$ROOT_DIR/scripts/tests/lib/compose-helpers.sh
"

REMOVED_REF_PATTERN='compose-env\.sh|with-docker-secrets\.sh|secrets-init|/run/secrets/'

SCAN_FILES="
$ROOT_DIR/Makefile
$ROOT_DIR/README.md
$ROOT_DIR/docker-compose.yml
$ROOT_DIR/.env.example
$ROOT_DIR/.gitignore
$ROOT_DIR/.cursor/rules/structure/docker.mdc
$ROOT_DIR/.cursor/rules/structure/overview.mdc
$ROOT_DIR/wordpress/docker/development/wordpress-install.sh
"

for script in $REMOVED_SCRIPTS; do
	assert_file_not_exists "$script" "removed script $(basename "$script")"
done

for test_file in $REMOVED_TEST_FILES; do
	assert_file_not_exists "$test_file" "removed test $(basename "$test_file")"
done

assert_dir_not_exists "$ROOT_DIR/secrets" 'secrets/ directory removed'

for file in $SCAN_FILES; do
	assert_file_not_contains "$file" "$REMOVED_REF_PATTERN" \
		"no removed Docker secrets references in $(basename "$file")"
done

assert_file_not_contains "$ROOT_DIR/Makefile" '^secrets-init:' \
	'Makefile has no secrets-init target'
assert_file_not_contains "$ROOT_DIR/Makefile" 'secrets/' \
	'Makefile does not reference secrets/ directory'

assert_file_contains "$ROOT_DIR/README.md" 'cp \.env\.example \.env' \
	'README documents .env copy step'
assert_file_contains "$ROOT_DIR/README.md" 'WORDPRESS_ADMIN_PASSWORD' \
	'README documents admin password in .env'

printf 'removed-docker-secrets.test.sh: ok\n'
