<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$id    = (int)($_GET['id'] ?? 0);
$class = getClassById($id);

if (!$class) {
    setFlash('error', 'Class not found.');
    redirect(BASE_URL . '/admin/classes/index.php');
}

// Check if students are enrolled
$count = getDB()->prepare('SELECT COUNT(*) FROM enrollments WHERE class_id = ?');
$count->execute([$id]);
if ($count->fetchColumn() > 0) {
    setFlash('error', 'Cannot delete: students are enrolled in this class.');
    redirect(BASE_URL . '/admin/classes/index.php');
}

getDB()->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
setFlash('success', 'Class deleted successfully.');
redirect(BASE_URL . '/admin/classes/index.php');
