<?php
require_once __DIR__ . '/env.php';

define('MAIL_HOST',       env('MAIL_HOST',       'smtp.gmail.com'));
define('MAIL_PORT',       (int)env('MAIL_PORT',  587));
define('MAIL_USERNAME',   env('MAIL_USERNAME',   ''));
define('MAIL_PASSWORD',   env('MAIL_PASSWORD',   ''));
define('MAIL_ENCRYPTION', env('MAIL_ENCRYPTION', 'tls'));
define('MAIL_FROM_NAME',  env('MAIL_FROM_NAME',  'Fee Management Portal'));
define('MAIL_FROM_EMAIL', env('MAIL_FROM_EMAIL', ''));
define('ADMIN_EMAIL',     env('ADMIN_EMAIL',     ''));
