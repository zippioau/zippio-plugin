#!/bin/sh
# Verify docker-compose.yml passes secrets via .env interpolation (no Docker secrets).

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"
. "$ROOT_DIR/scripts/tests/lib/env-keys.sh"

COMPOSE_FILE="$ROOT_DIR/docker-compose.yml"

assert_file_not_contains "$COMPOSE_FILE" '^secrets:$' 'no top-level Docker secrets block'
assert_file_not_contains "$COMPOSE_FILE" '^\s+secrets:\s*$' 'no service-level Docker secrets block'
assert_file_not_contains "$COMPOSE_FILE" '/run/secrets/' 'no /run/secrets mounts'
assert_file_not_contains "$COMPOSE_FILE" 'with-docker-secrets.sh' 'no secret entrypoint wrapper'
assert_file_not_contains "$COMPOSE_FILE" 'compose-env\.sh' 'no compose-env wrapper'
assert_file_not_contains "$COMPOSE_FILE" 'file:\s*.*secrets/' 'no file-based secrets mounts'
assert_file_not_contains "$COMPOSE_FILE" 'env_file:.*secrets' 'no env_file pointing at secrets/'

assert_file_contains "$COMPOSE_FILE" 'MARIADB_ROOT_PASSWORD: \$\{DB_ROOT_PASSWORD\}' \
	'MariaDB root password from .env'
assert_file_contains "$COMPOSE_FILE" 'MARIADB_PASSWORD: \$\{DB_PASSWORD\}' \
	'MariaDB user password from .env'
assert_file_contains "$COMPOSE_FILE" 'WORDPRESS_DB_PASSWORD: \$\{DB_PASSWORD\}' \
	'WordPress DB password from .env'
assert_file_contains "$COMPOSE_FILE" 'WORDPRESS_ADMIN_PASSWORD: \$\{WORDPRESS_ADMIN_PASSWORD' \
	'WordPress admin password from .env'
assert_file_contains "$COMPOSE_FILE" 'PMA_PASSWORD: \$\{DB_ROOT_PASSWORD\}' \
	'phpMyAdmin password from .env'
assert_file_contains "$COMPOSE_FILE" 'MAILER_PASSWORD: \$\{MAILER_PASSWORD' \
	'WordPress mailer password from .env'
assert_file_contains "$COMPOSE_FILE" 'ZIPPIO_ENCRYPTION_KEY: \$\{ZIPPIO_ENCRYPTION_KEY' \
	'WordPress encryption key from .env'
assert_file_contains "$COMPOSE_FILE" 'ZIPPIO_FS_SECRET_KEY: \$\{ZIPPIO_FS_SECRET_KEY' \
	'WordPress Freemius secret key from .env'
assert_file_contains "$COMPOSE_FILE" 'GOOGLE_RECAPTCHA_SECRET_KEY: \$\{GOOGLE_RECAPTCHA_SECRET_KEY' \
	'WordPress reCAPTCHA secret key from .env'

for env_var in $COMPOSE_ENV_SECRET_VARS; do
	pattern='\$\{'"${env_var}"
	assert_file_contains "$COMPOSE_FILE" "$pattern" \
		"docker-compose interpolates ${env_var} from .env"
done

assert_file_contains "$COMPOSE_FILE" 'WORDPRESS_DB_HOST: \$\{DB_HOST\}' \
	'non-secret DB_HOST still comes from .env'
assert_file_contains "$COMPOSE_FILE" 'ZIPPIO_FS_ID: \$\{ZIPPIO_FS_ID\}' \
	'public Freemius ID still comes from .env'
assert_file_contains "$COMPOSE_FILE" 'ZIPPIO_FS_PUBLIC_KEY: \$\{ZIPPIO_FS_PUBLIC_KEY\}' \
	'public Freemius key still comes from .env'
assert_file_contains "$COMPOSE_FILE" 'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL: \$\{ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL' \
	'ServiceM8 OAuth proxy base URL from .env'
assert_file_contains "$COMPOSE_FILE" 'ZIPPIO_PLACES_PROXY_URL: \$\{ZIPPIO_PLACES_PROXY_URL' \
	'Places proxy URL from .env'

printf 'docker-compose-env.test.sh: ok\n'
