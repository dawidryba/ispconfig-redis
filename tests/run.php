<?php

require __DIR__ . '/../redis/server/lib/redis_ispconfig.inc.php';

$failures = 0;
function check($name, $condition) {
	global $failures;
	if(!$condition) {
		$failures++;
		echo "FAIL $name\n";
	}
}

$info = redis_ispconfig::parse_info("# Server\r\nredis_version:7.0.15\r\nuptime_in_seconds:42\r\n\r\n# Memory\r\nused_memory:1048576\r\nmaxmemory:268435456\r\n# Keyspace\r\ndb0:keys=10,expires=3,avg_ttl=0\r\ndb1:keys=5,expires=0,avg_ttl=0\r\n");
check('version', $info['redis_version'] === '7.0.15');
check('used_memory', $info['used_memory'] === '1048576');
check('keys summed over databases', $info['keys'] === 15);
check('empty info has zero keys', redis_ispconfig::parse_info('')['keys'] === 0);

check('valid user', redis_ispconfig::valid_user('web39'));
check('user with path rejected', !redis_ispconfig::valid_user('web39/../x'));
check('non web user rejected', !redis_ispconfig::valid_user('root'));

check('policy whitelisted', redis_ispconfig::policy('volatile-ttl') === 'volatile-ttl');
check('unknown policy falls back', redis_ispconfig::policy("noeviction\nport 6379") === 'allkeys-lru');
check('maxmemory lower bound', redis_ispconfig::maxmemory(0) === 16);
check('maxmemory upper bound', redis_ispconfig::maxmemory(999999) === 65536);
check('memory_max adds headroom', redis_ispconfig::memory_max(256) === 448);

check('channel acl 6.0', !redis_ispconfig::has_channel_acl('Redis server v=6.0.16 sha=00000000:0 malloc=jemalloc-5.2.1 bits=64'));
check('channel acl 6.2', redis_ispconfig::has_channel_acl('Redis server v=6.2.0 sha=0'));
check('channel acl valkey 8', redis_ispconfig::has_channel_acl('Valkey server v=8.1.1 sha=0'));
check('channel acl unknown', redis_ispconfig::has_channel_acl(''));
check('config without channels', strpos(redis_ispconfig::build_config('web1', 64, 'allkeys-lru', false), '&*') === false);
$conf = redis_ispconfig::build_config('web39', 256, 'allkeys-lfu');
check('no tcp port', strpos($conf, "port 0\n") === 0);
check('socket path', strpos($conf, "unixsocket /run/redis-ispconfig/web39/redis.sock\n") !== false);
check('maxmemory in config', strpos($conf, "maxmemory 256mb\n") !== false);
check('policy in config', strpos($conf, "maxmemory-policy allkeys-lfu\n") !== false);
check('admin commands blocked', strpos($conf, '-@admin') !== false);

echo $failures === 0 ? "OK\n" : "$failures failed\n";
exit($failures === 0 ? 0 : 1);
