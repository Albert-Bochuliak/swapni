<?php

use Dotenv\Dotenv;

// Set environment to testing
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

// Load environment
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Initialize container
require_once __DIR__ . '/../bootstrap/app.php';

// Load the application
$app = require_once __DIR__ . '/../bootstrap/app.php';

return $app;
