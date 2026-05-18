<?php
require_once __DIR__ . '/env.php';

define('RAZORPAY_KEY_ID',        env('RAZORPAY_KEY_ID',        'rzp_test_XXXXXXXXXXXXXXXX'));
define('RAZORPAY_KEY_SECRET',    env('RAZORPAY_KEY_SECRET',    'XXXXXXXXXXXXXXXXXXXXXXXX'));
define('RAZORPAY_WEBHOOK_SECRET',env('RAZORPAY_WEBHOOK_SECRET','webhook_secret_here'));
define('RAZORPAY_CURRENCY',      'INR');
