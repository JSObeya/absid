<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Hostinger shared-hosting entry point: public_html/ boots ../app/
$appBasePath = dirname(__DIR__) . '/app';

if (file_exists($maintenance = $appBasePath . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appBasePath . '/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appBasePath . '/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
