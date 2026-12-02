<?php
if($argc < 3) {
	fwrite(STDERR, "Usage: php render-page.php <page.php> <admin|sys_group id> [query string]\n");
	exit(1);
}
$page = $argv[1];
$typ = $argv[2];
parse_str($argv[3] ?? '', $_GET);
$_REQUEST = $_GET;
$_SERVER['HTTPS'] = 'on';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
chdir('/usr/local/ispconfig/interface/web/sites');
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';
register_shutdown_function(function() { session_abort(); });
if($typ === 'admin') {
	$user = $app->db->queryOneRecord("SELECT * FROM sys_user WHERE typ = 'admin' ORDER BY userid LIMIT 1");
} else {
	$user = $app->db->queryOneRecord("SELECT * FROM sys_user WHERE default_group = ?", intval($typ));
}
$user['modules'] = 'dashboard,sites';
$_SESSION['s']['user'] = $user;
$_SESSION['s']['language'] = 'pl';
$_SESSION['s']['module'] = array('name' => 'sites');
include $page;
