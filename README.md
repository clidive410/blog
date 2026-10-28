# clidive410/blog

The Clidive WordPress site content that lives in version control: the theme and any custom
plugins. Hosting, deployment and backups are in [`infra`](https://github.com/clidive410/infra)
(`terraform/blog`).

```
wp-content/
  themes/       child theme for the site
  plugins/      custom plugins written for Clidive
  mu-plugins/   must-use plugins (always active): clidive-smtp.php (SES mail via env/secrets)
```

Third-party themes and plugins are installed and updated from the WordPress admin, not committed
here. Site content (posts, pages, media) lives in the database and uploads volume on the server
and is covered by the backup script in `infra`.

## Deploying to the site

Every push to `main` that touches `wp-content/` runs `.github/workflows/deploy.yml`: PHP lint of every
file, then an rsync of `wp-content/themes/clidive` and `wp-content/mu-plugins` to the instance over
SSH (repository secret `SSH_PRIVATE_KEY`, a dedicated deploy key for the `admin` user), where
`scripts/remote-install.sh` moves them into the live WordPress tree with `www-data` ownership and
flushes the cache. Pull requests only lint. Themes and plugins installed from wordpress.org are
managed in WordPress itself and are never touched by this deploy.
