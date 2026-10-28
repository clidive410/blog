# Clidive custom theme

Migrated from the old clidive.org site on 2026-10-27 (originally by Stefano Patacchiola, based on
the CyberChimps Responsive theme). Page templates: home (ACF slider), dive programme, training
programme, club contacts, members shop, resources, standard content page.

Changes since migration:
- `functions.php`: shims for `is_mobile()` / `is_tablet()` replacing the retired Mobble plugin.
- `home.php`, `footer.php`, `club-contacts-page.php`: hard-coded `https://www.clidive.org/...` links replaced with `home_url()` / `content_url()`.
- Members-only sections use `clidive_can_view_members_content()` (portal member via Caddy headers, or a WordPress editor) instead of `is_user_logged_in()`; short `<?` tags normalised.
