#!/bin/sh
# Bind-mounted plugin/theme files must be readable by www-data inside WordPress.
# wp-content/uploads must be writable by www-data for form file uploads.

PLUGIN_MOUNT=/var/www/html/wp-content/plugins/zippio
THEME_MOUNT=/var/www/html/wp-content/themes/zippio
UPLOADS_DIR=/var/www/html/wp-content/uploads
PLUGIN_WP=wordpress/wp-content/plugins/zippio/wp
THEME_DIR=wordpress/wp-content/themes/zippio

if docker-compose ps --status running wordpress 2>/dev/null | grep -q wordpress; then
	docker-compose exec -T --user root wordpress chmod -R a+rX "$PLUGIN_MOUNT" "$THEME_MOUNT"
	docker-compose exec -T --user root wordpress mkdir -p "$UPLOADS_DIR"
	docker-compose exec -T --user root wordpress chown -R www-data:www-data "$UPLOADS_DIR"
	docker-compose exec -T --user root wordpress chmod -R ug+rwX "$UPLOADS_DIR"
else
	chmod -R a+rX "$PLUGIN_WP" "$THEME_DIR" 2>/dev/null || true
fi