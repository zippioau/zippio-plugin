#!/bin/sh
# Compatibility matrix stays aligned with plugin release metadata.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
. "$ROOT_DIR/scripts/tests/lib/assert.sh"

MATRIX="$ROOT_DIR/compat/matrix.txt"
RUNNER="$ROOT_DIR/scripts/plugin-wp-compat.sh"
METADATA="$ROOT_DIR/scripts/check-plugin-release-metadata.sh"
COMPOSE="$ROOT_DIR/docker-compose.yml"
COMPAT_COMPOSE="$ROOT_DIR/docker-compose.compat.yml"

chmod +x "$RUNNER" "$METADATA"

assert_file_contains "$COMPOSE" 'image: wordpress:7\.2-php8\.2-apache' \
	'daily WordPress image stays pinned'
assert_file_not_contains "$COMPOSE" 'WORDPRESS_IMAGE' \
	'daily compose file does not take its image from the environment'
assert_file_contains "$COMPAT_COMPOSE" 'name: zippio-compat' \
	'compatibility stack uses its own project name'
assert_file_contains "$COMPAT_COMPOSE" 'name: zippio-compat-wordpress' \
	'compatibility WordPress volume is not the daily volume'

assert_success 'release metadata matches the matrix' "$METADATA"

assert_output_contains 'floor fresh wordpress:6\.7\.2-php8\.2-apache wordpress:cli-php8\.2' \
	'plan lists the floor images' \
	"$RUNNER" plan
assert_output_contains 'tested fresh wordpress:7\.2-php8\.2-apache wordpress:cli-php8\.2' \
	'plan lists the tested images' \
	"$RUNNER" plan
assert_output_contains 'upgrade upgrade wordpress:7\.2-php8\.2-apache wordpress:cli-php8\.2' \
	'plan lists the upgrade target' \
	"$RUNNER" plan
assert_output_contains 'from wordpress:6\.7\.2-php8\.2-apache' \
	'plan lists the upgrade source' \
	"$RUNNER" plan
assert_output_contains 'php-next fresh wordpress:7\.2-php8\.6-apache wordpress:cli-php8\.6' \
	'plan lists php-next images' \
	"$RUNNER" plan

assert_output_equals "$(printf 'wordpress:7.2-php8.2-apache\nwordpress:cli-php8.2')" \
	'images prints the official tags' \
	"$RUNNER" images 7.2 8.2

tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
cp "$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/zippio.php" "$tmp/zippio.php"
cp "$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/readme.txt" "$tmp/readme.txt"
cp "$MATRIX" "$tmp/matrix.txt"
sed -i 's/Tested up to:      7.2/Tested up to:      9.9/' "$tmp/zippio.php"

assert_failure 'header Tested up to must match readme.txt' \
	ZIPPIO_METADATA_PLUGIN_FILE="$tmp/zippio.php" \
	ZIPPIO_METADATA_README_FILE="$tmp/readme.txt" \
	ZIPPIO_METADATA_MATRIX_FILE="$tmp/matrix.txt" \
	"$METADATA"

sed -i 's/^tested     7.2        8.2/tested     9.9        8.2/' "$tmp/matrix.txt"
cp "$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/zippio.php" "$tmp/zippio.php"

assert_failure 'matrix tested row must match Tested up to' \
	ZIPPIO_METADATA_PLUGIN_FILE="$tmp/zippio.php" \
	ZIPPIO_METADATA_README_FILE="$tmp/readme.txt" \
	ZIPPIO_METADATA_MATRIX_FILE="$tmp/matrix.txt" \
	"$METADATA"

cp "$MATRIX" "$tmp/matrix.txt"
sed -i 's/^php-next   7.2/php-next   6.7.2/' "$tmp/matrix.txt"
cp "$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/zippio.php" "$tmp/zippio.php"
cp "$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp/readme.txt" "$tmp/readme.txt"

assert_failure 'php-next must use dev WordPress' \
	ZIPPIO_METADATA_PLUGIN_FILE="$tmp/zippio.php" \
	ZIPPIO_METADATA_README_FILE="$tmp/readme.txt" \
	ZIPPIO_METADATA_MATRIX_FILE="$tmp/matrix.txt" \
	"$METADATA"

cp "$MATRIX" "$tmp/matrix.txt"
printf 'php-8.7    7.2        8.7  fresh    -\n' >> "$tmp/matrix.txt"

assert_failure 'extra PHP rows are rejected' \
	ZIPPIO_METADATA_PLUGIN_FILE="$tmp/zippio.php" \
	ZIPPIO_METADATA_README_FILE="$tmp/readme.txt" \
	ZIPPIO_METADATA_MATRIX_FILE="$tmp/matrix.txt" \
	"$METADATA"

printf 'compat-matrix.test.sh: ok\n'