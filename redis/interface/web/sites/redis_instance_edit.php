<?php

$tform_def_file = "form/redis_instance.tform.php";

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('sites');

$app->uses('tpl,tform,tform_actions');
$app->load('tform_actions');

class page_action extends tform_actions {

	function onShowEnd() {
		global $app;

		$is_admin = $_SESSION["s"]["user"]["typ"] == 'admin';
		$app->tpl->setVar("is_admin", $is_admin ? 1 : 0);
		$app->tpl->setVar("maxmemory_value", $this->id > 0 ? $this->dataRecord["maxmemory"] : 128);

		if($this->id > 0) {
			$socket = '/run/redis-ispconfig/' . $this->dataRecord["system_user"] . '/redis.sock';
			$app->tpl->setVar("edit_disabled", 1);
			$app->tpl->setVar("parent_domain_id_value", $this->dataRecord["parent_domain_id"], true);
			$app->tpl->setVar("socket_path", $socket, true);
			$app->tpl->setVar("snippet_w3tc", 'unix:' . $socket, true);
			$app->tpl->setVar("snippet_wp_redis", "define('WP_REDIS_SCHEME', 'unix');\ndefine('WP_REDIS_PATH', '" . $socket . "');", true);
			$app->tpl->setVar("snippet_session", "session.save_handler = redis\nsession.save_path = \"unix://" . $socket . "?database=1\"", true);
			$this->showStats();
		} else {
			$app->tpl->setVar("edit_disabled", 0);
		}

		parent::onShowEnd();
	}

	private function showStats() {
		global $app;

		$week = isset($_GET['range']) && $_GET['range'] == '7d';
		$app->tpl->setVar("range_7d", $week ? 1 : 0);
		$rows = $app->db->queryAllRecords("SELECT * FROM redis_instance_stats WHERE redis_instance_id = ? AND tstamp > ? ORDER BY tstamp", $this->id, time() - ($week ? 604800 : 86400));
		if(empty($rows)) {
			$app->tpl->setVar("has_stats", 0);
			return;
		}

		$labels = $memory = $hit_ratio = $ops = array();
		$prev = null;
		foreach($rows as $row) {
			$labels[] = date($week ? 'd.m H:i' : 'H:i', $row['tstamp']);
			$memory[] = round($row['used_memory'] / 1048576, 1);
			$ratio = null;
			$rate = null;
			if($prev !== null && $row['uptime'] > $prev['uptime']) {
				$lookups = ($row['hits'] - $prev['hits']) + ($row['misses'] - $prev['misses']);
				if($lookups > 0) $ratio = round(100 * ($row['hits'] - $prev['hits']) / $lookups, 1);
				$seconds = $row['tstamp'] - $prev['tstamp'];
				if($seconds > 0) $rate = round(($row['commands'] - $prev['commands']) / $seconds, 1);
			}
			$hit_ratio[] = $ratio;
			$ops[] = $rate;
			$prev = $row;
		}

		$last = end($rows);
		$lookups = $last['hits'] + $last['misses'];
		$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		$app->tpl->setVar(array(
			'has_stats' => 1,
			'stats_time' => date('Y-m-d H:i', $last['tstamp']),
			'stats_used' => round($last['used_memory'] / 1048576, 1),
			'stats_max' => round($last['maxmemory'] / 1048576),
			'stats_used_pct' => $last['maxmemory'] > 0 ? round(100 * $last['used_memory'] / $last['maxmemory']) : 0,
			'stats_keys' => $last['keys'],
			'stats_hit_ratio' => $lookups > 0 ? round(100 * $last['hits'] / $lookups, 1) : 0,
			'stats_evicted' => $last['evicted'],
			'stats_clients' => $last['clients'],
			'stats_uptime' => round($last['uptime'] / 3600, 1),
			'chart_labels' => json_encode($labels, $json),
			'chart_memory' => json_encode($memory, $json),
			'chart_hit_ratio' => json_encode($hit_ratio, $json),
			'chart_ops' => json_encode($ops, $json),
		));
	}

	function onSubmit() {
		global $app;

		if($this->id > 0) {
			$old = $app->db->queryOneRecord("SELECT parent_domain_id, maxmemory FROM redis_instance WHERE redis_instance_id = ?", $this->id);
			$this->dataRecord["parent_domain_id"] = $old["parent_domain_id"];
		}

		$parent_domain = $app->db->queryOneRecord("SELECT domain_id, server_id, system_user, system_group FROM web_domain WHERE type = 'vhost' AND domain_id = ? AND " . $app->tform->getAuthSQL('r'), @$this->dataRecord["parent_domain_id"]);
		if(!$parent_domain || $parent_domain['domain_id'] != @$this->dataRecord['parent_domain_id']) {
			$app->tform->errorMessage .= $app->tform->lng("no_domain_perm");
		}

		$this->dataRecord["server_id"] = $parent_domain["server_id"];
		$this->dataRecord["system_user"] = $parent_domain["system_user"];
		$this->dataRecord["system_group"] = $parent_domain["system_group"];

		if($_SESSION["s"]["user"]["typ"] != 'admin') {
			$this->dataRecord["maxmemory"] = $this->id > 0 ? $old["maxmemory"] : 128;
		}

		parent::onSubmit();
	}

	function onAfterInsert() {
		$this->saveHiddenFields();
	}

	function onAfterUpdate() {
		$this->saveHiddenFields();
	}

	private function saveHiddenFields() {
		global $app;

		$app->db->query("UPDATE redis_instance SET server_id = ?, system_user = ?, system_group = ?, maxmemory = ? WHERE redis_instance_id = ?",
			$this->dataRecord["server_id"], $this->dataRecord["system_user"], $this->dataRecord["system_group"], $this->dataRecord["maxmemory"], $this->id);
	}
}

$page = new page_action;
$page->onLoad();
