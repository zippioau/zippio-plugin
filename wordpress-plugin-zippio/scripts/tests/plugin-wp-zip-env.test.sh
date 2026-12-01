#!/bin/sh
# Verify plugin-wp-zip release flow reads only public Freemius config from .env.production (or .env).

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

MAKEFILE="$ROOT_DIR/Makefile"
INJECT_SCRIPT="$ROOT_DIR/scripts/inject-freemius-product-config.sh"
PROXY_INJECT_SCRIPT="$ROOT_DIR/scripts/inject-proxy-product-config.sh"

assert_file_contains "$MAKEFILE" \
	'PLUGIN_WP_ENV_FILE :=' \
	'plugin-wp-zip defines production env file variable'

assert_file_contains "$MAKEFILE" \
	'\.env\.production' \
	'plugin-wp-zip prefers .env.production for Freemius config'

assert_file_contains "$MAKEFILE" \
	'inject-freemius-product-config\.sh "\$\(PLUGIN_WP_ENV_FILE\)"' \
	'plugin-wp-zip injects Freemius config from production env file'

assert_file_contains "$MAKEFILE" \
	'inject-proxy-product-config\.sh "\$\(PLUGIN_WP_ENV_FILE\)"' \
	'plugin-wp-zip injects proxy URLs from production env file'

assert_file_not_contains "$PROXY_INJECT_SCRIPT" 'ZIPPIO_SERVICEM8_OAUTH_HMAC_SECRET' \
	'proxy inject script does not read OAuth HMAC secret'

assert_file_not_contains "$PROXY_INJECT_SCRIPT" 'ZIPPIO_PROXY_GOOGLE_API_KEY' \
	'proxy inject script does not read Google API key'

assert_file_not_contains "$MAKEFILE" 'ZIPPIO_FS_SECRET_KEY' \
	'Makefile plugin-wp-zip target does not reference secret key'

assert_file_not_contains "$INJECT_SCRIPT" 'ZIPPIO_FS_SECRET_KEY' \
	'inject script does not read Freemius secret key'

assert_file_not_contains "$INJECT_SCRIPT" 'secrets/' \
	'inject script does not read Docker secret files'

TMP_DIR=$(mktemp -d)
trap 'rm -rf "$TMP_DIR"' EXIT

ENV_FILE="$TMP_DIR/.env"
TARGET_FILE="$TMP_DIR/freemius-product-config.php"

cat >"$ENV_FILE" <<'EOF'
ZIPPIO_FS_ID = 4242
ZIPPIO_FS_PUBLIC_KEY = pk_test_only_public_values
EOF

"$INJECT_SCRIPT" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" "'id' => 4242" 'injects product id from .env'
assert_file_contains "$TARGET_FILE" "'public_key' => 'pk_test_only_public_values'" \
	'injects public key from .env'
assert_file_not_contains "$TARGET_FILE" 'secret_key' 'release config excludes secret key'

printf 'plugin-wp-zip-env.test.sh: ok\n'
