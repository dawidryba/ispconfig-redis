<?php

class redis_instance_plugin {

	var $plugin_name = 'redis_instance_plugin';
	var $class_name = 'redis_instance_plugin';

	function onInstall() {
		return false;
	}

	function onLoad() {
		global $app;

		$app->load('redis_ispconfig');
		$app->plugins->registerEvent('redis_instance_insert', $this->plugin_name, 'insert');
		$app->plugins->registerEvent('redis_instance_update', $this->plugin_name, 'update');
		$app->plugins->registerEvent('redis_instance_delete', $this->plugin_name, 'delete');
		$app->plugins->registerEvent('web_domain_delete', $this->plugin_name, 'web_domain_delete');
	}

	function insert($event_name, $data) {
		$this->apply($data['new']);
	}

	function update($event_name, $data) {
		if($data['old']['system_user'] != $data['new']['system_user']) {
			$this->remove($data['old']['system_user']);
		}
		$this->apply($data['new']);
	}

	function delete($event_name, $data) {
		$this->remove($data['old']['system_user']);
	}

	function web_domain_delete($event_name, $data) {
		global $app;

		$records = $app->db->queryAllRecords('SELECT redis_instance_id, system_user FROM redis_instance WHERE parent_domain_id = ?', $data['old']['domain_id']);
		if(!is_array($records)) return;
		foreach($records as $rec) {
			$this->remove($rec['system_user']);
			$app->dbmaster->datalogDelete('redis_instance', 'redis_instance_id', $rec['redis_instance_id']);
		}
	}

	private function apply($rec) {
		global $app;

		$user = $rec['system_user'];
		if(!redis_ispconfig::valid_user($user) || !preg_match('/^client[0-9]+$/', $rec['system_group'])) {
			$app->log('Redis: invalid system user/group for redis_instance ' . $rec['redis_instance_id'], LOGLEVEL_WARN);
			return;
		}
		if($rec['active'] != 'y') {
			$this->remove($user);
			return;
		}

		$policy = isset($rec['maxmemory_policy']) ? $rec['maxmemory_policy'] : 'allkeys-lru';
		if(!is_dir(redis_ispconfig::CONF_DIR)) mkdir(redis_ispconfig::CONF_DIR, 0755, true);
		$conf_file = redis_ispconfig::CONF_DIR . '/' . $user . '.conf';
		file_put_contents($conf_file, redis_ispconfig::build_config($user, $rec['maxmemory'], $policy, redis_ispconfig::has_channel_acl(shell_exec('redis-server --version 2>/dev/null'))));
		chmod($conf_file, 0644);

		$dropin_dir = redis_ispconfig::UNIT_DIR . '/' . redis_ispconfig::unit($user) . '.d';
		if(!is_dir($dropin_dir)) mkdir($dropin_dir, 0755, true);
		file_put_contents($dropin_dir . '/memory.conf', "[Service]\nMemoryMax=" . redis_ispconfig::memory_max($rec['maxmemory']) . "M\n");

		$app->system->exec_safe('systemctl daemon-reload');
		$app->system->exec_safe('systemctl enable ?', redis_ispconfig::unit($user));
		$app->system->exec_safe('systemctl restart ?', redis_ispconfig::unit($user));
		if($app->system->last_exec_retcode() != 0) {
			$app->log('Redis: ' . redis_ispconfig::unit($user) . ' failed to start, see journalctl -u ' . redis_ispconfig::unit($user), LOGLEVEL_ERROR);
			return;
		}
		$app->log('Redis: ' . redis_ispconfig::unit($user) . ' applied', LOGLEVEL_DEBUG);
	}

	private function remove($user) {
		global $app;

		if(!redis_ispconfig::valid_user($user)) return;

		$app->system->exec_safe('systemctl disable --now ?', redis_ispconfig::unit($user));
		@unlink(redis_ispconfig::CONF_DIR . '/' . $user . '.conf');
		$dropin_dir = redis_ispconfig::UNIT_DIR . '/' . redis_ispconfig::unit($user) . '.d';
		@unlink($dropin_dir . '/memory.conf');
		@rmdir($dropin_dir);
		$app->system->exec_safe('systemctl daemon-reload');
		$app->log('Redis: ' . redis_ispconfig::unit($user) . ' removed', LOGLEVEL_DEBUG);
	}
}
