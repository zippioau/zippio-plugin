#!/bin/sh
# Run one compatibility corner, or every row in compat/matrix.txt.
# Uses compose project zippio-compat and does not touch the daily `zippio` stack.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
# shellcheck disable=SC1091
. "$ROOT_DIR/scripts/compat-lib.sh"

MATRIX_FILE=${ZIPPIO_METADATA_MATRIX_FILE:-$ROOT_DIR/compat/matrix.txt}
COMPOSE_FILE=$ROOT_DIR/docker-compose.compat.yml
PROJECT=zippio-compat
PORT=${ZIPPIO_COMPAT_PORT:-8010}
VOLUME=zippio-compat-wordpress

compose() {
	docker-compose -f "$COMPOSE_FILE" -p "$PROJECT" "$@"
}

wp_cli() {
	compose run --rm --no-deps --user root wordpress-cli wp --allow-root "$@"
}

usage() {
	printf '%s\n' \
		"Usage: plugin-wp-compat.sh plan|images <wp> <php>|cell <label>|all|down" \
		"  plan          print the matrix and image tags" \
		"  images        print the WordPress and CLI image tags for a pair" \
		"  cell <label>  fresh install or upgrade smoke for one matrix row" \
		"  all           run every matrix row, stop on the first failure" \
		"  down          remove the zippio-compat containers and volumes"
}

require_metadata() {
	"$ROOT_DIR/scripts/check-plugin-release-metadata.sh"
}

php_lint() {
	php_version=$1
	printf 'PHP %s syntax check...\n' "$php_version"
	docker run --rm -v "$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp:/plugin:ro" -w /plugin "php:${php_version}-cli" \
		sh -c 'find . -name "*.php" -not -path "*/tests/*" -exec sh -c '\''for file; do if ! php -l "$file" >/dev/null; then php -l "$file"; exit 1; fi; done'\'' sh {} +'
}

wait_db() {
	elapsed=0
	while [ "$elapsed" -lt 90 ]; do
		if compose exec -T db healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then
			return 0
		fi
		sleep 2
		elapsed=$((elapsed + 2))
	done
	printf 'Timed out waiting for the compatibility database\n' >&2
	return 1
}

wait_http() {
	elapsed=0
	url="http://127.0.0.1:${PORT}/"
	while [ "$elapsed" -lt 180 ]; do
		status=$(curl -s -o /dev/null -w '%{http_code}' -L "$url" 2>/dev/null || printf '000')
		case $status in
			200|301|302) return 0 ;;
		esac
		sleep 2
		elapsed=$((elapsed + 2))
	done
	printf 'Timed out waiting for WordPress at %s\n' "$url" >&2
	return 1
}

fix_mount_permissions() {
	compose exec -T --user root wordpress chmod -R a+rX \
		/var/www/html/wp-content/plugins/zippio \
		/var/www/html/wp-content/themes/zippio
	compose exec -T --user root wordpress mkdir -p /var/www/html/wp-content/uploads
	compose exec -T --user root wordpress chown -R www-data:www-data /var/www/html/wp-content/uploads
}

install_site() {
	if ! wp_cli core is-installed >/dev/null 2>&1; then
		wp_cli core install \
			--url="http://127.0.0.1:${PORT}" \
			--title='Zippio compat' \
			--admin_user=admin \
			--admin_password=zippio-compat \
			--admin_email=admin@localhost.localdomain \
			--skip-email
	fi
	wp_cli theme activate zippio
	wp_cli plugin activate zippio
}

assert_runtime_versions() {
	expected_wp=$1
	expected_php=$2
	core_version=$(wp_cli core version | tr -d '\r')
	running_php=$(compose exec -T wordpress php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
	running_php=$(printf '%s' "$running_php" | tr -d '\r')
	case $core_version in
		"$expected_wp"|"$expected_wp".*) ;;
		*)
			printf 'WordPress core is %s, expected %s\n' "$core_version" "$expected_wp" >&2
			return 1
			;;
	esac
	if [ "$running_php" != "$expected_php" ]; then
		printf 'PHP is %s, expected %s\n' "$running_php" "$expected_php" >&2
		return 1
	fi
	printf 'Runtime is WordPress %s on PHP %s\n' "$core_version" "$running_php"
}

scan_debug_log() {
	log=$(compose exec -T wordpress sh -c 'if [ -f /var/www/html/wp-content/debug.log ]; then cat /var/www/html/wp-content/debug.log; fi' || true)
	if printf '%s\n' "$log" | grep -E 'plugins/zippio/|PHP (Fatal|Parse) error' >/dev/null; then
		printf 'debug.log reported plugin or fatal errors:\n%s\n' "$log" >&2
		return 1
	fi
}

