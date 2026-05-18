<?php
require_once __DIR__ . '/env.php';
loadEnv(__DIR__ . '/../.env');

define('APP_NAME',      env('APP_NAME',      'FeePortal'));
define('APP_FULL_NAME', env('APP_FULL_NAME', 'Fee Management Portal'));
define('BASE_URL',      rtrim(env('APP_URL', 'http://localhost/feeportal'), '/'));
define('TEST_MODE',     env('TEST_MODE', 'false') === 'true');

date_default_timezone_set('Asia/Kolkata');
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', 7200);

error_reporting(E_ALL);
ini_set('display_errors', env('APP_ENV', 'production') === 'development' ? 1 : 0);

define('CURRENCY',        'INR');
define('CURRENCY_SYMBOL', '₹');
