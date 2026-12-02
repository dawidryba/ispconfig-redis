<?php

$liste["name"] = "redis_instance";
$liste["table"] = "redis_instance";
$liste["table_idx"] = "redis_instance_id";
$liste["search_prefix"] = "search_";
$liste["records_per_page"] = "15";
$liste["file"] = "redis_instance_list.php";
$liste["edit_file"] = "redis_instance_edit.php";
$liste["delete_file"] = "redis_instance_del.php";
$liste["paging_tpl"] = "templates/paging.tpl.htm";
$liste["auth"] = "yes";

$liste["item"][] = array(
	'field' => "active",
	'datatype' => "VARCHAR",
	'formtype' => "SELECT",
	'op' => "=",
	'prefix' => "",
	'suffix' => "",
	'width' => "",
	'value' => array('y' => $app->lng('yes_txt'), 'n' => $app->lng('no_txt'))
);

$liste["item"][] = array(
	'field' => "parent_domain_id",
	'datatype' => "INTEGER",
	'formtype' => "SELECT",
	'op' => "=",
	'prefix' => "",
	'suffix' => "",
	'datasource' => array (
		'type' => 'SQL',
		'querystring' => "SELECT domain_id,domain FROM web_domain WHERE type = 'vhost' AND {AUTHSQL} ORDER BY domain",
		'keyfield' => 'domain_id',
		'valuefield' => 'domain'
	),
	'width' => "",
	'value' => ""
);

$liste["item"][] = array(
	'field' => "system_user",
	'datatype' => "VARCHAR",
	'formtype' => "TEXT",
	'op' => "like",
	'prefix' => "%",
	'suffix' => "%",
	'width' => "",
	'value' => ""
);

$liste["item"][] = array(
	'field' => "maxmemory",
	'datatype' => "INTEGER",
	'formtype' => "TEXT",
	'op' => "=",
	'prefix' => "",
	'suffix' => "",
	'width' => "",
	'value' => ""
);
