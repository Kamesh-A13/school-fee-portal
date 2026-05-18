<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/mail.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';
require_once __DIR__ . '/../../includes/mailer.php';

requireAdmin();
$db = getDB();

$classFilter = (int)($_GET['class_id'] ?? 0);
$classes     = getAllClasses();

// Get students with pending installments
$where  = ['1=1'];
$params = [];
if ($classFilter) {
    $where[]  = 's.class_id = ?';
    $params[] = $classFilter;
}

// Students who have at least one pending installment in their enrolled class
$pendingStmt = $db->prepare("
    SELECT DISTINCT s.id, s.regno, s.name, s.email, s.phone, s.class_id,
           c.name AS class_name, c.total_fees,
           (SELECT COUNT(*) FROM installments i WHERE i.class_id = s.class_id) AS total_inst,
           (SELECT COUNT(*) FROM payments p
            JOIN enrollments e ON e.id = p.enrollment_id
            WHERE e.student_id = s.id AND p.status = 'paid') AS paid_inst
    FROM students s
    JOIN classes c ON c.id = s.class_id
    JOIN enrollments e ON e.student_id = s.id
    WHERE " . implode(' AND ', $where) . "
    HAVING paid_inst < total_inst
    ORDER BY c.name ASC, s.name ASC
");
$pendingStmt->execute($params);
$pending = $pendingStmt->fetchAll();

// Handle send reminder action
$sent = 0; $noEmail = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sendIds = $_POST['student_ids'] ?? [];
    if (empty($sendIds)) {
        setFlash('warning', 'No students selected.');
        redirect(BASE_URL . '/admin/students/reminder.php' . ($classFilter ? '?class_id=' . $classFilter : ''));
    }
    foreach ($sendIds as $sid) {
        $sid = (int)$sid;
        $stuStmt = $db->prepare("
            SELECT s.*, c.name AS class_name, c.total_fees
            FROM students s JOIN classes c ON c.id = s.class_id
            WHERE s.id = ?
        ");
        $stuStmt->execute([$sid]);
        $stu = $stuStmt->fetch();
        if (!$stu || empty($stu['email'])) { $noEmail++; continue; }

        // Get pending installments
        $instStmt = $db->prepare("
            SELECT i.label, i.amount FROM installments i
            WHERE i.class_id = ? AND i.id NOT IN (
                SELECT p.installment_id FROM payments p
                JOIN enrollments e ON e.id = p.enrollment_id
                WHERE e.student_id = ? AND p.status = 'paid'
            )
            ORDER BY i.installment_number ASC
        ");
        $instStmt->execute([$stu['class_id'], $sid]);
        $pendingInsts = $instStmt->fetchAll();

        if (sendReminderEmail($stu, $pendingInsts)) $sent++;
    }
    setFlash('success', "Reminders sent: {$sent}." . ($noEmail ? " {$noEmail} skipped (no email on file)." : ''));
    redirect(BASE_URL . '/admin/students/reminder.php' . ($classFilter ? '?class_id=' . $classFilter : ''));
}

adminHead('Send Reminders');
adminSidebar('reminder');
adminTopbar('Payment Reminder Emails');
echo showFlash();
?>

<div class="flex-between" style="margin-bottom:16px">
  <div>
    <h2 class="page-title" style="margin:0">Pending Fee Reminders</h2>
    <p class="text-muted" style="font-size:13px;margin-top:4px">Students shown have at least one unpaid installment.</p>
  </div>
</div>

<!-- Class filter -->
<div class="card" style="margin-bottom:16px">
  <form method="GET" class="filter-bar" style="align-items:flex-end">
    <div class="form-group" style="margin:0">
      <label style="font-size:12px">Filter by Class</label>
      <select name="class_id" class="form-control" onchange="this.form.submit()">
        <option value="">All Classes</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $classFilter == $c['id'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($classFilter): ?>
      <a href="?" class="btn btn-outline btn-sm">Show All</a>
    <?php endif; ?>
  </form>
</div>

<?php if (empty($pending)): ?>
  <div class="card"><p class="text-muted">🎉 No pending fees found for the selected filter. All students are up to date!</p></div>
<?php else: ?>

<form method="POST">
  <?php if ($classFilter): ?>
    <input type="hidden" name="class_filter" value="<?= $classFilter ?>">
  <?php endif; ?>

  <div class="card">
    <div class="flex-between" style="margin-bottom:14px">
      <span class="text-muted" style="font-size:13px"><?= count($pending) ?> student(s) with pending fees</span>
      <div class="flex gap-8">
        <button type="button" class="btn btn-outline btn-sm" onclick="toggleAll(true)">Select All</button>
        <button type="button" class="btn btn-outline btn-sm" onclick="toggleAll(false)">Deselect All</button>
        <button type="submit" class="btn btn-primary">📧 Send Reminder to Selected</button>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead><tr>
          <th style="width:40px"><input type="checkbox" id="chk-all" onclick="toggleAll(this.checked)"></th>
          <th>Reg No.</th><th>Name</th><th>Class</th><th>Email</th>
          <th>Paid</th><th>Remaining</th><th>Pending Amount</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pending as $p):
          $pendingAmt = $p['total_fees'] - ($p['paid_inst'] > 0
              ? (function() use ($db, $p) {
                    $s = $db->prepare("SELECT COALESCE(SUM(py.amount),0) FROM payments py JOIN enrollments e ON e.id=py.enrollment_id WHERE e.student_id=? AND py.status='paid'");
                    $s->execute([$p['id']]); return $s->fetchColumn();
                  })()
              : 0);
        ?>
          <tr>
            <td><input type="checkbox" name="student_ids[]" value="<?= $p['id'] ?>" class="stu-chk" checked></td>
            <td><strong><?= sanitize($p['regno']) ?></strong></td>
            <td><?= sanitize($p['name']) ?></td>
            <td><?= sanitize($p['class_name']) ?></td>
            <td>
              <?php if ($p['email']): ?>
                <span style="color:#16a34a">✓ <?= sanitize($p['email']) ?></span>
              <?php else: ?>
                <span class="badge badge-warning">No email</span>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-success"><?= $p['paid_inst'] ?>/<?= $p['total_inst'] ?></span></td>
            <td><span class="badge badge-warning"><?= $p['total_inst'] - $p['paid_inst'] ?> left</span></td>
            <td><strong style="color:#dc2626"><?= formatCurrency($p['total_fees'] - (float)$db->prepare("SELECT COALESCE(SUM(py.amount),0) FROM payments py JOIN enrollments e ON e.id=py.enrollment_id WHERE e.student_id=? AND py.status='paid'")->execute([$p['id']]) ? $db->query("SELECT COALESCE(SUM(py.amount),0) FROM payments py JOIN enrollments e ON e.id=py.enrollment_id WHERE e.student_id={$p['id']} AND py.status='paid'")->fetchColumn() : 0) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div style="margin-top:12px;text-align:right">
    <button type="submit" class="btn btn-primary">📧 Send Reminder Emails to Selected</button>
  </div>
</form>
<?php endif; ?>

<script>
function toggleAll(checked) {
  document.querySelectorAll('.stu-chk').forEach(function(c){ c.checked = checked; });
  var a = document.getElementById('chk-all'); if(a) a.checked = checked;
}
</script>

<?php adminFooter(); ?>
