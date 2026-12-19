#!/bin/sh
# Ensure plugin/wp release metadata stays aligned across zippio.php and readme.txt.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
PLUGIN_FILE=${ZIPPIO_METADATA_PLUGIN_FILE:-$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/zippio.php}
README_FILE=${ZIPPIO_METADATA_README_FILE:-$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/readme.txt}

extract_plugin_header() {
  field=$1
  sed -n "s/^ \* ${field}:[[:space:]]*//p" "$PLUGIN_FILE" | head -1 | tr -d '\r'
}

extract_readme_field() {
  field=$1
  sed -n "s/^${field}:[[:space:]]*//p" "$README_FILE" | head -1 | tr -d '\r'
}

plugin_version=$(extract_plugin_header "Version")
define_version=$(grep "define('ZIPPIO_VERSION'" "$PLUGIN_FILE" | sed -n "s/.*'\([^']*\)'.*/\1/p" | head -1)
readme_stable_tag=$(extract_readme_field "Stable tag")
plugin_requires_wp=$(extract_plugin_header "Requires at least")
plugin_requires_php=$(extract_plugin_header "Requires PHP")
readme_requires_wp=$(extract_readme_field "Requires at least")
readme_requires_php=$(extract_readme_field "Requires PHP")
define_min_wp=$(
  grep "define('ZIPPIO_MIN_WORDPRESS_VERSION'" "$PLUGIN_FILE" \
    | sed -n "s/.*'\([^']*\)'.*/\1/p" | head -1
)
define_min_php=$(
  grep "define('ZIPPIO_MIN_PHP_VERSION'" "$PLUGIN_FILE" \
    | sed -n "s/.*'\([^']*\)'.*/\1/p" | head -1
)
plugin_tested_up_to=$(extract_plugin_header "Tested up to")
readme_tested_up_to=$(extract_readme_field "Tested up to")
MATRIX_FILE=${ZIPPIO_METADATA_MATRIX_FILE:-$ROOT_DIR/compat/matrix.txt}

errors=0

fail() {
  printf '%s\n' "$1" >&2
  errors=$((errors + 1))
}

if [ -z "$plugin_version" ]; then
  fail "Could not read Version from $PLUGIN_FILE"
fi

if [ -z "$define_version" ]; then
  fail "Could not read ZIPPIO_VERSION from $PLUGIN_FILE"
fi

if [ -z "$readme_stable_tag" ]; then
  fail "Could not read Stable tag from $README_FILE"
fi

if [ -z "$plugin_requires_wp" ] || [ -z "$readme_requires_wp" ]; then
  fail "Could not read Requires at least from plugin header and readme.txt"
fi

if [ -z "$plugin_requires_php" ] || [ -z "$readme_requires_php" ]; then
  fail "Could not read Requires PHP from plugin header and readme.txt"
fi

if [ -z "$define_min_wp" ] || [ -z "$define_min_php" ]; then
  fail "Could not read ZIPPIO_MIN_WORDPRESS_VERSION or ZIPPIO_MIN_PHP_VERSION from $PLUGIN_FILE"
fi

if [ "$plugin_version" != "$define_version" ]; then
  fail "Version mismatch: plugin header has '$plugin_version', ZIPPIO_VERSION is '$define_version'"
fi

if [ "$plugin_version" != "$readme_stable_tag" ]; then
  fail "Version mismatch: plugin header has '$plugin_version', readme Stable tag is '$readme_stable_tag'"
fi

if [ "$plugin_requires_wp" != "$readme_requires_wp" ]; then
  fail "Requires at least mismatch: plugin header has '$plugin_requires_wp', readme.txt has '$readme_requires_wp'"
fi

if [ "$plugin_requires_php" != "$readme_requires_php" ]; then
  fail "Requires PHP mismatch: plugin header has '$plugin_requires_php', readme.txt has '$readme_requires_php'"
fi

if [ "$plugin_requires_wp" != "$define_min_wp" ]; then
  fail "Requires at least mismatch: plugin header has '$plugin_requires_wp', ZIPPIO_MIN_WORDPRESS_VERSION is '$define_min_wp'"
fi

if [ "$readme_requires_wp" != "$define_min_wp" ]; then
  fail "Requires at least mismatch: readme.txt has '$readme_requires_wp', ZIPPIO_MIN_WORDPRESS_VERSION is '$define_min_wp'"
fi

if [ "$plugin_requires_php" != "$define_min_php" ]; then
  fail "Requires PHP mismatch: plugin header has '$plugin_requires_php', ZIPPIO_MIN_PHP_VERSION is '$define_min_php'"
fi

if [ "$readme_requires_php" != "$define_min_php" ]; then
  fail "Requires PHP mismatch: readme.txt has '$readme_requires_php', ZIPPIO_MIN_PHP_VERSION is '$define_min_php'"
fi

if [ -z "$plugin_tested_up_to" ] || [ -z "$readme_tested_up_to" ]; then
  fail "Could not read Tested up to from plugin header and readme.txt"
fi

if [ "$plugin_tested_up_to" != "$readme_tested_up_to" ]; then
  fail "Tested up to mismatch: plugin header has '$plugin_tested_up_to', readme.txt has '$readme_tested_up_to'"
fi

if [ ! -f "$MATRIX_FILE" ]; then
  fail "Could not read compatibility matrix $MATRIX_FILE"
else
  # shellcheck disable=SC1091
  . "$ROOT_DIR/scripts/compat-lib.sh"
  if ! compat_assert_release_metadata "$MATRIX_FILE" "$define_min_wp" "$define_min_php" "$plugin_tested_up_to"; then
    errors=$((errors + 1))
  fi
fi

if [ "$errors" -gt 0 ]; then
  exit 1
fi

printf 'Plugin release metadata is consistent (%s, WP %s, PHP %s).\n' \
  "$plugin_version" "$plugin_requires_wp" "$plugin_requires_php"