smoke() {
	smoke_wp=$1
	smoke_php=$2
	wait_db
	wait_http
	fix_mount_permissions
	install_site
	assert_runtime_versions "$smoke_wp" "$smoke_php"
	wp_cli eval-file /tmp/compat-smoke.php
	status=$(curl -s -o /dev/null -w '%{http_code}' -L "http://127.0.0.1:${PORT}/" || printf '000')
	if [ "$status" != "200" ]; then
		printf 'Homepage returned HTTP %s\n' "$status" >&2
		return 1
	fi
	scan_debug_log
}

boot() {
	image=$1
	cli_image=$2
	export WORDPRESS_IMAGE="$image"
	export WORDPRESS_CLI_IMAGE="$cli_image"
	compose up -d --force-recreate --remove-orphans
}

replace_core() {
	target_image=$1
	printf 'Replacing WordPress core from %s\n' "$target_image"
	compose stop wordpress
	docker run --rm --user root \
		-v "${VOLUME}:/var/www/html" \
		"$target_image" \
		sh -c 'cp -a /usr/src/wordpress/. /var/www/html/ && chown -R www-data:www-data /var/www/html'
	export WORDPRESS_IMAGE="$target_image"
	compose up -d --force-recreate --no-deps wordpress
	wait_http
	wp_cli core update-db
}

run_cell() {
	label=$1
	wp=$2
	php_version=$3
	mode=$4
	from_wp=$5
	target_image=$(compat_image "$wp" "$php_version")
	cli_image=$(compat_cli_image "$php_version")

	printf '\n== %s (%s, WordPress %s, PHP %s) ==\n' "$label" "$mode" "$wp" "$php_version"
	php_lint "$php_version"
	compose down -v --remove-orphans >/dev/null 2>&1 || true

	case $mode in
		fresh)
			boot "$target_image" "$cli_image"
			smoke "$wp" "$php_version"
			;;
		upgrade)
			from_image=$(compat_image "$from_wp" "$php_version")
			boot "$from_image" "$cli_image"
			smoke "$from_wp" "$php_version"
			replace_core "$target_image"
			assert_runtime_versions "$wp" "$php_version"
			wp_cli plugin activate zippio
			wp_cli eval-file /tmp/compat-smoke.php
			scan_debug_log
			;;
		*)
			printf 'Unknown mode %s\n' "$mode" >&2
			return 1
			;;
	esac

	compose down -v --remove-orphans >/dev/null
	printf 'PASS %s\n' "$label"
}

print_plan() {
	while read -r label wp php mode from_wp; do
		printf '%s %s %s %s\n' "$label" "$mode" "$(compat_image "$wp" "$php")" "$(compat_cli_image "$php")"
		if [ "$mode" = "upgrade" ]; then
			printf '  from %s\n' "$(compat_image "$from_wp" "$php")"
		fi
	done <<EOF
$(compat_each_row "$MATRIX_FILE")
EOF
}

lookup_cell() {
	wanted=$1
	while read -r label wp php mode from_wp; do
		if [ "$label" = "$wanted" ]; then
			printf '%s %s %s %s %s\n' "$label" "$wp" "$php" "$mode" "$from_wp"
			return 0
		fi
	done <<EOF
$(compat_each_row "$MATRIX_FILE")
EOF
	printf 'Unknown compatibility cell %s\n' "$wanted" >&2
	return 1
}

command=${1:-}
case $command in
	plan)
		print_plan
		;;
	images)
		wp=${2:-}
		php_version=${3:-}
		if [ -z "$wp" ] || [ -z "$php_version" ]; then
			usage >&2
			exit 1
		fi
		compat_image "$wp" "$php_version"
		compat_cli_image "$php_version"
		;;
	cell)
		label=${2:-}
		if [ -z "$label" ]; then
			usage >&2
			exit 1
		fi
		require_metadata
		row=$(lookup_cell "$label")
		# shellcheck disable=SC2086
		set -- $row
		run_cell "$1" "$2" "$3" "$4" "$5"
		;;
	all)
		require_metadata
		while read -r label wp php mode from_wp; do
			run_cell "$label" "$wp" "$php" "$mode" "$from_wp"
		done <<EOF
$(compat_each_row "$MATRIX_FILE")
EOF
		;;
	down)
		compose down -v --remove-orphans
		;;
	*)
		usage >&2
		exit 1
		;;
esac
