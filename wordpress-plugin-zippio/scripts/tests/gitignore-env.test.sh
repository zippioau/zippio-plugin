#!/bin/sh
# Verify .env files are gitignored while .env.example remains tracked.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

assert_git_ignored '.env' '.env is gitignored'
assert_git_ignored '.env.production' '.env.production is gitignored'
assert_git_not_ignored '.env.example' '.env.example is tracked'
assert_git_not_ignored '.env.production.example' '.env.production.example is tracked'

assert_file_not_contains "$ROOT_DIR/.gitignore" '^/secrets/' \
	'gitignore does not reference secrets directory'

printf 'gitignore-env.test.sh: ok\n'
