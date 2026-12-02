# Architecture

```
 Panel (interface)                      Server (root, ISPConfig cron every minute)
 ─────────────────                      ──────────────────────────────────────────
 sites/redis_instance_edit.php          extension_module (core) reads tables.php
   │ tform + datalog                       │ announces redis_instance_insert/update/delete
   ▼                                       ▼
 dbispconfig.redis_instance ──datalog──▶ redis_instance_plugin
                                           │ writes /etc/redis-ispconfig/webNN.conf
                                           │ writes MemoryMax drop-in
                                           ▼
                                         systemctl enable/restart redis-ispconfig@webNN
                                           │
                                           ▼
                                         redis-server (User=webNN)
                                           socket /run/redis-ispconfig/webNN/redis.sock
                                           ▲
 dbispconfig.redis_instance_stats ◀──── cron.d/600-redis_stats (every 5 min, INFO over the socket)
   │
   ▼
 Charts on the instance page (Chart.js bundled with ISPConfig 3.3)
```

## Components

| File (in the package) | Installed to | Role |
|---|---|---|
| `tables.php` | `extensions/redis/` | Registers `redis_instance` with ISPConfig's `extension_module`, which turns datalog entries into plugin events. |
| `install/installer.php` | `extensions/redis/install/` | `install`, `update`, `uninstall`, `enable`, `disable` hooks called by the extension framework or `bin/install-local.php`. |
| `install/file.list` | `extensions/redis/install/` | Files the framework copies into ISPConfig on enable and removes on disable. |
| `install/schema.sql`, `install/drop.sql` | `extensions/redis/install/` | Idempotent schema and its removal, run by the installer with root database credentials. |
| `system/redis-ispconfig@.service` | `/etc/systemd/system/` | Instance template. |
| `server/lib/redis_ispconfig.inc.php` | `server/lib/classes/` | Paths, config generator, `INFO` client and parser shared by the plugin and the cron job. |
| `server/plugins/redis_instance_plugin.inc.php` | `server/plugins-enabled/` | Creates, updates and removes instances on datalog events; removes the instance of a deleted website. |
| `server/cron.d/600-redis_stats.inc.php` | `server/lib/classes/cron.d/` | Collects statistics and prunes samples older than 8 days. |
| `interface/web/sites/…` | `interface/web/sites/…` | List, form, delete, templates, EN/PL/DE translations, menu entry. |

## Database

`redis_instance` – one row per instance, with the usual ISPConfig permission columns (`sys_userid`, `sys_groupid`,
`sys_perm_*`) so the panel applies client and reseller visibility automatically.

| Column | Notes |
|---|---|
| `parent_domain_id` | `web_domain.domain_id`, unique |
| `server_id`, `system_user`, `system_group` | copied from the website on save, never taken from the form |
| `maxmemory` | MB |
| `maxmemory_policy` | one of the eight Redis policies, validated again on the server |
| `active` | `y`/`n` |

`redis_instance_stats` – `(redis_instance_id, tstamp)` primary key; cumulative counters from `INFO` (`hits`, `misses`,
`evicted`, `expired`, `commands`) plus `uptime`, `used_memory`, `maxmemory`, `keys`, `clients`. The panel turns counters
into per-interval rates and skips intervals where `uptime` went down (restart).

## Generated instance config

```
port 0
unixsocket /run/redis-ispconfig/web12/redis.sock
unixsocketperm 600
daemonize no
supervised systemd
logfile ""
dir /run/redis-ispconfig/web12
save ""
appendonly no
databases 16
maxclients 256
maxmemory 128mb
maxmemory-policy allkeys-lru
user default on nopass ~* &* +@all -@admin -debug -module -monitor
```

The systemd drop-in `redis-ispconfig@web12.service.d/memory.conf` sets `MemoryMax` to 1.5 × `maxmemory` + 64 MB, a
hard cap for fragmentation and client buffers on top of Redis' own limit.

## Lifecycle

| Event | Result |
|---|---|
| instance created / activated | config + drop-in written, unit enabled and restarted |
| limit or policy changed | config rewritten, unit restarted (cache emptied) |
| deactivated or deleted | unit disabled and stopped, config and drop-in removed |
| website deleted | its instance removed and the row deleted through the datalog |
| server reboot | enabled units start again, empty |
| extension upgrade | schema migration, every instance re-applied once |
