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

Not wired up yet. The plan is a workflow in this repo that syncs `wp-content/` into the
`clidive_wp_data` volume on the instance when `main` changes.
