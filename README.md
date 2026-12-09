<div align="center">

<a href="https://www.kr-design.pl"><img src=".github/kr-design.png" alt="KR Design" width="88"></a>

# Redis for ISPConfig

[![CI](https://github.com/dawidryba/ispconfig-redis/actions/workflows/ci.yml/badge.svg)](https://github.com/dawidryba/ispconfig-redis/actions/workflows/ci.yml)
[![License: BSD-3-Clause](https://img.shields.io/badge/license-BSD--3--Clause-blue)](LICENSE)
![ISPConfig](https://img.shields.io/badge/ISPConfig-3.3%2B-1e73be)
![PHP](https://img.shields.io/badge/PHP-7.4%20%E2%80%93%208.5-777bb4?logo=php&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-6.0%2B%20%7C%20Valkey-dc382d?logo=redis&logoColor=white)
<br>
![Debian](https://img.shields.io/badge/Debian-12%20%7C%2013-a81d33?logo=debian&logoColor=white)
![Ubuntu](https://img.shields.io/badge/Ubuntu-22.04%20%7C%2024.04%20%7C%2026.04-e95420?logo=ubuntu&logoColor=white)
![Languages](https://img.shields.io/badge/panel-EN%20%7C%20PL%20%7C%20DE-555)

</div>

Private Redis instances for ISPConfig websites, managed from the control panel.

Each website gets its own Redis process running as the website's system user, reachable only through a unix socket in a
directory nobody else can enter. Clients switch Redis on under **Sites → Redis**, copy the ready-made connection
snippet (W3 Total Cache, Redis Object Cache, PHP sessions) and watch memory, hit ratio and throughput on built-in
charts.

## Features

- One isolated Redis instance per website, created, changed and removed from the ISPConfig panel.
- No TCP port and no password to leak: unix socket in `/run/redis-ispconfig/webNN/` (mode 0700, owned by the website user).
- Process runs as the website user under a hardened systemd unit (`PrivateNetwork`, `ProtectSystem=strict`, memory cap).
- Memory limit per instance (admin only) and selectable `maxmemory-policy` (client).
- Administrative Redis commands (`CONFIG`, `DEBUG`, `MONITOR`, `MODULE`, …) blocked with an ACL.
- Statistics every 5 minutes, kept for 8 days: memory, keys, hit ratio, evictions, clients, commands/s, with charts for
  the last 24 hours and 7 days.
- Connection snippets in the panel for W3 Total Cache, Redis Object Cache and PHP sessions.
- Cleans up after itself: deleting a website in ISPConfig stops and removes its Redis instance.
- English, Polish and German translations.
- Packaged as an ISPConfig 3.3 extension (marketplace format), installable from git as well.

## Requirements

- ISPConfig 3.3 or newer (extension framework), single server or multi-server.
- Debian or Ubuntu with systemd. The installer adds `redis-server` and `phpX.Y-redis` for every installed PHP-FPM
  version through `apt-get`; on other systems install them yourself.
- Redis 6.0 or newer, or Valkey (ACL support). On Redis 6.0 (Ubuntu 22.04) channel permissions are left out, because
  6.0 allows all channels anyway.

## Install

From git, on every ISPConfig server that hosts websites, as root:

```sh
git clone https://github.com/dawidryba/ispconfig-redis.git
php ispconfig-redis/bin/install-local.php
```

Run the same command again after `git pull` to upgrade. Details, the marketplace package and uninstalling:
[docs/installation.md](docs/installation.md).

## Use

1. **Sites → Redis → Add Redis instance**, pick the website, save. The instance starts within a minute (ISPConfig cron).
2. Open the instance and copy the connection snippet, for example for W3 Total Cache:
   `unix:/run/redis-ispconfig/web12/redis.sock`.
3. Statistics and charts appear on the same page after the first 5-minute sample.

More in [docs/usage.md](docs/usage.md).

## Documentation

- [Installation, upgrade, uninstall](docs/installation.md)
- [Usage for admins and clients](docs/usage.md)
- [Architecture](docs/architecture.md)
- [Security model](docs/security.md)
- [Troubleshooting](docs/troubleshooting.md)
- [Development and packaging](docs/development.md)

## License

BSD 3-Clause, see [LICENSE](LICENSE).

---

<p align="center">
  <a href="https://www.kr-design.pl"><img src=".github/kr-design.png" alt="KR Design" width="40"></a><br>
  Made by <a href="https://www.kr-design.pl">KR Design</a><br>
  More ISPConfig extensions:
  <a href="https://github.com/dawidryba/ispconfig-site-tools">Site Tools</a> ·
  <a href="https://github.com/dawidryba/ispconfig-mail-insights">Mail Insights</a> ·
  <a href="https://github.com/dawidryba/ispconfig-wp-tools">WP Tools</a>
</p>
