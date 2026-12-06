#!/bin/sh
# Run shell tests for compose env layout.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)

for test_file in \
	"$ROOT_DIR/scripts/tests/docker-compose-env.test.sh" \
	"$ROOT_DIR/scripts/tests/env-example.test.sh" \
	"$ROOT_DIR/scripts/tests/gitignore-env.test.sh" \
	"$ROOT_DIR/scripts/tests/makefile-env.test.sh" \
	"$ROOT_DIR/scripts/tests/removed-docker-secrets.test.sh" \
	"$ROOT_DIR/scripts/tests/inject-freemius-product-config.test.sh" \
	"$ROOT_DIR/scripts/tests/inject-proxy-product-config.test.sh" \
	"$ROOT_DIR/scripts/tests/plugin-wp-zip-env.test.sh" \
	"$ROOT_DIR/scripts/tests/compat-matrix.test.sh"
do
	chmod +x "$test_file"
	"$test_file"
done

printf 'All script tests passed.\n'
