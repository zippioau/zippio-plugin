# Shared parsing for compat/matrix.txt. Sourced by the metadata check and the
# compatibility runner. No side effects.

compat_image() {
	wp=$1
	php=$2
	printf 'wordpress:%s-php%s-apache\n' "$wp" "$php"
}

compat_cli_image() {
	php=$1
	printf 'wordpress:cli-php%s\n' "$php"
}

compat_version_ge() {
	left=$1
	right=$2
	php -r 'exit(version_compare($argv[1], $argv[2], ">=") ? 0 : 1);' "$left" "$right"
}

compat_version_gt() {
	left=$1
	right=$2
	php -r 'exit(version_compare($argv[1], $argv[2], ">") ? 0 : 1);' "$left" "$right"
}

compat_each_row() {
	file=$1
	while read -r label wp php mode from_wp extra || [ -n "${label:-}" ]; do
		[ -z "${label:-}" ] && continue
		case $label in
			''|\#*) continue ;;
		esac
		if [ -n "${extra:-}" ]; then
			printf 'compat matrix: row %s has too many fields\n' "$label" >&2
			return 1
		fi
		if [ -z "$wp" ] || [ -z "$php" ] || [ -z "$mode" ] || [ -z "$from_wp" ]; then
			printf 'compat matrix: row %s must have 5 fields\n' "$label" >&2
			return 1
		fi
		printf '%s %s %s %s %s\n' "$label" "$wp" "$php" "$mode" "$from_wp"
	done < "$file"
}

compat_row() {
	file=$1
	wanted=$2
	found=0
	line=
	while read -r label wp php mode from_wp; do
		if [ "$label" = "$wanted" ]; then
			found=$((found + 1))
			line="$wp $php $mode $from_wp"
		fi
	done <<EOF
$(compat_each_row "$file")
EOF
	if [ "$found" -eq 0 ]; then
		printf 'compat matrix: missing %s row in %s\n' "$wanted" "$file" >&2
		return 1
	fi
	if [ "$found" -ne 1 ]; then
		printf 'compat matrix: %s row appears %s times in %s\n' "$wanted" "$found" "$file" >&2
		return 1
	fi
	printf '%s\n' "$line"
}

compat_assert_release_metadata() {
	file=$1
	min_wp=$2
	min_php=$3
	tested_up_to=$4

	floor=$(compat_row "$file" floor) || return 1
	tested=$(compat_row "$file" tested) || return 1

	# shellcheck disable=SC2086
	set -- $floor
	floor_wp=$1
	floor_php=$2
	floor_mode=$3
	floor_from=$4

	# shellcheck disable=SC2086
	set -- $tested
	tested_wp=$1
	tested_php=$2
	tested_mode=$3
	tested_from=$4

	if [ "$floor_mode" != "fresh" ] || [ "$floor_from" != "-" ]; then
		printf 'compat matrix: floor row must be "fresh -"\n' >&2
		return 1
	fi
	if [ "$tested_mode" != "fresh" ] || [ "$tested_from" != "-" ]; then
		printf 'compat matrix: tested row must be "fresh -"\n' >&2
		return 1
	fi
	if [ "$floor_wp" != "$min_wp" ]; then
		printf 'compat matrix: floor WordPress is %s, Requires at least is %s\n' "$floor_wp" "$min_wp" >&2
		return 1
	fi
	if [ "$floor_php" != "$min_php" ]; then
		printf 'compat matrix: floor PHP is %s, Requires PHP is %s\n' "$floor_php" "$min_php" >&2
		return 1
	fi
	if [ "$tested_wp" != "$tested_up_to" ]; then
		printf 'compat matrix: tested WordPress is %s, Tested up to is %s\n' "$tested_wp" "$tested_up_to" >&2
		return 1
	fi
	if [ "$tested_php" != "$floor_php" ]; then
		printf 'compat matrix: tested row must use the minimum PHP (%s), found %s\n' "$floor_php" "$tested_php" >&2
		return 1
	fi

	php_next_rows=0

	while read -r label wp php mode from_wp; do
		case $mode in
			fresh|upgrade) ;;
			*)
				printf 'compat matrix: row %s has unknown mode %s\n' "$label" "$mode" >&2
				return 1
				;;
		esac
		case $php in
			[0-9]*.[0-9]*) ;;
			*)
				printf 'compat matrix: row %s has invalid PHP %s\n' "$label" "$php" >&2
				return 1
				;;
		esac
		if [ "$mode" = "fresh" ] && [ "$from_wp" != "-" ]; then
			printf 'compat matrix: fresh row %s must use "-" as from_wordpress\n' "$label" >&2
			return 1
		fi
		if [ "$mode" = "fresh" ] && [ "$php" != "$min_php" ]; then
			if [ "$label" != "php-next" ]; then
				printf 'compat matrix: use php-next for PHP above %s, not row %s\n' "$min_php" "$label" >&2
				return 1
			fi
			php_next_rows=$((php_next_rows + 1))
			if [ "$wp" != "$tested_up_to" ]; then
				printf 'compat matrix: php-next must use dev WordPress %s, not %s\n' \
					"$tested_up_to" "$wp" >&2
				return 1
			fi
			if ! compat_version_gt "$php" "$min_php"; then
				printf 'compat matrix: php-next PHP %s must be newer than Requires PHP %s\n' \
					"$php" "$min_php" >&2
				return 1
			fi
		fi
		if [ "$mode" = "upgrade" ] && [ "$from_wp" = "-" ]; then
			printf 'compat matrix: upgrade row %s needs from_wordpress\n' "$label" >&2
			return 1
		fi
		if [ "$mode" = "upgrade" ] && [ "$from_wp" != "$min_wp" ]; then
			printf 'compat matrix: upgrade row %s must start from Requires at least (%s)\n' "$label" "$min_wp" >&2
			return 1
		fi
		if [ "$mode" = "upgrade" ] && ! compat_version_ge "$wp" "$from_wp"; then
			printf 'compat matrix: upgrade row %s target WordPress must be newer than %s\n' "$label" "$from_wp" >&2
			return 1
		fi
	done <<EOF
$(compat_each_row "$file")
EOF

	if [ "$php_next_rows" -ne 1 ]; then
		printf 'compat matrix: expected exactly one php-next row above Requires PHP %s\n' "$min_php" >&2
		return 1
	fi
}
