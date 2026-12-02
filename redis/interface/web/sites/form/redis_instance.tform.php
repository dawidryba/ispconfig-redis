<?php

$form["title"] = "Redis";
$form["description"] = "";
$form["name"] = "redis_instance";
$form["action"] = "redis_instance_edit.php";
$form["db_table"] = "redis_instance";
$form["db_table_idx"] = "redis_instance_id";
$form["db_history"] = "yes";
$form["tab_default"] = "redis";
$form["list_default"] = "redis_instance_list.php";
$form["auth"] = 'yes';

$form["auth_preset"]["userid"] = 0;
$form["auth_preset"]["groupid"] = 0;
$form["auth_preset"]["perm_user"] = 'riud';
$form["auth_preset"]["perm_group"] = 'riud';
$form["auth_preset"]["perm_other"] = '';

$form["tabs"]['redis'] = array (
	'title' => "Redis",
	'width' => 100,
	'template' => "templates/redis_instance_edit.htm",
	'fields' => array (
		'parent_domain_id' => array (
			'datatype' => 'INTEGER',
			'formtype' => 'SELECT',
			'default' => '',
			'datasource' => array (
				'type' => 'SQL',
				'querystring' => "SELECT web_domain.domain_id, CONCAT(web_domain.domain, ' :: ', server.server_name) AS parent_domain FROM web_domain, server WHERE web_domain.type = 'vhost' AND web_domain.server_id = server.server_id AND {AUTHSQL::web_domain} ORDER BY web_domain.domain",
				'keyfield' => 'domain_id',
				'valuefield' => 'parent_domain'
			),
			'validators' => array (
				0 => array ('type' => 'NOTEMPTY', 'errmsg' => 'parent_domain_id_error_empty'),
				1 => array ('type' => 'UNIQUE', 'errmsg' => 'parent_domain_id_error_unique'),
			),
			'value' => ''
		),
		'maxmemory' => array (
			'datatype' => 'INTEGER',
			'formtype' => 'SELECT',
			'default' => '128',
			'value' => array('32' => '32 MB', '64' => '64 MB', '128' => '128 MB', '256' => '256 MB', '512' => '512 MB', '1024' => '1 GB', '2048' => '2 GB', '4096' => '4 GB')
		),
		'maxmemory_policy' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'SELECT',
			'default' => 'allkeys-lru',
			'value' => array(
				'allkeys-lru' => 'allkeys-lru',
				'allkeys-lfu' => 'allkeys-lfu',
				'volatile-lru' => 'volatile-lru',
				'volatile-lfu' => 'volatile-lfu',
				'volatile-ttl' => 'volatile-ttl',
				'allkeys-random' => 'allkeys-random',
				'volatile-random' => 'volatile-random',
				'noeviction' => 'noeviction'
			)
		),
		'active' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'CHECKBOX',
			'default' => 'y',
			'value' => array(0 => 'n', 1 => 'y')
		),
	)
);
