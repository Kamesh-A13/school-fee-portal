<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Route to appropriate portal
if (isAdminLoggedIn()) {
    redirect(BASE_URL . '/admin/dashboard.php');
} elseif (isStudentLoggedIn()) {
    redirect(BASE_URL . '/student/dashboard.php');
} else {
    redirect(BASE_URL . '/student/index.php');
}
