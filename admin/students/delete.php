<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin('super_admin');
$id = (int)($_GET['id'] ?? 0);
getDB()->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
setFlash('success', 'Student deleted.');
redirect(BASE_URL . '/admin/students/index.php');
