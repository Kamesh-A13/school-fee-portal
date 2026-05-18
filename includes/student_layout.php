<?php
// Student portal shared layout
function studentHead(string $title): void {
    $base = BASE_URL;
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title} — Fee Management Portal</title>
<link rel="stylesheet" href="{$base}/assets/css/style.css">
<link rel="stylesheet" href="{$base}/assets/css/user.css">
</head>
<body>
HTML;
}

function studentHeader(string $active = ''): void {
    $base  = BASE_URL;
    $name  = $_SESSION['student_name'] ?? '';
    $regno = $_SESSION['student_regno'] ?? '';
    $nav = [
        'dashboard' => ['Dashboard',  '/student/dashboard.php'],
        'receipts'  => ['Receipts',   '/student/receipts.php'],
    ];
    echo '<header class="student-header">';
    echo '<div class="brand">Fee<span>Portal</span></div>';
    echo '<nav>';
    foreach ($nav as $key => [$label, $url]) {
        $cls = ($active === $key) ? ' class="active"' : '';
        echo "<a href=\"{$base}{$url}\"{$cls}>{$label}</a>";
    }
    echo "<span style='margin-left:20px;font-size:13px;color:#64748b'>{$name} ({$regno})</span>";
    echo "<a href=\"{$base}/student/logout.php\" style='margin-left:14px;color:#f87171'>Logout</a>";
    echo '</nav></header>';
    echo '<div class="student-body">';
}

function studentFooter(): void {
    echo '</div></body></html>';
}
