<?php
/**
 * Authentication Helpers — regno + dob based student login
 */

require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Admin Auth ────────────────────────────────────────────────

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireAdmin(string $allowedRole = ''): void {
    if (!isAdminLoggedIn()) {
        redirect(BASE_URL . '/admin/index.php?msg=login_required');
    }
    if ($allowedRole && ($_SESSION['admin_role'] ?? 'super_admin') !== $allowedRole) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect(BASE_URL . '/admin/dashboard.php');
    }
}

function loginAdmin(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['admin_id']    = $admin['id'];
    $_SESSION['admin_name']  = $admin['name'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_role']  = $admin['role'] ?? 'super_admin';
}

function logoutAdmin(): void {
    $_SESSION = [];
    session_destroy();
}

// ── Student Auth (regno + dob, no password) ──────────────────

function isStudentLoggedIn(): bool {
    return isset($_SESSION['student_id']) && !empty($_SESSION['student_id']);
}

function requireStudent(): void {
    if (!isStudentLoggedIn()) {
        redirect(BASE_URL . '/student/index.php?msg=login_required');
    }
}

function loginStudent(array $student): void {
    session_regenerate_id(true);
    $_SESSION['student_id']    = $student['id'];
    $_SESSION['student_regno'] = $student['regno'];
    $_SESSION['student_name']  = $student['name'];
    $_SESSION['student_email'] = $student['email'] ?? '';
    $_SESSION['student_class'] = $student['class_id'];
}

function logoutStudent(): void {
    $_SESSION = [];
    session_destroy();
}
