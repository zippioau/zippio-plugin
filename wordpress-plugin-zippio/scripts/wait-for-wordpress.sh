#!/bin/sh
# Wait until WordPress responds via Traefik (default: http://localhost:8000).

URL="${WORDPRESS_URL:-http://localhost:8000}"
TIMEOUT="${WORDPRESS_WAIT_TIMEOUT:-60}"
INTERVAL=2

elapsed=0
while [ "$elapsed" -lt "$TIMEOUT" ]; do
	status=$(curl -s -o /dev/null -w '%{http_code}' -L "$URL" 2>/dev/null || echo "000")
	if [ "$status" = "200" ]; then
		echo "WordPress is ready at $URL"
		exit 0
	fi
	sleep "$INTERVAL"
	elapsed=$((elapsed + INTERVAL))
done

echo "Timed out waiting for WordPress at $URL (HTTP 200) after ${TIMEOUT}s" >&2
exit 1
