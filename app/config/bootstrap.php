<?php

define('ROOT', dirname(dirname(__DIR__)));
define('APP', ROOT . '/app');
define('TMP', APP . '/tmp');

require_once APP . '/libs/database.php';
require_once APP . '/app_model.php';
require_once APP . '/app_controller.php';

Database::connection();

