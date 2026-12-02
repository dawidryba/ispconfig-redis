# Development

## Layout

```
redis/                     the extension package, mirrors the zip content
  version                  plain version string, no newline
  tables.php               tables announced to extension_module
  install/                 installer.php, file.list, schema.sql, drop.sql
  system/                  systemd template
  server/                  plugin, shared library, cron job
  interface/web/sites/     panel pages, form, list, templates, translations, menu
bin/build.sh               builds dist/redis-<version>.pkg
bin/install-local.php      installs or upgrades from a checkout on an ISPConfig server
tests/run.php              checks for the config generator and the INFO parser
tests/render-page.php      renders a panel page from the CLI with an in-memory session
```

The code follows ISPConfig conventions (tabs, `tform`/`listform`, `$app` global, `exec_safe`), because it runs inside
ISPConfig and should read like the rest of it.

## Tests

```sh
docker run --rm -v "$PWD":/app:ro -w /app php:8.2-cli php tests/run.php
```

The CI workflow lints every PHP file on PHP 7.4–8.4 and runs the same checks.

### Rendering panel pages without a browser

On a test server with the extension installed, as root:

```sh
php tests/render-page.php redis_instance_list.php admin
php tests/render-page.php redis_instance_edit.php admin "id=1"
php tests/render-page.php redis_instance_edit.php 5 "id=1"     # as the client with sys_group 5
```

The script loads the ISPConfig interface, puts a user into the session in memory only (`session_abort()` on exit, no
session row is written) and includes the page. It is a quick check for PHP errors and permissions, not a replacement
for clicking through the panel.

## Releasing

1. Bump `redis/version` (`printf '1.2.0' > redis/version`) and add a `CHANGELOG.md` entry.
2. Schema changes: keep `schema.sql` idempotent (`CREATE TABLE IF NOT EXISTS`) and add new columns to the
   `$columns` map in `installer.php::migrate()`, which runs on install and on every update.
3. `./bin/build.sh`, tag `vX.Y.Z`, attach `dist/redis-X.Y.Z.pkg` to the GitHub release.

## Publishing in the ISPConfig marketplace

The panel lists extensions from `https://repo.ispconfig.com/api/v1/list/` and downloads
`https://repo.ispconfig.com/packages/<name>-<version>.pkg`. The repository is run by ISPConfig UG; there is no public
upload. To get listed, send them the package and the metadata the list endpoint uses:

| Field | Value |
|---|---|
| `name` | `redis` |
| `title` | Redis for websites |
| `version` | from `redis/version` |
| `ispconfig_version` | `3.3` |
| `os` | `debian,ubuntu` |
| `dependencies` | (none) |
| `license` | `n` (no license key) |
| `description` | Private Redis instance per website: unix socket, systemd isolation, memory limits, statistics and charts. |
| `postinstall_info` | Manage instances under <b>Sites &gt; Redis</b>. |
| `link` | GitHub repository URL |

Two framework details the package already accounts for:

- `load_install_sql()` connects with `$conf['mysql']`, which does not exist in a standard server config, so the
  extension ships `schema.sql`/`drop.sql` instead of `install.sql`/`uninstall.sql` and runs them itself.
- `file.list` uses copies (`c:`), not symlinks, for server code: symlinks would point into the extensions directory,
  which the framework gives to the `ispconfig` user, while the targets are executed by root.
