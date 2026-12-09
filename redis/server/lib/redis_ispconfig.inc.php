<?php

class redis_ispconfig {

	const CONF_DIR = '/etc/redis-ispconfig';
	const RUN_DIR = '/run/redis-ispconfig';
	const UNIT_DIR = '/etc/systemd/system';

	public static $policies = array('allkeys-lru', 'allkeys-lfu', 'volatile-lru', 'volatile-lfu', 'volatile-ttl', 'allkeys-random', 'volatile-random', 'noeviction');

	public static function valid_user($user) {
		return is_string($user) && preg_match('/^web[0-9]+$/', $user) === 1;
	}

	public static function unit($user) {
		return 'redis-ispconfig@' . $user . '.service';
	}

	public static function socket($user) {
		return self::RUN_DIR . '/' . $user . '/redis.sock';
	}

	public static function maxmemory($mb) {
		return min(max(intval($mb), 16), 65536);
	}

	public static function policy($policy) {
		return in_array($policy, self::$policies, true) ? $policy : 'allkeys-lru';
	}

	public static function memory_max($mb) {
		return intval(self::maxmemory($mb) * 1.5) + 64;
	}

	/**
	 * @return bool true when the Redis/Valkey version in `redis-server --version` output knows channel permissions (6.2+)
	 */
	public static function has_channel_acl($version_output) {
		if(!preg_match('/v=([0-9]+\.[0-9]+(?:\.[0-9]+)?)/', (string)$version_output, $m)) return true;

		return version_compare($m[1], '6.2', '>=');
	}

	public static function build_config($user, $maxmemory, $policy, $channel_acl = true) {
		$dir = self::RUN_DIR . '/' . $user;

		return "port 0\n"
			. "unixsocket " . self::socket($user) . "\n"
			. "unixsocketperm 600\n"
			. "daemonize no\n"
			. "supervised systemd\n"
			. "logfile \"\"\n"
			. "dir " . $dir . "\n"
			. "save \"\"\n"
			. "appendonly no\n"
			. "databases 16\n"
			. "maxclients 256\n"
			. "maxmemory " . self::maxmemory($maxmemory) . "mb\n"
			. "maxmemory-policy " . self::policy($policy) . "\n"
			. "user default on nopass ~* " . ($channel_acl ? "&* " : "") . "+@all -@admin -debug -module -monitor\n";
	}

	/**
	 * @return array|null INFO fields as key => value, plus "keys" (sum over all databases); null when the socket does not answer
	 */
	public static function info($socket, $timeout = 2) {
		$fp = @stream_socket_client('unix://' . $socket, $errno, $errstr, $timeout);
		if(!$fp) return null;
		stream_set_timeout($fp, $timeout);
		fwrite($fp, "INFO\r\n");
		$head = fgets($fp);
		if($head === false || $head[0] !== '$') {
			fclose($fp);
			return null;
		}
		$length = intval(substr($head, 1)) + 2;
		$body = '';
		while(strlen($body) < $length && !feof($fp)) {
			$chunk = fread($fp, $length - strlen($body));
			if($chunk === false || $chunk === '') break;
			$body .= $chunk;
		}
		fclose($fp);

		return self::parse_info($body);
	}

	public static function parse_info($text) {
		$info = array('keys' => 0);
		foreach(preg_split('/\r?\n/', $text) as $line) {
			if($line === '' || $line[0] === '#' || strpos($line, ':') === false) continue;
			list($key, $value) = explode(':', $line, 2);
			$info[$key] = $value;
			if(preg_match('/^db[0-9]+$/', $key) && preg_match('/(?:^|,)keys=([0-9]+)/', $value, $m)) {
				$info['keys'] += intval($m[1]);
			}
		}

		return $info;
	}
}
