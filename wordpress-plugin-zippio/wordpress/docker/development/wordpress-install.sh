#!/bin/sh
set -eu

if ! wp core is-installed 2>/dev/null; then
  ADMIN_PASSWORD="${WORDPRESS_ADMIN_PASSWORD:-$(openssl rand -base64 16)}"
  if [ -z "${WORDPRESS_ADMIN_PASSWORD}" ]; then
    echo "WordPress admin password (save this): ${ADMIN_PASSWORD}"
  fi
  wp core install --url=localhost:8000 --title='Wordpress' --admin_user=admin --admin_email=admin@localhost.localdomain --skip-email --admin_password="${ADMIN_PASSWORD}"
fi

wp plugin delete hello
wp plugin delete akismet
wp plugin install classic-editor --activate

wp theme activate zippio

wp plugin activate zippio

if ! wp theme is-active zippio 2>/dev/null; then
  wp theme activate zippio
fi

wp theme list --field=name | grep -v '^zippio$' | xargs -r wp theme delete || true

# Drop WordPress default sample content only; the Zippio theme provisions its own pages on activation.
wp post list --post_type=post --name=hello-world --format=ids | xargs -r wp post delete --force || true
wp post list --post_type=page --name=sample-page --format=ids | xargs -r wp post delete --force || true

wp rewrite structure '/%postname%/' --hard

wp option update show_on_front 'posts'