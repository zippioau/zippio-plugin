#!/bin/sh
# Verify .env.example documents passwords and API keys (no secrets/ directory).

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"
. "$ROOT_DIR/scripts/tests/lib/env-keys.sh"

ENV_EXAMPLE="$ROOT_DIR/.env.example"

for env_var in $COMPOSE_ENV_SECRET_VARS; do
	assert_file_contains "$ENV_EXAMPLE" "^${env_var} =" \
		".env.example documents ${env_var}"
	# Each secret var must have a non-empty placeholder on its assignment line.
	assert_file_contains "$ENV_EXAMPLE" "^${env_var} = .+" \
		".env.example provides placeholder for ${env_var}"
done

assert_file_not_contains "$ENV_EXAMPLE" 'secrets/' '.env.example does not reference secrets/'
assert_file_not_contains "$ENV_EXAMPLE" 'secrets-init' '.env.example does not reference secrets-init'
assert_file_not_contains "$ENV_EXAMPLE" 'compose-env' '.env.example does not reference compose-env'
assert_file_not_contains "$ENV_EXAMPLE" 'with-docker-secrets' \
	'.env.example does not reference with-docker-secrets'
assert_file_not_contains_noncomment "$ENV_EXAMPLE" 'sk_[a-zA-Z0-9_]+' \
	'.env.example must not contain real Freemius secret keys'
assert_file_contains "$ENV_EXAMPLE" 'ZIPPIO_FS_ID = your-freemius-product-id' \
	'Freemius ID uses placeholder in .env.example'
assert_file_contains "$ENV_EXAMPLE" 'ZIPPIO_FS_PUBLIC_KEY = your-freemius-product-public-key' \
	'Freemius public key uses placeholder in .env.example'
assert_file_not_contains_noncomment "$ENV_EXAMPLE" 'pk_[a-zA-Z0-9_]+' \
	'.env.example must not contain real Freemius public keys'

assert_dir_not_exists "$ROOT_DIR/secrets" 'secrets/ directory removed'

printf 'env-example.test.sh: ok\n'
