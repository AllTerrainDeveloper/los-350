<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = (is_dir(__DIR__.'/../los-350/vendor') ? __DIR__.'/../los-350' : dirname(__DIR__)).'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require (is_dir(__DIR__.'/../los-350/vendor') ? __DIR__.'/../los-350' : dirname(__DIR__)).'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once (is_dir(__DIR__.'/../los-350/vendor') ? __DIR__.'/../los-350' : dirname(__DIR__)).'/bootstrap/app.php';

$app->handleRequest(Request::capture());
