# Changelog

## 1.1.1 – 2026-12-09

- Redis 6.0 (Ubuntu 22.04): leave out channel permissions (`&*`), which 6.0 rejects; instances failed to start.
- Log an error when a Redis instance fails to start instead of reporting it as applied.

## 1.1.0 – 2026-12-02

- Statistics every 5 minutes (memory, keys, hit ratio, evictions, clients, commands/s), kept for 8 days.
- Charts for the last 24 hours and 7 days on the instance page.
- Selectable eviction policy (`maxmemory-policy`).
- Memory limits from 32 MB to 4 GB.
- Connection snippets for W3 Total Cache, Redis Object Cache and PHP sessions.
- German translation.
- Packaged for the ISPConfig extension framework: `installer.php`, `file.list`, `bin/build.sh`, `bin/install-local.php`.
- Installer creates tables with root database credentials and migrates existing installations.

## 1.0.0 – 2026-12-02

- Private Redis instance per website over a unix socket, managed under Sites → Redis.
- systemd template with hardening and a memory cap, ACL blocking administrative commands.
- Instance removed automatically when its website is deleted.
- English and Polish translations.
