<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = "list/redis_instance.list.php";

$app->auth->check_module_permissions('sites');

$app->uses('listform_actions');

$app->listform_actions->onLoad();
