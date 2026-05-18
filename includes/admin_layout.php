<?php
// Admin shared layout helpers
function adminHead(string $title): void {
    $base = BASE_URL;
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title} — Admin | Fee Management Portal</title>
<link rel="stylesheet" href="{$base}/assets/css/style.css">
<link rel="stylesheet" href="{$base}/assets/css/admin.css">
</head>
<body>
<div class="admin-wrap">
HTML;
}

function adminSidebar(string $active = ''): void {
    $base = BASE_URL;
    $role = $_SESSION['admin_role'] ?? 'super_admin';
    $nav = [
        'dashboard' => ['🏠', 'Dashboard',          '/admin/dashboard.php',          ['super_admin', 'accountant']],
        'classes'   => ['📚', 'Classes',             '/admin/classes/index.php',      ['super_admin']],
        'students'  => ['👥', 'Students',            '/admin/students/index.php',     ['super_admin', 'accountant']],
        // Commented out but can still be accessed directly by URL:
        // 'import'    => ['📥', 'Import Students',     '/admin/students/import.php',    ['super_admin']],
        // 'classops'  => ['🔀', 'Class Bulk Actions',  '/admin/classes/bulk-actions.php', ['super_admin']],
        'payments'  => ['💳', 'Payments',            '/admin/payments/index.php',     ['super_admin', 'accountant']],
        'approvals' => ['✅', 'Proof Approvals',     '/admin/payments/approvals.php', ['super_admin', 'accountant']],
        // Commented out but can still be accessed directly by URL:
        // 'report'    => ['📊', 'Reports',             '/admin/payments/report.php',    ['super_admin', 'accountant']],
        // 'reminder'  => ['📧', 'Send Reminders',      '/admin/students/reminder.php',  ['super_admin', 'accountant']],
    ];
    echo '<div class="sidebar">';
    echo '<div class="sidebar-brand">Fee<span>Portal</span></div>';
    echo '<nav class="sidebar-nav">';
    foreach ($nav as $key => [$icon, $label, $url, $roles]) {
        if (!in_array($role, $roles)) continue;
        $cls = ($active === $key) ? ' class="active"' : '';
        echo "<a href=\"{$base}{$url}\"{$cls}><span class=\"icon\">{$icon}</span>{$label}</a>";
    }
    echo '</nav>';
    echo '<div class="sidebar-footer"><a href="' . $base . '/admin/logout.php">🚪 Logout</a></div>';
    echo '</div>';
}

function adminTopbar(string $title): void {
    $name = $_SESSION['admin_name'] ?? 'Admin';
    $roleDisplay = ucfirst($_SESSION['admin_role'] ?? 'Super Admin');
    echo <<<HTML
<div class="admin-main">
<div class="topbar">
  <span class="topbar-title">{$title}</span>
  <span class="topbar-user">👤 {$name} <small class="text-muted" style="font-size:11px;margin-left:4px">({$roleDisplay})</small></span>
</div>
<div class="admin-content">
HTML;
}

function adminFooter(): void {
    echo '</div></div></div></body></html>';
}
