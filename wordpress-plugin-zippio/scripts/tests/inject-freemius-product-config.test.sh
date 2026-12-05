#!/bin/sh
# Verify inject-freemius-product-config.sh still reads public Freemius config from .env.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

TMP_DIR=$(mktemp -d)
trap 'rm -rf "$TMP_DIR"' EXIT

ENV_FILE="$TMP_DIR/.env"
TARGET_FILE="$TMP_DIR/freemius-product-config.php"

cat >"$ENV_FILE" <<'EOF'
ZIPPIO_FS_ID = 12345
ZIPPIO_FS_PUBLIC_KEY = pk_test_public_key
ZIPPIO_FS_WP_ORG_GATEKEEPER = "OA7#test$7K1#gate"
EOF

"$ROOT_DIR/scripts/inject-freemius-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" "'id' => 12345" 'injects product id'
assert_file_contains "$TARGET_FILE" "'public_key' => 'pk_test_public_key'" 'injects public key'
assert_file_contains "$TARGET_FILE" 'OA7#test\$7K1#gate' 'injects wp.org gatekeeper with shell-safe escaping'
assert_file_contains "$TARGET_FILE" "'days' => 7" 'injects trial length'
assert_file_contains "$TARGET_FILE" "'is_require_payment' => true" 'trial requires payment method'
assert_file_not_contains "$TARGET_FILE" 'secret_key' 'does not inject secret key'

printf 'inject-freemius-product-config.test.sh: ok\n'
