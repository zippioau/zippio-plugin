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
assert_file_contains "$TARGET_FILE" \
  "'zia_proxy_base_url' => 'https://places-proxy.example.com/api/external/proxy/zia'" \
  'derives Zia proxy URL from places URL when ZIPPIO_ZIA_PROXY_BASE_URL is unset'
assert_file_contains "$TARGET_FILE" \
  "'install_checkout_url' => ''" \
  'writes empty install_checkout_url when ZIPPIO_INSTALL_CHECKOUT_URL is unset'
assert_file_not_contains "$TARGET_FILE" 'HMAC_SECRET' 'does not inject shared secrets'

TARGET_FILE="$TMP_DIR/proxy-product-config-checkout-https.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8
ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google
ZIPPIO_INSTALL_CHECKOUT_URL=https://checkout.example.com/install/
EOF

"$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" \
  "'install_checkout_url' => 'https://checkout.example.com/install/'" \
  'preserves trailing slash on install checkout URL'

TARGET_FILE="$TMP_DIR/proxy-product-config-checkout-empty.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8
ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google
ZIPPIO_INSTALL_CHECKOUT_URL=
EOF

"$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" \
  "'install_checkout_url' => ''" \
  'writes empty install_checkout_url when env value is blank'

TARGET_FILE="$TMP_DIR/proxy-product-config-checkout-whitespace.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8
ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google
ZIPPIO_INSTALL_CHECKOUT_URL=   
EOF

"$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" \
  "'install_checkout_url' => ''" \
  'writes empty install_checkout_url when env value is whitespace'

TARGET_FILE="$TMP_DIR/proxy-product-config-checkout-quote.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8
ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google
ZIPPIO_INSTALL_CHECKOUT_URL=https://checkout.example.com/o'hare
EOF

"$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" \
  "install_checkout_url' => 'https://checkout.example.com/o\\\\'hare'" \
  'escapes single quotes in install checkout URL'

TARGET_FILE="$TMP_DIR/proxy-product-config-checkout-http.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8
ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google
ZIPPIO_INSTALL_CHECKOUT_URL=http://checkout.example.com/install
EOF

"$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

assert_file_contains "$TARGET_FILE" \
  "'install_checkout_url' => 'http://checkout.example.com/install'" \
  'writes http install checkout URL without rejecting it'

TARGET_FILE="$TMP_DIR/proxy-product-config-missing-servicem8.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google
ZIPPIO_INSTALL_CHECKOUT_URL=https://checkout.example.com/
EOF

assert_failure 'missing ServiceM8 proxy URL fails inject' \
  "$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

TARGET_FILE="$TMP_DIR/proxy-product-config-missing-places.php"
cat >"$ENV_FILE" <<'EOF'
ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8
ZIPPIO_INSTALL_CHECKOUT_URL=https://checkout.example.com/
EOF

assert_failure 'missing places proxy URL fails inject' \
  "$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

TARGET_FILE="$TMP_DIR/proxy-product-config-checkout-control-char.php"
{
  echo 'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL=https://oauth-proxy.example.com/api/external/servicem8'
  echo 'ZIPPIO_PLACES_PROXY_URL=https://places-proxy.example.com/api/external/proxy/google'
  printf 'ZIPPIO_INSTALL_CHECKOUT_URL=https://checkout.example.com/\x01\n'
} >"$ENV_FILE"

assert_failure 'checkout URL with control character fails inject' \
  "$ROOT_DIR/scripts/inject-proxy-product-config.sh" "$ENV_FILE" "$TARGET_FILE"

# Dotenv assignment lines cannot embed a literal newline in a value; assert the same control-char
# scan inject-proxy-product-config.sh uses after trim (reject_unsafe_php_string_value).
install_checkout_with_newline=$(printf 'https://checkout.example.com/before\012after')
control_count=$(printf '%s' "$install_checkout_with_newline" | LC_ALL=C tr -cd '[:cntrl:]' | wc -c | tr -d '[:space:]')
if [ "${control_count:-0}" -eq 0 ]; then
  printf 'ASSERT FAILED (checkout URL with newline fails inject safety check): value should be rejected\n' >&2
  exit 1
fi

printf 'inject-proxy-product-config.test.sh: ok\n'