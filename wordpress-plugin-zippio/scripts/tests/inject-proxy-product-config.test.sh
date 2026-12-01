#!/bin/sh
# Verify inject-proxy-product-config.sh reads proxy URLs from .env.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

TMP_DIR=$(mktemp -d)
trap 'rm -rf "$TMP_DIR"' EXIT

ENV_FILE="$TMP_DIR/.env"
TARGET_FILE="$TMP_DIR/proxy-product-config.php"

cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL = https://oauth-proxy.example.com/api/external/servicem8/
ZIPPIO_PLACES_PROXY_URL = https://places-proxy.example.com/api/external/proxy/google/
EOF

"$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" \
  "'servicem8_oauth_proxy_base_url' => 'https://oauth-proxy.example.com/api/external/servicem8'" \
  'injects ServiceM8 proxy base URL without trailing slash'
assert_file_contains "$TARGET_FILE" \
  "'places_proxy_url' => 'https://places-proxy.example.com/api/external/proxy/google'" \
  'injects places proxy URL without trailing slash'
assert_file_not_contains "$TARGET_FILE" 'HMAC_SECRET' 'does not inject shared secrets'

printf 'inject-proxy-product-config.test.sh: ok\n'
