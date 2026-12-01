#!/bin/sh
# Bind-mounted plugin/theme files must be readable by www-data inside WordPress.
# wp-content/uploads must be writable by www-data for form file uploads.

PLUGIN_MOUNT=/var/www/html/wp-content/plugins/zippio
THEME_MOUNT=/var/www/html/wp-content/themes/starter
UPLOADS_DIR=/var/www/html/wp-content/uploads

if docker-compose ps --status running wordpress 2>/dev/null | grep -q wordpress; then
	docker-compose exec -T --user root wordpress chmod -R a+rX "$PLUGIN_MOUNT" "$THEME_MOUNT"
	docker-compose exec -T --user root wordpress mkdir -p "$UPLOADS_DIR"
	docker-compose exec -T --user root wordpress chown -R www-data:www-data "$UPLOADS_DIR"
	docker-compose exec -T --user root wordpress chmod -R ug+rwX "$UPLOADS_DIR"
else
	chmod -R a+rX plugin/wp theme/wp 2>/dev/null || true
fi
