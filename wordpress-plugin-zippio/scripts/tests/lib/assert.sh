#!/bin/sh
# Shared assertions for shell script tests.

_run_command() {
	while [ "$#" -gt 0 ]; do
		case $1 in
			*=*)
				# shellcheck disable=SC2163,SC2086
				export $1
				shift
				;;
			*)
				break
				;;
		esac
	done
	"$@"
}

assert_equals() {
	expected=$1
	actual=$2
	message=${3:-}
	if [ "$expected" != "$actual" ]; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': expected [%s], got [%s]\n' "$expected" "$actual" >&2
		exit 1
	fi
}

assert_file_contains() {
	file=$1
	pattern=$2
	message=${3:-}
	if ! grep -qE "$pattern" "$file"; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s does not match %s\n' "$file" "$pattern" >&2
		exit 1
	fi
}

assert_file_not_contains() {
	file=$1
	pattern=$2
	message=${3:-}
	if grep -qE "$pattern" "$file"; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s unexpectedly matches %s\n' "$file" "$pattern" >&2
		exit 1
	fi
}

assert_file_not_contains_noncomment() {
	file=$1
	pattern=$2
	message=${3:-}
	if grep -vE '^\s*#' "$file" | grep -qE "$pattern"; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s unexpectedly matches %s (non-comment lines)\n' "$file" "$pattern" >&2
		exit 1
	fi
}

assert_success() {
	message=$1
	shift
	if ! _run_command "$@"; then
		printf 'ASSERT FAILED (%s): command failed: %s\n' "$message" "$*" >&2
		exit 1
	fi
}

assert_failure() {
	message=$1
	shift
	if _run_command "$@"; then
		printf 'ASSERT FAILED (%s): command succeeded but should fail\n' "$message" >&2
		exit 1
	fi
}

assert_output_contains() {
	pattern=$1
	message=$2
	shift 2
	output=$(_run_command "$@")
	if ! printf '%s' "$output" | grep -qE "$pattern"; then
		printf 'ASSERT FAILED (%s): output does not match %s\n' "$message" "$pattern" >&2
		printf 'Output was:\n%s\n' "$output" >&2
		exit 1
	fi
}

assert_output_equals() {
	expected=$1
	message=$2
	shift 2
	actual=$(_run_command "$@")
	assert_equals "$expected" "$actual" "$message"
}

assert_git_ignored() {
	path=$1
	message=${2:-}
	if ! git -C "$ROOT_DIR" check-ignore -q "$path"; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s is not gitignored\n' "$path" >&2
		exit 1
	fi
}

assert_git_not_ignored() {
	path=$1
	message=${2:-}
	if git -C "$ROOT_DIR" check-ignore -q "$path"; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s is gitignored but should be tracked\n' "$path" >&2
		exit 1
	fi
}

assert_file_mode() {
	file=$1
	expected_mode=$2
	message=${3:-}
	actual_mode=$(stat -c '%a' "$file" 2>/dev/null || stat -f '%OLp' "$file")
	assert_equals "$expected_mode" "$actual_mode" "$message"
}

assert_file_not_exists() {
	file=$1
	message=${2:-}
	if [ -e "$file" ]; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s still exists\n' "$file" >&2
		exit 1
	fi
}

assert_dir_not_exists() {
	dir=$1
	message=${2:-}
	if [ -d "$dir" ]; then
		printf 'ASSERT FAILED'
		if [ -n "$message" ]; then
			printf ' (%s)' "$message"
		fi
		printf ': %s still exists\n' "$dir" >&2
		exit 1
	fi
}
