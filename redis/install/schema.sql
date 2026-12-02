CREATE TABLE IF NOT EXISTS `redis_instance` (
  `redis_instance_id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 0,
  `sys_perm_user` varchar(5) DEFAULT NULL,
  `sys_perm_group` varchar(5) DEFAULT NULL,
  `sys_perm_other` varchar(5) DEFAULT NULL,
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `parent_domain_id` int(11) unsigned NOT NULL DEFAULT 0,
  `system_user` varchar(255) NOT NULL DEFAULT '',
  `system_group` varchar(255) NOT NULL DEFAULT '',
  `maxmemory` int(11) unsigned NOT NULL DEFAULT 128,
  `maxmemory_policy` varchar(32) NOT NULL DEFAULT 'allkeys-lru',
  `active` enum('n','y') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`redis_instance_id`),
  UNIQUE KEY `parent_domain_id` (`parent_domain_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `redis_instance_stats` (
  `redis_instance_id` int(11) unsigned NOT NULL,
  `tstamp` int(11) unsigned NOT NULL,
  `uptime` int(11) unsigned NOT NULL DEFAULT 0,
  `used_memory` bigint(20) unsigned NOT NULL DEFAULT 0,
  `maxmemory` bigint(20) unsigned NOT NULL DEFAULT 0,
  `keys` int(11) unsigned NOT NULL DEFAULT 0,
  `hits` bigint(20) unsigned NOT NULL DEFAULT 0,
  `misses` bigint(20) unsigned NOT NULL DEFAULT 0,
  `evicted` bigint(20) unsigned NOT NULL DEFAULT 0,
  `expired` bigint(20) unsigned NOT NULL DEFAULT 0,
  `clients` int(11) unsigned NOT NULL DEFAULT 0,
  `commands` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`redis_instance_id`, `tstamp`),
  KEY `tstamp` (`tstamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
