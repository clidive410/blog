# clidive410/blog

The Clidive WordPress site content that lives in version control: the theme and any custom
plugins. Hosting, deployment and backups are in [`infra`](https://github.com/clidive410/infra)
(`terraform/blog`).

```
wp-content/
  themes/       child theme for the site
  plugins/      custom plugins written for Clidive
  mu-plugins/   must-use plugins (always active):
                clidive-smtp.php     mail through SMTP from env/secrets
                clidive-sso.php      sign-in through the membership portal (OpenID Connect)
                clidive-members.php  members-only gating used by the theme
                clidive-programmes.php  reads the dive and training programmes from the membership portal
                clidive-cdn.php      serves static files from static.clidive.org
dev/            local WordPress in Docker for testing (never deployed)
docs/           screenshots for pull requests
```

Third-party themes and plugins are installed and updated from the WordPress admin, not committed
here. Site content (posts, pages, media) lives in the database and uploads volume on the server
and is covered by the backup script in `infra`.

## Testing locally

`dev/` runs a throwaway WordPress with Docker, using the theme and mu-plugins straight from this
checkout (edit a file, reload the page). Nothing in `dev/` is deployed. You only need Docker with
the Compose plugin; no access to the server or the production database.

```sh
docker compose -f dev/compose.yaml up -d                          # http://localhost:8080
docker compose -f dev/compose.yaml run --rm cli sh /opt/clidive/seed.sh
```

The seed script installs WordPress, activates the `clidive` theme and creates placeholder pages,
the four menus the header uses (`public`, `members`, `loggedin`, `loggedout`, with sub-menus three
levels deep), a home page with a two-image slider, and an `admin` user whose password it prints at
the end (set `WP_ADMIN_PASSWORD` to choose it). The header shows the club logo
(`themes/clidive/images/clidive-logo.png`, the theme's default header image).

- **Signed out** you get the `public` menu and LOGIN; sign in at `/wp-login.php` as `admin` to get
  the `members` menu and LOGOUT. SSO is not configured locally, so `clidive-sso.php` leaves the
  normal password login on.
- **ACF** is not installed: `dev/mu-plugins/clidive-dev.php` provides a minimal `get_field()` so the
  home page slider renders (slides come from the post meta `dev_slides`, attachment IDs).
- **Phone layout:** open the browser's device toolbar at a phone width (for example 390 px). Below
  920 px the header shows the logo and a menu button; the button opens the full menu, Escape closes
  it. To check the no-JavaScript fallback, disable JavaScript in the dev tools: the menu is then
  shown expanded under the logo.
- **User-agent branches:** `home.php` still picks slider image sizes with `wp_is_mobile()`; enable
  a phone user agent in the device toolbar (or `curl -A 'Mozilla/5.0 (iPhone ...) Mobile'`) to see them.
- PHP warnings and notices go to `docker compose -f dev/compose.yaml logs -f wordpress`, not into
  the page. Run WP-CLI with `docker compose -f dev/compose.yaml run --rm cli wp <command>`.
- Lint like CI: `find wp-content -name '*.php' -print0 | xargs -0 -n1 php -l`.

Other ports or hosts: `WP_PORT` (default `8080`), `WP_BIND` (default `127.0.0.1`; `0.0.0.0` to open
the site from another device such as a phone on the same network) and `WP_HOST` (the host name in
the site URL, default `localhost`), for example
`WP_BIND=0.0.0.0 WP_HOST=mybox.local WP_PORT=8099 docker compose -f dev/compose.yaml up -d`; use
the same variables for the seed command, since the site URL is fixed when WordPress is installed.
Remove everything (containers, database, uploads) with `docker compose -f dev/compose.yaml down -v`.

## Dive programme

The Dive Programme page (`themes/clidive/dive-programme-page.php`, `/diving/dive-programme/`) shows
the programme the Diving Officer keeps in the membership portal, read server to server from the
portal's `/api/programmes` by `mu-plugins/clidive-programmes.php` and laid out by
`themes/clidive/programme-portal.php`. The portal decides when a programme is released; nothing is
scheduled or published in WordPress.

| Request | Shows |
|---------|-------|
| `/diving/dive-programme/` | The latest programme released in the portal. While none is released: a short note that the programme is not available. |
| `?programme=2027` | That year, once released. Before its release only the Diving Officer, portal admins and WordPress editors see it, marked "Preview"; everyone else gets the page above, with no hint that the year exists. |

The parameter is `programme`, not `year`: WordPress reserves `year` for date archives. Who may
preview comes from the roles the portal reported at the person's last sign-in on this site, so a
Diving Officer role removed in the portal stops working here at their next sign-in.

- **Members and public.** Visitors who pass `clidive_can_view_members_content()` get the portal's
  members view: spaces, costs, deposit codes, the dive managers' email addresses and the notes for
  members, followed by the page's own content as before. Everyone else gets the public view, which
  does not contain those details at all. The members view needs the token shared with the portal
  (`PROGRAMME_API_TOKEN_FILE`, a Swarm secret from `infra`); it never reaches a browser.
- **Formatting.** The introduction, the notes for members and trip details are written in
  Markdown in the portal, which sends them rendered (`*_html`). The page filters that to a short
  list of tags (paragraphs, line breaks, bold, italic, links, lists, quotes, code) and to
  http(s), mailto and tel links before showing it. A portal that does not send the rendered
  texts yet is shown as plain text, as before.
- **Fast.** The plain page reads the programme from a cache (WordPress transients) that is
  refreshed from the portal at most once a minute, also while the answer is "nothing released".
  A normal page view makes no request to the portal.
- **`?programme=YYYY` is never from the cache:** it asks the portal on every view, so the Diving
  Officer sees an edit at once. Opening a released year this way also makes the plain page catch
  up on its next view. Previews of unreleased programmes are never cached at all.
- **Delay.** On the plain page an edit or a release shows within a minute.
- **It cannot break the page.** If the portal is unreachable, slow (3 s limit), answers with an
  error or with something that is not a programme, the plain page shows the last good answer (up
  to a day old), and the portal is left alone for 30 seconds. If the portal refuses the token
  (rotated on one side only), members see the public view until it is fixed; the error log says so.
  Without a programme to show, the page says that it is not available at the moment.
- **Titles.** The page's titles are typed in WordPress (and in All in One SEO) with a year. While
  a portal programme is shown, a year in the title, `og:title` and `twitter:title` becomes that
  programme's year, so nobody has to rename the page each year.
- **The old ACF programmes are not read any more.** The fields (`dive_programme`,
  `dive_programme_intro`, `dive_programme_contacts`, `training_programme`,
  `training_programme_contacts`) and their values are still in WordPress until they are deleted
  there (#18).
- **Settings** (container environment, set in `infra`): `PROGRAMME_API_URL` (the portal over the
  internal network; default: the public portal URL) and `PROGRAMME_API_TOKEN` or `_FILE`.

### Training programme

The Training Programme page (`themes/clidive/training-programme-page.php`,
`/training/training-programme/`) works the same way with the portal's training programme: the
latest released year and `?programme=2027` for one year. What differs: the page's own text stays
at the top for everyone (only while the programme has no introduction in the portal, which
replaces it), the line about the Training Officer is shown to members above the table,
and only portal admins and WordPress editors can preview an unreleased year (the Diving Officer
does not manage the training programme). Costs and the contacts' email addresses are in the
portal's members view only.

To try it locally, run a portal (see the `membership` repo) with a `PROGRAMME_API_TOKEN` and start
the dev site with the same token and the portal's address as seen from the container:

```sh
PROGRAMME_API_URL=http://host.docker.internal:8081 PROGRAMME_API_TOKEN=... docker compose -f dev/compose.yaml up -d
docker compose -f dev/compose.yaml run --rm cli wp post meta update <page id> _wp_page_template dive-programme-page.php   # or training-programme-page.php
```

The portal must listen on an address the container can reach (for example `LISTEN_ADDR=172.17.0.1:8081`,
the Docker bridge), not only on `127.0.0.1`.

## Deploying to the site

Every push to `main` that touches `wp-content/` runs `.github/workflows/deploy.yml`: PHP lint of every
file, then an rsync of `wp-content/themes/clidive` and `wp-content/mu-plugins` to the instance over
SSH (repository secret `SSH_PRIVATE_KEY`, a dedicated deploy key for the `admin` user), where
`scripts/remote-install.sh` moves them into the live WordPress tree with `www-data` ownership and
flushes the cache. Pull requests only lint. The same script installs and activates the
[OpenID Connect Generic Client](https://wordpress.org/plugins/daggerhart-openid-connect-generic/)
plugin at the version pinned in `scripts/remote-install.sh` (auto-updates off, because
`clidive-sso.php` relies on its hooks). Other themes and plugins installed from wordpress.org are
managed in WordPress itself and are never touched by this deploy.

## Static files (CDN)

`clidive-cdn.php` rewrites this site's static file URLs to `https://static.clidive.org` in front-end
HTML, so images, CSS and JS load from the Lightsail CDN set up in `infra` (`terraform/lightsail/cdn.tf`).
Pages themselves are not cached and still come from `www`. It only runs when the site URL is
`www.clidive.org`, so local WordPress is unaffected; to try it locally, return a host from the
`clidive_cdn_host` filter.

- **Spotlight Instagram feed:** its image URLs arrive from the `sl-insta` REST API after the page loads,
  so the plugin also rewrites those two responses. Other REST responses are left alone.
- **Allowed files:** the paths and extensions in `clidive_cdn_rewrite()` must stay within what Caddy
  serves on the CDN host (`Caddyfile.tftpl` in `infra`). URLs with a query string other than `ver` stay on `www`.
- **Caching:** files with `?ver=` are cached for a year, others for a day. Theme CSS and JS get their
  version from the file's modification time, so a deploy reaches visitors. A file replaced in the
  media library under the same name can take a day to update.
- **Rollback:** revert the plugin. Pages go back to loading everything from `www`.

## Sign-in (single sign-on with the membership portal)

Nobody signs in to WordPress with a password. The membership portal (`members.clidive.org`) is the
OpenID Connect provider and the source of truth; WordPress keeps minimal users.

**How it works.** The header LOGIN link, the "login" links in the page notes and `/login/` go to
`wp-login.php?force_redirect=1&redirect_to=<page>`, where the plugin sends the browser to
`<issuer>/oauth/authorize` (authorization code, PKCE S256, `state` and `nonce`). The member signs in
at the portal (email link or password) and comes back to
`/wp-admin/admin-ajax.php?action=openid-connect-authorize`; the plugin exchanges the code, checks the
ID token against the portal's JWKS, reads `/oauth/userinfo`, signs the user in and returns to the
page. `wp-login.php` shows only a "Sign in with Clidive" button. Logout (the LOGOUT menu item or
`wp-login.php?action=logout`) also ends the portal session through `<issuer>/oauth/end_session`,
which returns to the site home.

**Configuration** comes only from the WordPress container's environment (set by `infra`):
`OIDC_ISSUER` (`https://members.clidive.org`), `OIDC_CLIENT_ID` (`clidive-wordpress`) and
`OIDC_CLIENT_SECRET_FILE` (`/run/secrets/oidc_wordpress_secret`; `OIDC_CLIENT_SECRET` is accepted
instead). `clidive-sso.php` applies them through the plugin's `openid-connect-generic-settings`
filter, so anything saved on the plugin's settings page is ignored. Endpoints are the issuer plus
`/oauth/authorize`, `/oauth/token`, `/oauth/userinfo`, `/oauth/jwks` and `/oauth/end_session`; scopes
`openid email profile clidive offline_access`; users are identified by `email` (existing accounts
with the same email are linked) and created when missing. The redirect URI registered at the portal
is `https://<site host>/wp-admin/admin-ajax.php?action=openid-connect-authorize`. The plugin itself
sends neither PKCE nor a nonce, so `clidive-sso.php` adds both through its hooks (the verifier and
nonce are kept with the plugin's state for 30 minutes, long enough for an email-link sign-in).
Without that configuration or without the plugin, WordPress falls back to its normal password login.

**Users and roles**, set again at every sign-in from the `roles` claim:

| Portal roles contain | WordPress role |
|----------------------|----------------|
| `admin`              | `administrator` |
| `editor`             | `editor` |
| anything else        | `clidive_member` (custom role, `read` only) |

The portal only puts `admin`/`editor` in the claim after a *password* sign-in at the portal; after
an email-link sign-in a committee member is a `clidive_member` until they next sign in with their
portal password. User meta: `clidive_member_id`, `clidive_membership_status`
(`active|expired|none`), `clidive_roles` (JSON) and `clidive_last_sso` (timestamp). No other claims are
stored (no first/last name; the plugin's copies of the last claims are cut down to `iss`/`sub`). New
users and existing users taken over by SSO get a random, never-disclosed password. Members do not
get the toolbar or the dashboard.

**Members content** (`clidive_can_view_members_content()`) is shown to users whose
`clidive_membership_status` is `active` and to anyone who can `edit_posts` (editors, admins). Members
whose membership expired can sign in; they see the public pages with a short "your membership has
expired" note. A daily WP-Cron job (`clidive_sso_housekeeping`) sets the status to `none` for
`clidive_member` users who have not signed in for 400 days. Nothing is ever deleted automatically.

**Turned off:** password sign-in (`wp-login.php` POST, WP-Members forms, XML-RPC), password reset,
registration and application passwords. WP-CLI and cron are not affected.

**Break-glass** (portal down, or an administrator locked out) is WP-CLI on the instance:

```sh
/srv/clidive/wp.sh user create rescue you@example.org --role=administrator   # prints a password
/srv/clidive/wp.sh user update <user> --user_pass='<new password>'
/srv/clidive/wp.sh user set-role <user> administrator
```

Password sign-in stays refused while SSO is configured, so to use such a password temporarily remove
`clidive-sso.php` from `wp-content/mu-plugins` on the instance (the next deploy puts it back), or fix
the portal. Check what a user got from the portal with
`/srv/clidive/wp.sh user get <email> --field=roles` and `/srv/clidive/wp.sh user meta list <email> --keys=clidive_membership_status,clidive_roles,clidive_last_sso`.

**Testing.** Signed out, open a members page (for example the dive programme): no prices and a
"login" note. Follow the link: the browser goes to `members.clidive.org/oauth/authorize?...client_id=clidive-wordpress...code_challenge_method=S256`,
then the portal sign-in, then back to the same page with the prices shown. LOGOUT returns to the
home page signed out of both the site and the portal.

## Licence

GNU General Public License, version 3 or later: see [`LICENSE`](LICENSE). The theme is based on
[Responsive](https://wordpress.org/themes/responsive/) by CyberChimps, which is GPLv3, and the
must-use plugins build on WordPress (GPLv2 or later), so the whole repository is under the GPL.
Third-party scripts bundled with the theme keep their own GPL-compatible licences, noted in their
file headers and in `wp-content/themes/clidive/readme.txt`.
