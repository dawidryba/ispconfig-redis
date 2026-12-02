<?php

class redis_installer extends extension_installer_base {

	private $name = 'redis';
	private $unit_file = '/etc/systemd/system/redis-ispconfig@.service';
	private $conf_dir = '/etc/redis-ispconfig';

	public function install() {
		$this->setup_system();
		$this->migrate();
		parent::install();
	}

	public function update() {
		$this->setup_system();
		$this->migrate();
		$this->reapply_instances();
		parent::update();
	}

	public function uninstall() {
		$this->remove_instances();
		@unlink($this->unit_file);
		exec('systemctl daemon-reload');
		$this->run_sql_file('drop.sql');
		parent::uninstall();
	}

	public function enable() {
		global $app;

		$app->uses('extension_installer');
		$app->extension_installer->enable_files($this->name);
		parent::enable();
	}

	public function disable() {
		global $app;

		$app->uses('extension_installer');
		$app->extension_installer->disable_files($this->name);
		parent::disable();
	}

	private function setup_system() {
		global $app;

		if(!is_dir($this->conf_dir)) mkdir($this->conf_dir, 0755, true);
		copy($this->extension_basedir . '/' . $this->name . '/system/redis-ispconfig@.service', $this->unit_file);
		chmod($this->unit_file, 0644);
		exec('systemctl daemon-reload');

		if(!is_executable('/usr/bin/apt-get')) {
			$app->log('Redis extension: apt-get not found, install redis-server and the PHP redis extension manually', LOGLEVEL_WARN);
			return;
		}

		$install_server = !is_executable('/usr/bin/redis-server');
		$packages = $install_server ? array('redis-server') : array();
		$fpm_versions = array();
		foreach(glob('/usr/sbin/php-fpm*') as $binary) {
			if(!preg_match('/^php-fpm([0-9]+\.[0-9]+)$/', basename($binary), $m)) continue;
			if(file_exists('/etc/php/' . $m[1] . '/mods-available/redis.ini')) continue;
			$packages[] = 'php' . $m[1] . '-redis';
			$fpm_versions[] = $m[1];
		}
		if(empty($packages)) return;

		exec('DEBIAN_FRONTEND=noninteractive apt-get install -y -q ' . implode(' ', array_map('escapeshellarg', $packages)) . ' 2>&1', $output, $rc);
		if($rc != 0) {
			$app->log('Redis extension: apt-get install failed: ' . implode("\n", $output), LOGLEVEL_WARN);
			return;
		}
		if($install_server) exec('systemctl disable --now redis-server 2>&1');
		foreach($fpm_versions as $version) {
			exec('systemctl reload ' . escapeshellarg('php' . $version . '-fpm') . ' 2>&1');
		}
	}

	private function migrate() {
		$db = $this->run_sql_file('schema.sql');
		if(!$db) return;

		$columns = array(
			'maxmemory_policy' => "ALTER TABLE `redis_instance` ADD `maxmemory_policy` varchar(32) NOT NULL DEFAULT 'allkeys-lru' AFTER `maxmemory`",
		);
		foreach($columns as $column => $alter) {
			$result = $db->query("SHOW COLUMNS FROM `redis_instance` LIKE '" . $db->real_escape_string($column) . "'");
			if($result && $result->num_rows == 0) $db->query($alter);
		}
		$db->close();
	}

	/**
	 * @return mysqli|null open connection to the ISPConfig database with DDL rights, null when it cannot connect
	 */
	private function run_sql_file($file) {
		global $app, $conf;

		$clientdb_host = 'localhost';
		$clientdb_user = 'root';
		$clientdb_password = '';
		if(is_file($this->ispconfig_dir . '/server/lib/mysql_clientdb.conf')) {
			include $this->ispconfig_dir . '/server/lib/mysql_clientdb.conf';
		}

		mysqli_report(MYSQLI_REPORT_OFF);
		$db = @new mysqli($clientdb_host, $clientdb_user, $clientdb_password, $conf['db_database']);
		if($db->connect_errno) {
			$app->log('Redis extension: cannot connect to the database to create tables: ' . $db->connect_error, LOGLEVEL_WARN);
			return null;
		}

		$sql = file_get_contents($this->extension_basedir . '/' . $this->name . '/install/' . $file);
		if(!$db->multi_query($sql)) {
			$app->log('Redis extension: ' . $file . ' failed: ' . $db->error, LOGLEVEL_WARN);
		}
		while($db->more_results() && $db->next_result()) {
		}
		if($db->errno) {
			$app->log('Redis extension: ' . $file . ' failed: ' . $db->error, LOGLEVEL_WARN);
		}

		return $db;
	}

	private function reapply_instances() {
		global $app, $conf;

		$records = $app->db->queryAllRecords('SELECT redis_instance_id, active FROM redis_instance WHERE server_id = ?', $conf['server_id']);
		if(!is_array($records)) return;
		foreach($records as $rec) {
			$app->dbmaster->datalogUpdate('redis_instance', array('active' => $rec['active']), 'redis_instance_id', $rec['redis_instance_id'], true);
		}
	}

	private function remove_instances() {
		foreach(glob($this->conf_dir . '/web*.conf') as $file) {
			$user = basename($file, '.conf');
			if(!preg_match('/^web[0-9]+$/', $user)) continue;
			exec('systemctl disable --now ' . escapeshellarg('redis-ispconfig@' . $user . '.service') . ' 2>&1');
			@unlink($file);
			$dropin_dir = '/etc/systemd/system/redis-ispconfig@' . $user . '.service.d';
			@unlink($dropin_dir . '/memory.conf');
			@rmdir($dropin_dir);
		}
	}
}
