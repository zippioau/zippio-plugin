#!/bin/sh
# Verify Makefile uses docker-compose directly (no secrets-init or secret wrappers).

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

MAKEFILE="$ROOT_DIR/Makefile"

assert_file_not_contains "$MAKEFILE" 'secrets-init' 'Makefile has no secrets-init target'
assert_file_not_contains "$MAKEFILE" 'compose-env\.sh' 'Makefile does not call compose-env.sh'
assert_file_not_contains "$MAKEFILE" 'with-docker-secrets\.sh' \
	'Makefile does not call with-docker-secrets.sh'
assert_file_not_contains "$MAKEFILE" '/run/secrets/' 'Makefile does not reference /run/secrets'
assert_file_not_contains "$MAKEFILE" 'secrets/' 'Makefile does not reference secrets/ directory'

assert_file_contains "$MAKEFILE" 'COMPOSE := docker-compose' \
	'Makefile defines docker-compose variable'
assert_file_contains "$MAKEFILE" '\$\(COMPOSE\) up -d' \
	'docker-up starts services via docker-compose'
assert_file_contains "$MAKEFILE" 'PLUGIN_WP_ENV_FILE :=' \
	'plugin-wp-zip reads env file from .env or .env.production'

printf 'makefile-env.test.sh: ok\n'
