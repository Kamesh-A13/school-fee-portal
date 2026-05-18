<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();
$db = getDB();

$format = $_GET['format'] ?? 'html';

// Defaulters: Students who have unpaid installments that have passed their due_date
// Note: In dummy data, due_dates might be NULL. 
// We will also consider an installment "due" if we are simply looking for pending installments,
// but formally it should check due_date <= CURDATE(). For flexibility, if due_date is NULL, 
// we assume it's NOT overdue.

$stmt = $db->query("
    SELECT s.regno, s.name AS student_name, s.phone, c.name AS class_name, 
           i.label AS installment, i.amount, i.due_date,
           DATEDIFF(CURDATE(), i.due_date) AS days_overdue
    FROM enrollments e
    JOIN students s ON s.id = e.student_id
    JOIN classes c ON c.id = e.class_id
    JOIN installments i ON i.class_id = c.id
    LEFT JOIN payments p ON p.enrollment_id = e.id AND p.installment_id = i.id AND p.status = 'paid'
    WHERE p.id IS NULL 
      AND i.due_date IS NOT NULL 
      AND i.due_date < CURDATE()
    ORDER BY days_overdue DESC, c.name ASC
");
$defaulters = $stmt->fetchAll();

// ── CSV Export ─────────────────────────────────────────────────
if ($format === 'csv') {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="defaulters_report_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-cache');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Reg No', 'Student Name', 'Phone', 'Class', 'Installment', 'Amount (INR)', 'Due Date', 'Days Overdue']);
    foreach ($defaulters as $r) {
        fputcsv($out, [
            $r['regno'], $r['student_name'], $r['phone'],
            $r['class_name'], $r['installment'],
            number_format((float)$r['amount'], 2), 
            $r['due_date'],
            $r['days_overdue']
        ]);
    }
    fclose($out);
    exit;
}

adminHead('Defaulters List');
adminSidebar('report');
adminTopbar('Defaulters List');
echo showFlash();
?>

<div class="flex-between" style="margin-bottom:16px">
  <div>
    <h2 class="page-title" style="margin:0">Defaulters List</h2>
    <p class="text-muted" style="font-size:13px;margin-top:4px">Students with unpaid installments past their due date.</p>
  </div>
  <a href="?format=csv" class="btn btn-success">⬇ Export CSV</a>
</div>

<div class="card">
  <?php if (empty($defaulters)): ?>
    <div class="alert alert-success">🎉 No defaulters found! All due payments have been collected (or due dates are not set).</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Reg No.</th><th>Student Name</th><th>Phone</th>
        <th>Class</th><th>Installment</th><th>Amount</th><th>Due Date</th><th>Overdue By</th>
      </tr></thead>
      <tbody>
      <?php foreach ($defaulters as $r): ?>
        <tr>
          <td><strong><?= sanitize($r['regno']) ?></strong></td>
          <td><?= sanitize($r['student_name']) ?></td>
          <td><?= sanitize($r['phone']) ?></td>
          <td><?= sanitize($r['class_name']) ?></td>
          <td><?= sanitize($r['installment']) ?></td>
          <td><strong><span style="color:#dc2626"><?= formatCurrency($r['amount']) ?></span></strong></td>
          <td><?= formatDate($r['due_date']) ?></td>
          <td><span class="badge badge-danger"><?= $r['days_overdue'] ?> Days</span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
