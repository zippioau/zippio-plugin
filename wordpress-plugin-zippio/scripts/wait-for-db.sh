#!/bin/sh
# Wait until MariaDB is initialized and WordPress can connect to it.

TIMEOUT="${DB_WAIT_TIMEOUT:-90}"
INTERVAL=2

elapsed=0
while [ "$elapsed" -lt "$TIMEOUT" ]; do
	if docker-compose exec -T db healthcheck.sh --connect --innodb_initialized 2>/dev/null \
		&& docker-compose run --rm --no-deps -T wordpress-cli wp db check 2>/dev/null; then
		echo "Database is ready"
		exit 0
	fi
	sleep "$INTERVAL"
	elapsed=$((elapsed + INTERVAL))
done

echo "Timed out waiting for database after ${TIMEOUT}s" >&2
exit 1
