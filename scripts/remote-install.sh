#!/bin/bash
# Runs on the instance after CI has synced the repo's wp-content into /srv/clidive/staging/blog.
# Moves the clidive theme and must-use plugins into the live WordPress tree with www-data ownership,
# and installs the wordpress.org plugins the mu-plugins depend on, at pinned versions.
set -euo pipefail
WP=/srv/clidive/data/wordpress/wp-content
STAGE=/srv/clidive/staging/blog
WPCLI=/srv/clidive/wp.sh

# OpenID Connect Generic Client: clidive-sso.php configures it and adds PKCE/nonce through its hooks,
# so the version is pinned (auto-updates off) and only changed here after testing.
OIDC_PLUGIN=daggerhart-openid-connect-generic
OIDC_PLUGIN_VERSION=3.11.3

# Only the theme this repo owns is replaced; other themes/plugins (installed from wordpress.org) are untouched.
sudo rsync -a --delete "$STAGE/themes/clidive/" "$WP/themes/clidive/"
sudo rsync -a --delete "$STAGE/mu-plugins/" "$WP/mu-plugins/"
sudo chown -R www-data:www-data "$WP/themes/clidive" "$WP/mu-plugins"

current=$("$WPCLI" plugin get "$OIDC_PLUGIN" --field=version 2>/dev/null || true)
if [ "$current" != "$OIDC_PLUGIN_VERSION" ]; then
  "$WPCLI" plugin install "$OIDC_PLUGIN" --version="$OIDC_PLUGIN_VERSION" --force --activate
elif ! "$WPCLI" plugin is-active "$OIDC_PLUGIN"; then
  "$WPCLI" plugin activate "$OIDC_PLUGIN"
fi
if [ "$("$WPCLI" plugin auto-updates status "$OIDC_PLUGIN" --field=status)" != "disabled" ]; then
  "$WPCLI" plugin auto-updates disable "$OIDC_PLUGIN"
fi

"$WPCLI" cache flush >/dev/null 2>&1 || true
echo "deployed: theme $(find "$WP/themes/clidive" -type f | wc -l) files, mu-plugins: $(ls "$WP/mu-plugins" | tr '\n' ' ')"
echo "plugin: $OIDC_PLUGIN $("$WPCLI" plugin get "$OIDC_PLUGIN" --field=version) $("$WPCLI" plugin get "$OIDC_PLUGIN" --field=status)"
