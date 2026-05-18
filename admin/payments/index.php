<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();
$db = getDB();

$status      = $_GET['status']      ?? '';
$classId     = (int)($_GET['class_id'] ?? 0);
$instLabel   = $_GET['installment'] ?? '';
$search      = $_GET['search']      ?? '';
$dateFrom    = $_GET['from']        ?? '';
$dateTo      = $_GET['to']          ?? '';

$where  = ['1=1'];
$params = [];

if ($status) { $where[] = 'p.status = ?'; $params[] = $status; }
if ($classId) { $where[] = 'e.class_id = ?'; $params[] = $classId; }
if ($instLabel) { $where[] = 'i.label = ?'; $params[] = $instLabel; }
if ($search) {
    $where[] = '(s.name LIKE ? OR s.regno LIKE ? OR s.phone LIKE ?)';
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if ($dateFrom) { $where[] = 'DATE(p.created_at) >= ?'; $params[] = $dateFrom; }
if ($dateTo)   { $where[] = 'DATE(p.created_at) <= ?'; $params[] = $dateTo; }

$sql = "SELECT p.*, s.id AS student_id, s.name AS student_name, s.regno, c.name AS class_name, i.label AS installment_label
        FROM payments p
        JOIN enrollments e  ON e.id = p.enrollment_id
        JOIN students s     ON s.id = e.student_id
        JOIN classes c      ON c.id = e.class_id
        JOIN installments i ON i.id = p.installment_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$classes = getAllClasses();

adminHead('Payments');
adminSidebar('payments');
adminTopbar('All Payments');
echo showFlash();
?>

<div class="flex-between" style="margin-bottom:16px">
  <h2 class="page-title" style="margin:0">Payments</h2>
  <a href="<?= BASE_URL ?>/admin/payments/report.php" class="btn btn-outline">📊 Export Report</a>
</div>

<div class="card" style="margin-bottom:16px">
  <form method="GET" class="filter-bar">
    <input type="text" name="search" class="form-control" value="<?= sanitize($search) ?>" placeholder="Search name, regno, phone...">
    <select name="status" class="form-control">
      <option value="">All Status</option>
      <option value="paid"    <?= $status==='paid'    ? 'selected':'' ?>>Paid</option>
      <option value="pending" <?= $status==='pending' ? 'selected':'' ?>>Pending</option>
      <option value="failed"  <?= $status==='failed'  ? 'selected':'' ?>>Failed</option>
    </select>
    <select name="class_id" class="form-control">
      <option value="">All Classes</option>
      <?php foreach ($classes as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $classId==$c['id'] ? 'selected':'' ?>><?= sanitize($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="installment" class="form-control">
      <option value="">All Installments</option>
      <option value="Installment 1" <?= $instLabel==='Installment 1' ? 'selected':'' ?>>Installment 1</option>
      <option value="Installment 2" <?= $instLabel==='Installment 2' ? 'selected':'' ?>>Installment 2</option>
      <option value="Installment 3" <?= $instLabel==='Installment 3' ? 'selected':'' ?>>Installment 3</option>
    </select>
    <input type="date" name="from" class="form-control" value="<?= sanitize($dateFrom) ?>" title="From date">
    <input type="date" name="to"   class="form-control" value="<?= sanitize($dateTo) ?>" title="To date">
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="?" class="btn btn-outline btn-sm">Clear</a>
  </form>
</div>

<div class="card">
  <?php if (empty($payments)): ?>
    <p class="text-muted">No payments found.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Receipt</th><th>Student</th><th>Class</th><th>Installment</th>
        <th>Amount</th><th>Status</th><th>Mode</th><th>Date</th>
      </tr></thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td style="font-size:12px"><?= sanitize($p['receipt_number'] ?? '—') ?></td>
          <td>
            <a href="<?= BASE_URL ?>/admin/students/view.php?id=<?= $p['student_id'] ?>">
              <?= sanitize($p['student_name']) ?>
            </a>
            <br><small class="text-muted"><?= sanitize($p['regno']) ?></small>
          </td>
          <td><?= sanitize($p['class_name']) ?></td>
          <td><?= sanitize($p['installment_label']) ?></td>
          <td><strong><?= formatCurrency($p['amount']) ?></strong></td>
          <td>
            <span class="badge badge-<?= $p['status']==='paid' ? 'success' : ($p['status']==='failed' ? 'danger' : 'warning') ?>">
              <?= ucfirst($p['status']) ?>
            </span>
          </td>
          <td>
            <span class="badge badge-<?= $p['payment_mode']==='online' ? 'info' : 'warning' ?>">
              <?= ucfirst($p['payment_mode']) ?>
            </span>
          </td>
          <td class="text-muted" style="font-size:12px"><?= formatDateTime($p['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="text-muted mt-16" style="font-size:13px">Showing <?= count($payments) ?> record(s)</p>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
