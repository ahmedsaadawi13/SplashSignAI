// FILE: /public/index.php
<?php

// Start session
session_start();

// Error reporting
$config = require __DIR__ . '/../config/app.php';
if ($config['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set($config['timezone']);

// Autoload core classes
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Request.php';
require_once __DIR__ . '/../app/core/Response.php';
require_once __DIR__ . '/../app/core/CSRF.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/View.php';
require_once __DIR__ . '/../app/core/Router.php';

// Create router instance
$router = new Router();

// Load routes
require __DIR__ . '/../config/routes.php';

// CSRF protection for non-API, non-GET requests
$request = new Request();
if (!$request->isApi() && !$request->isGet() && !strpos($request->getUri(), '/sign/')) {
    CSRF::check();
}

// Dispatch request
try {
    $router->dispatch();
} catch (Exception $e) {
    if ($config['debug']) {
        echo '<h1>Error</h1>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        http_response_code(500);
        echo '500 - Internal Server Error';
    }
}
