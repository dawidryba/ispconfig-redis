# Troubleshooting

## The instance does not start

```sh
systemctl status redis-ispconfig@web12
journalctl -u redis-ispconfig@web12 -n 50
cat /etc/redis-ispconfig/web12.conf
```

| Message | Cause |
|---|---|
| `can't open config file … Permission denied` | The config directory is not readable by the website user. It must be `/etc/redis-ispconfig` (0755), not `/etc/redis`, which Debian restricts to the `redis` group. |
| no unit, no config | The change has not been processed yet. ISPConfig applies datalog entries from cron every minute; check **Monitor → Show Jobqueue** and `/var/log/ispconfig/ispconfig.log`. |
| `Unable to register function 'insert' from plugin 'redis_instance_plugin'` in debug log | `extensions/redis/active` or `tables.php` is missing, so `extension_module` does not announce the events. Run `bin/install-local.php` again. |

## PHP cannot connect

```sh
sudo -u web12 redis-cli -s /run/redis-ispconfig/web12/redis.sock ping
sudo -u web12 php -r '$r = new Redis; var_dump($r->connect("/run/redis-ispconfig/web12/redis.sock"));'
php-fpm8.2 -m | grep redis
```

- `Class "Redis" not found`: the `phpX.Y-redis` package is missing for the PHP version of the website, or PHP-FPM was not
  reloaded. ISPConfig "additional PHP versions" compiled into `/opt` need the extension built by hand.
- `Permission denied`: the code runs as a different user than the website (for example a cron job of another site).
- `No such file or directory`: the instance is inactive, or it restarted a moment ago.

## No statistics

- Samples are taken every 5 minutes, the first one shortly after the instance starts.
- `SELECT * FROM redis_instance_stats ORDER BY tstamp DESC LIMIT 5;` in `dbispconfig` shows whether the cron writes.
- The job is `/usr/local/ispconfig/server/lib/classes/cron.d/600-redis_stats.inc.php`; its next run is in the
  `sys_cron` table (`name = 'cronjob_redis_stats'`).

## Database errors during install

The installer creates tables with the root credentials from `/usr/local/ispconfig/server/lib/mysql_clientdb.conf`.
The `ispconfig` database user usually lacks `CREATE`/`ALTER`. Look for `Redis extension:` lines in
`/var/log/ispconfig/ispconfig.log`.
