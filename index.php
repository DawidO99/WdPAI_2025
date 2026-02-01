<?php

require_once 'autoload.php';
require_once 'routing.php';

use App\Utils\ErrorHandler;

// Initialize error handler
$debug = getenv('APP_DEBUG') !== false && getenv('APP_DEBUG') === 'true';
ErrorHandler::init($debug, dirname(__FILE__) . '/logs/errors.log');

$path = trim($_SERVER['REQUEST_URI'], '/');
$path = parse_url($path, PHP_URL_PATH);
$path = '/' . $path; // Add leading slash back

routing::run($path);
