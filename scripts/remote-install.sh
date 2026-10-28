#!/bin/bash
# Runs on the instance after CI has synced the repo's wp-content into /srv/clidive/staging/blog.
# Moves the clidive theme and must-use plugins into the live WordPress tree with www-data ownership.
set -euo pipefail
WP=/srv/clidive/data/wordpress/wp-content
STAGE=/srv/clidive/staging/blog
# Only the theme this repo owns is replaced; other themes/plugins (installed from wordpress.org) are untouched.
sudo rsync -a --delete "$STAGE/themes/clidive/" "$WP/themes/clidive/"
sudo rsync -a --delete "$STAGE/mu-plugins/" "$WP/mu-plugins/"
sudo chown -R www-data:www-data "$WP/themes/clidive" "$WP/mu-plugins"
/srv/clidive/wp.sh cache flush >/dev/null 2>&1 || true
echo "deployed: theme $(find "$WP/themes/clidive" -type f | wc -l) files, mu-plugins: $(ls "$WP/mu-plugins" | tr '\n' ' ')"
