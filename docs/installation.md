# Installation

## Requirements

| | |
|---|---|
| ISPConfig | 3.3 or newer. The extension framework (`/usr/local/ispconfig/extensions`) appeared in 3.3. |
| OS | Debian 11+ or Ubuntu 22.04+ with systemd. Other systemd distributions work if you install the packages yourself. |
| Redis | 6 or newer (`redis-server` package). |
| PHP | `phpX.Y-redis` for every PHP-FPM version the websites use. |
| Database | The installer creates its tables with the MySQL root credentials from `/usr/local/ispconfig/server/lib/mysql_clientdb.conf`, the same ones ISPConfig uses to create client databases. |

## Install from git

On every ISPConfig server that hosts websites, as root:

```sh
git clone https://github.com/dawidryba/ispconfig-redis.git /opt/ispconfig-redis
php /opt/ispconfig-redis/bin/install-local.php
```

The script copies `redis/` to `/usr/local/ispconfig/extensions/redis` and then calls the extension's installer class the
same way the ISPConfig marketplace does (`install()` or `update()`, then `enable()`). It prints
`Installed redis extension 1.1.0` or `Updated …`.

### What the installer changes

| Where | What |
|---|---|
| packages | `redis-server` if missing (its default `redis-server.service` on port 6379 is disabled right after installing); `phpX.Y-redis` for each `/usr/sbin/php-fpmX.Y` without the extension, followed by a graceful `systemctl reload phpX.Y-fpm` |
| `/etc/systemd/system/redis-ispconfig@.service` | systemd template for the instances |
| `/etc/redis-ispconfig/` | one generated config per instance (`webNN.conf`) |
| `dbispconfig` | tables `redis_instance` and `redis_instance_stats` |
| `/usr/local/ispconfig/extensions/redis/` | the extension itself (`root:ispconfig`, no write access for the panel user) |
| `/usr/local/ispconfig/server/plugins-enabled/` | `redis_instance_plugin.inc.php` |
| `/usr/local/ispconfig/server/lib/classes/` | `redis_ispconfig.inc.php`, `cron.d/600-redis_stats.inc.php` |
| `/usr/local/ispconfig/interface/web/sites/` | list/edit/delete pages, form, templates, translations, menu entry (`lib/menu.d/redis.menu.php`) |

The full file list is `redis/install/file.list`.

## Upgrade

```sh
cd /opt/ispconfig-redis && git pull && php bin/install-local.php
```

An upgrade runs the schema migration, copies the new files and queues every instance on the server for a config
rewrite. Each instance restarts once on the next ISPConfig cron run, which empties its cache.

ISPConfig updates (`ispconfig_update.sh`) copy the panel files over the old ones and do not delete extra files, so the
extension survives them. Running `install-local.php` again afterwards is harmless and restores anything an update
might have touched.

## Marketplace package

```sh
./bin/build.sh          # dist/redis-1.1.0.pkg and dist/redis.pkg
```

The package is a zip with a top-level `redis/` directory, the layout the ISPConfig extension installer expects
(`install/installer.php`, `install/file.list`, `version`, `tables.php`). Extensions in **System → Extensions** come from
`repo.ispconfig.com`, which is run by ISPConfig UG; a package has to be accepted there before it shows up in the panel.
Until then, use the git install above. See [development.md](development.md#publishing-in-the-ispconfig-marketplace).

## Multi-server setups

- Install on the master (it serves the panel and stores the statistics) and on every web server.
- Instances run on the server that hosts the website (`server_id` of the website).
- Statistics are written to the master database by each server's cron.

## Uninstall

From **System → Extensions** if the extension was installed from the marketplace, or as root:

```sh
cd /usr/local/ispconfig/server && php -r '
require "lib/config.inc.php"; require "lib/app.inc.php";
$app->uses("extension_installer"); $app->load("extension_installer_base");
$app->extension_installer->uninstall_extension("redis");'
```

Uninstalling stops and removes all instances, the systemd template, the panel and server files and both tables.
`redis-server` and `phpX.Y-redis` packages stay installed.
