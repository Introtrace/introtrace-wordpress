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
| `bin/package.sh` | Builds `dist/introtrace.zip` with runtime files only. This is what ships |
| `bin/wp-env.sh`, `bin/smoke-test.sh` | Throwaway WordPress in Docker, and behaviour checks against it |
| `assets-src/`, `assets/` | Sources and rendered icon and banner for the WordPress.org listing. Not part of the plugin zip |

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

The WordPress side (head hook, settings screen and its validation, feeds, uninstall) is checked by a smoke test against a real WordPress in Docker:

```sh
bin/wp-env.sh up          # packages the plugin, starts WordPress + MariaDB, activates it
bin/smoke-test.sh         # 19 behaviour checks
bin/wp-env.sh down        # removes everything, including the saved passwords
```

Last run: WordPress 7.1.5, PHP 8.3.37, 19 passed.

### Plugin Check

The official [Plugin Check](https://wordpress.org/plugins/plugin-check/) runs against the packaged plugin. With the test site up, install it and run:

```sh
bin/wp-env.sh wp plugin install /var/www/html/plugin-check.zip --activate   # after docker cp-ing the zip in
bin/wp-env.sh wp plugin check introtrace
```

The containers can't always resolve wordpress.org, so download the zip on the host and `docker cp` it in. Last run: no errors.

### Directory images

```sh
bin/build-assets.sh       # renders assets/ from assets-src/ with headless Chromium
```

## Before submitting to WordPress.org

- [x] `Contributors:` in `readme.txt` is the WordPress.org username `introtrace`.
- [x] `Tested up to: 7.1`, matching the version the smoke test ran on (7.1.5).
- [x] Install, activate, and check the page source, settings screen, and invalid input. Automated in `bin/smoke-test.sh`; rerun per release.
- [x] Plugin Check: no errors.
- [x] Icon and banner images are in `assets/`. Upload them to the WordPress.org SVN `assets/` folder after approval.
- [x] `readme.txt` "External services" re-read against the deployed loader (no cookies, one `sessionStorage` key, no form access, debug headers off) and the privacy policy.
- [ ] Switch the repository to public. Plugins must be public and GPL-compatible.

## Licence

GPL-2.0-or-later. See [`LICENSE`](LICENSE).
