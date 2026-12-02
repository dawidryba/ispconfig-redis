# Security model

## Isolation between websites

| Layer | Mechanism |
|---|---|
| Who can connect | The socket lives in `/run/redis-ispconfig/webNN/`, a directory with mode `0700` owned by the website user, and the socket itself is `0600`. Other websites, `www-data` and other clients' shell users get `Permission denied`. root can connect (used by the statistics cron). |
| Network | `port 0`, the unit runs with `PrivateNetwork=yes` and `RestrictAddressFamilies=AF_UNIX`. Nothing listens on TCP. |
| Process | Runs as the website user, `NoNewPrivileges`, `ProtectSystem=strict`, `ProtectHome`, `PrivateTmp`, `PrivateDevices`, kernel and cgroup protection. A compromised instance has the rights of the website it already belongs to and nothing more. |
| Memory | `maxmemory` inside Redis plus systemd `MemoryMax` (1.5 × limit + 64 MB). A website cannot use more memory by changing Redis settings. |
| Commands | ACL `-@admin -debug -module -monitor` blocks `CONFIG`, `SHUTDOWN`, `SAVE`, `REPLICAOF`, `ACL`, `DEBUG`, `MODULE`, `MONITOR` and the rest of `@admin`. Data commands, `FLUSHDB`/`FLUSHALL` (own instance only) and `INFO` stay available. |
| Persistence | None (`save ""`, `appendonly no`). Nothing is written to disk. |

## Panel

- Records carry ISPConfig's `sys_groupid`/`sys_perm_*` columns; list, edit and delete use the standard permission
  checks, so clients and resellers see only their own instances.
- `server_id`, `system_user` and `system_group` are copied from the website on every save and never read from the form.
  The website must be readable by the current user.
- Non-admins cannot change the memory limit; the value from the database is kept on save.
- The server plugin validates again: user `^web[0-9]+$`, group `^client[0-9]+$`, policy from a fixed list, memory
  clamped to 16–65536 MB. Values reach systemd only through `escapeshellarg`.

## Files installed as root

`bin/install-local.php` installs the extension directory as `root:ispconfig` with no write access for the panel user.
The server plugin, shared library and cron job are copied (not symlinked) into ISPConfig and owned by root, because
the ISPConfig server runs them as root.

Note: when installed through the ISPConfig marketplace, the framework itself creates
`/usr/local/ispconfig/extensions/<name>` owned by `ispconfig`, and the core `extension_module` (running as root)
includes `tables.php` from there. That is how the ISPConfig extension framework works for every extension, not
something this extension can change.

## Reporting a vulnerability

Please open a private security advisory on GitHub instead of a public issue.
