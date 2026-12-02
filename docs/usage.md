# Usage

## Creating an instance

**Sites → Redis → Add Redis instance**

| Field | Who can change it | Meaning |
|---|---|---|
| Website | admin, reseller, client (only on create) | The website the instance belongs to. One instance per website. |
| Memory limit | admin | `maxmemory`, 32 MB – 4 GB. Clients get 128 MB and see the value read-only. |
| Eviction policy | everyone | `maxmemory-policy`, what Redis removes when the limit is reached. |
| Active | everyone | Unchecking stops the instance and removes its config; checking starts it again (empty). |

Changes are applied by the ISPConfig server cron, usually within a minute, like any other change in the panel.

### Choosing an eviction policy

| Policy | Use it for |
|---|---|
| `allkeys-lru` (default) | Object or page cache: least recently used keys go first. |
| `allkeys-lfu` | Cache with a stable set of hot keys: least frequently used keys go first. |
| `volatile-lru`, `volatile-lfu`, `volatile-ttl`, `volatile-random` | Mixed data: only keys with an expiry are removed, keys without TTL are kept. |
| `allkeys-random` | Cache where all keys are equally valuable. |
| `noeviction` | Data that must not disappear silently. Writes fail with an error when memory is full. |

## Connecting

The instance page shows the exact values for the website. The socket path is always
`/run/redis-ispconfig/<website user>/redis.sock`, there is no password and no TCP port.

**W3 Total Cache** – Performance → General Settings → Object Cache: method *Redis*. Performance → Object Cache →
Redis hostname:port / IP:port: `unix:/run/redis-ispconfig/web12/redis.sock`.

**Redis Object Cache** (WordPress plugin) – in `wp-config.php` above "That's all, stop editing":

```php
define('WP_REDIS_SCHEME', 'unix');
define('WP_REDIS_PATH', '/run/redis-ispconfig/web12/redis.sock');
```

**PHP sessions** – Website → Options → Custom php.ini settings:

```ini
session.save_handler = redis
session.save_path = "unix:///run/redis-ispconfig/web12/redis.sock?database=1"
```

Sessions share the memory limit with everything else in the instance. With an `allkeys-*` policy they can be evicted
when memory runs out; use a separate database number (as above) and size the limit with room to spare, or choose a
`volatile-*` policy and give cache keys a TTL.

**Other applications** (Laravel, Symfony, Magento, Nextcloud, custom PHP) – use the socket path as host, port `0`, no
password. Databases `0`–`15` are available.

```php
$redis = new Redis();
$redis->connect('/run/redis-ispconfig/web12/redis.sock');
```

Only PHP running as the website user (PHP-FPM pool, cron jobs and shell users of that website) can connect.

## Statistics

The cron job `600-redis_stats` reads `INFO` from every active instance every 5 minutes and keeps 8 days of samples.
The instance page shows:

- current memory use against the limit, number of keys, hit ratio and evictions since the instance started,
  connected clients, uptime and the time of the last sample;
- charts for the last 24 hours or 7 days: memory used (MB), hit ratio per interval (%) and commands per second.

Gaps in the hit ratio and command charts mark restarts (counters start from zero) and intervals without cache lookups.

## Deleting

Deleting the instance in the panel stops it, removes its configuration and ends statistics collection; old samples expire after 8 days.
Deleting the website removes its instance automatically.
