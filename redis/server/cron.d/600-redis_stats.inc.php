<?php

class cronjob_redis_stats extends cronjob {

	protected $_schedule = '*/5 * * * *';
	protected $_run_at_new = true;

	private $retention = 691200;

	public function onRunJob() {
		global $app, $conf;

		$app->load('redis_ispconfig');
		$records = $app->db->queryAllRecords("SELECT redis_instance_id, system_user FROM redis_instance WHERE server_id = ? AND active = 'y'", $conf['server_id']);
		if(is_array($records)) {
			foreach($records as $rec) {
				if(!redis_ispconfig::valid_user($rec['system_user'])) continue;
				$info = redis_ispconfig::info(redis_ispconfig::socket($rec['system_user']));
				if($info === null) continue;
				$app->dbmaster->query(
					'INSERT INTO redis_instance_stats (redis_instance_id, tstamp, uptime, used_memory, maxmemory, `keys`, hits, misses, evicted, expired, clients, commands) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
					$rec['redis_instance_id'],
					time(),
					intval(@$info['uptime_in_seconds']),
					intval(@$info['used_memory']),
					intval(@$info['maxmemory']),
					$info['keys'],
					intval(@$info['keyspace_hits']),
					intval(@$info['keyspace_misses']),
					intval(@$info['evicted_keys']),
					intval(@$info['expired_keys']),
					intval(@$info['connected_clients']),
					intval(@$info['total_commands_processed'])
				);
			}
		}

		$app->dbmaster->query('DELETE FROM redis_instance_stats WHERE tstamp < ?', time() - $this->retention);

		parent::onRunJob();
	}
}
