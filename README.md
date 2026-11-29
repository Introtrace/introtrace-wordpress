# Introtrace for WordPress

WordPress plugin that prints the [Introtrace](https://introtrace.net) script at the top of a site's `<head>`, so analytics blocked by ad blockers can be recovered. The site owner enters an organization ID under **Settings > Introtrace**.

Readme for the WordPress.org directory: [`readme.txt`](readme.txt).

## Layout

| Path | What it is |
| --- | --- |
| `introtrace.php` | Plugin header and bootstrap |
| `includes/class-introtrace-validator.php` | Validates the organization ID and hostname. No WordPress calls |
| `includes/class-introtrace-snippet.php` | Builds the script. No WordPress calls |
| `includes/bootstrap.php` | **Generated.** The script template. Do not edit |
| `includes/class-introtrace-frontend.php` | Prints the script on `wp_head` at priority 0 |
| `includes/class-introtrace-settings.php` | Settings screen and suggested privacy policy text |
| `tests/` | Tests and fixtures generated from the dashboard's own snippet builder |

## Keeping the script in sync

The plugin must output exactly what the Introtrace dashboard gives customers. Regenerate the template and test fixtures whenever the dashboard's snippet changes:

```sh
bun bin/sync-bootstrap.mjs ../introtrace-frontend/packages/shell/src/lib/integrationSnippet.generated.ts
```

## Tests

No PHP is needed on the host. With Docker:

```sh
docker run --rm -v "$PWD":/app -w /app php:8.3-cli php tests/run.php
docker run --rm -v "$PWD":/app -w /app php:7.4-cli php tests/run.php   # minimum supported
```

The tests cover the script output against the dashboard's, the URL escaping, and input validation. They don't load WordPress.

The WordPress side (head hook, settings screen, saving, uninstall) was checked by hand on WordPress 6.9.4 with PHP 8.3, using the official `wordpress` and `mariadb` Docker images and WP-CLI. Repeat that check before each release.

## Before submitting to WordPress.org

- [x] `Contributors:` in `readme.txt` is the WordPress.org username `introtrace`.
- [ ] Confirm `Tested up to:` against the WordPress version you actually tested.
- [ ] Install and activate on a real site. Check the page source, the settings screen, and an invalid-input save. (Done once on 6.9.4 in Docker; repeat per release.)
- [ ] Run the [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin and fix what it reports.
- [ ] Add icon and banner assets for the directory listing.
- [ ] Re-read `readme.txt` "External services" against the loader and privacy policy.
- [ ] Switch the repository to public. Plugins must be public and GPL-compatible.

## Licence

GPL-2.0-or-later. See [`LICENSE`](LICENSE).
