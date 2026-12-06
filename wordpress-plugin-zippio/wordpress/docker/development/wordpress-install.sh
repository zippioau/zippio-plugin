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

# Activate dev theme before Zippio: first activation runs flush_rewrite_rules and WP-CLI
# can silently skip a theme switch in the following command (second attempt would work).
wp theme activate starter

wp plugin activate zippio

if ! wp theme is-active starter 2>/dev/null; then
  wp theme activate starter
fi

wp theme list --field=name | grep -v '^starter$' | xargs -r wp theme delete || true

wp post list --post_type=post,page --format=ids | xargs -r wp post delete --force

FRONT_PAGE_ID=$(wp post create --post_type=page --post_title="Main page" --post_status=publish --porcelain)
BLOG_PAGE_ID=$(wp post create --post_type=page --post_title="Blog" --post_status=publish --porcelain)
wp option update show_on_front 'page'
wp option update page_on_front "$FRONT_PAGE_ID"
wp option update page_for_posts "$BLOG_PAGE_ID"

wp menu create "Main menu"
wp menu location assign "Main menu" main-menu
wp menu item add-post "Main menu" "$BLOG_PAGE_ID"